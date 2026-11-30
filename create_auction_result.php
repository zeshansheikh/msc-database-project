<?php
include_once("header.php");
require_once("database.php");
?>

<div class="container my-5">
<?php

// 1. Check who is logged in and their role
$sellerId = 0;
if (isset($_SESSION['user_id'])) {
  $sellerId = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['UserID'])) {
  $sellerId = (int)$_SESSION['UserID'];
}

$role = $_SESSION['role'] ?? $_SESSION['account_type'] ?? $_SESSION['RoleName'] ?? '';
$allowedRoles = ['seller', 'both', 'admin'];

if ($sellerId <= 0 || !in_array($role, $allowedRoles, true)) {
  echo '<div class="alert alert-warning">Please log in with a seller account before creating or relisting an auction.</div>';
  include_once("footer.php");
  exit;
}

// 2. Stop if the page wasn't opened by submitting the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo '<div class="alert alert-warning">Please submit the <a href="create_auction.php">create auction form</a>.</div>';
  include_once("footer.php");
  exit;
}

// 3. Read the form's inputs
$relistItemId = 0;
if (isset($_POST['relist_item_id']) && is_numeric($_POST['relist_item_id'])) {
  $relistItemId = (int)$_POST['relist_item_id'];
}

$title = trim($_POST['auctionTitle'] ?? '');
$description = trim($_POST['auctionDetails'] ?? '');
$categoryId = (int)($_POST['auctionCategory'] ?? 0);
$condition = trim($_POST['auctionCondition'] ?? '');
$startPriceRaw = trim($_POST['auctionStartPrice'] ?? '');
$reservePriceRaw = trim($_POST['auctionReservePrice'] ?? '');
$buyNowPriceRaw = trim($_POST['auctionBuyNowPrice'] ?? '');
$endDateRaw = trim($_POST['auctionEndDate'] ?? '');

$allowedConditions = ['Unused - New', 'Used - Like New', 'Used - Good', 'Used - Fair', 'For Parts'];
$errors = [];

// 4. Validation checks
if ($title === '' || strlen($title) > 150) {
  $errors[] = "Invalid Title.";
}

if ($description === '') {
  $errors[] = "No details were given.";
}

if ($categoryId <= 0) {
  $errors[] = "Invalid category.";
}

if (!in_array($condition, $allowedConditions, true)) {
  $errors[] = "Invalid condition.";
}

if ($startPriceRaw === '' || !is_numeric($startPriceRaw) || (float)$startPriceRaw < 0) {
  $errors[] = "Invalid starting price.";
}

$startPrice = round((float)$startPriceRaw, 2);
$reservePrice = null;

if ($reservePriceRaw !== '') {
  if (!is_numeric($reservePriceRaw) || (float)$reservePriceRaw < $startPrice) 
  {
    $errors[] = "Invalid Reserve Price (Either no reserve price or it must be greater than or equal to starting price).";
  } 
  else 
  {
    $reservePrice = round((float)$reservePriceRaw, 2);
  }
}

$buyNowPrice = null;
if ($buyNowPriceRaw !== '') {
  if (!is_numeric($buyNowPriceRaw) || (float)$buyNowPriceRaw < $startPrice) 
  {
    $errors[] = "Buy It Now price must be empty or at least the starting price.";
  } 
  elseif ($reservePrice !== null && (float)$buyNowPriceRaw < $reservePrice) 
  {
    $errors[] = "Buy It Now price must be at least the reserve price.";
  } 
  else 
  {
    $buyNowPrice = round((float)$buyNowPriceRaw, 2);
  }
}

$endTimestamp = strtotime($endDateRaw);
if ($endDateRaw === '' || $endTimestamp === false || $endTimestamp <= time()) {
  $errors[] = "Invalid date. Date must be in the future.";
}

// 5. Check item belongs to this seller, and is not currently live, and wasn't sold, before relisting
if ($relistItemId > 0) {
  $checkStmt = $pdo->prepare("
    SELECT i.ItemID
    FROM Item i
    WHERE i.ItemID = :item_id
      AND i.SellerID = :seller_id
      AND NOT EXISTS (
        SELECT 1
        FROM Auction a
        JOIN Auction_Outcome ao ON a.AuctionID = ao.AuctionID
        WHERE a.ItemID = i.ItemID AND ao.OutcomeStatus = 'sold'
      )
      AND NOT EXISTS (
        SELECT 1
        FROM Auction a
        WHERE a.ItemID = i.ItemID AND a.Status = 'open' AND a.EndDateTime > NOW()
      )
    LIMIT 1
  ");
  $checkStmt->execute([
    'item_id' => $relistItemId,
    'seller_id' => $sellerId
  ]);
  if (!$checkStmt->fetch()) {
    $errors[] = "You can only relist items that were unsold.";
  }
}

// Stop if anything failed validation (errors)
if (count($errors) > 0) {
  echo '<div class="alert alert-danger"><h5>Could not save auction:</h5><ul class="mb-0">';
  foreach ($errors as $error) {
    echo '<li>' . htmlspecialchars($error) . '</li>';
  }
  echo '</ul></div>';
  echo '<a href="create_auction.php" class="btn btn-secondary">Back to form</a>';
  include_once("footer.php");
  exit;
}

// 6. Save item (and update item if relisting) and create the auction
$startDateTime = date('Y-m-d H:i:s');
$endDateTime = date('Y-m-d H:i:s', $endTimestamp);

if ($relistItemId > 0) {
  // Updates the existing item
  $updateStmt = $pdo->prepare("
    UPDATE Item
    SET CategoryID = :category_id,
        Title = :title,
        Description = :description,
        ItemCondition = :condition
    WHERE ItemID = :item_id AND SellerID = :seller_id
  ");
  $updateStmt->execute([
    'category_id' => $categoryId,
    'title' => $title,
    'description' => $description,
    'condition' => $condition,
    'item_id' => $relistItemId,
    'seller_id' => $sellerId
  ]);
  $itemId = $relistItemId;
} else {
  // Insert a new Item row
  $insertItemStmt = $pdo->prepare("
    INSERT INTO Item (SellerID, CategoryID, Title, Description, ItemCondition)
    VALUES (:seller_id, :category_id, :title, :description, :condition)
  ");
  $insertItemStmt->execute([
    'seller_id' => $sellerId,
    'category_id' => $categoryId,
    'title' => $title,
    'description' => $description,
    'condition' => $condition
  ]);
  $itemId = (int)$pdo->lastInsertId();
}

// 7. Insert the new Auction row
$insertAuctionStmt = $pdo->prepare("
  INSERT INTO Auction (ItemID, StartingPrice, ReservePrice, BuyNowPrice, StartDateTime, EndDateTime, Status)
  VALUES (:item_id, :starting_price, :reserve_price, :buy_now_price, :start_dt, :end_dt, 'open')
");
$insertAuctionStmt->execute([
  'item_id' => $itemId,
  'starting_price' => $startPrice,
  'reserve_price' => $reservePrice,
  'buy_now_price' => $buyNowPrice,
  'start_dt' => $startDateTime,
  'end_dt' => $endDateTime
]);
$auctionId = (int)$pdo->lastInsertId();

echo '<div class="alert alert-success text-center">';
if ($relistItemId > 0) {
  echo 'Auction was relisted ';
} else {
  echo 'Created Auction ';
}
echo '<a href="listing.php?auction_id=' . $auctionId . '" class="alert-link">View your listing</a> or ';
echo '<a href="mylistings.php" class="alert-link">see My Listings</a>.';
echo '</div>';
?>
</div>

<?php
include_once("footer.php");
?>