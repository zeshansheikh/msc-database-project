<?php
# Load top navbar
include_once("header.php");
?>

<div class="container my-5">
<?php
# TODO 1: Connect to the database ($pdo) using database.php
require_once("database.php");

# Check who is logged in
$role = $_SESSION['role'] ?? $_SESSION['account_type'] ?? $_SESSION['RoleName'] ?? null;
$sellerId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null;

# Temp test fallback: use seller #2 if login isn't set up yet
if (!$sellerId || !in_array($role, ['seller', 'both'], true)) {
  $sellerId = 2;
}

# Stop if someone opened this page directly instead of submitting the form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo '<div class="alert alert-warning">Please submit the <a href="create_auction.php">create auction form</a>.</div>';
  include_once("footer.php");
  exit;
}

# TODO 2: Grab form answers from $_POST and check they are valid
$title = trim($_POST['auctionTitle'] ?? '');
$description = trim($_POST['auctionDetails'] ?? '');
$categoryId = filter_input(INPUT_POST, 'auctionCategory', FILTER_VALIDATE_INT);
$condition = trim($_POST['auctionCondition'] ?? '');
$startPriceRaw = trim($_POST['auctionStartPrice'] ?? '');
$reservePriceRaw = trim($_POST['auctionReservePrice'] ?? '');
$endDateRaw = trim($_POST['auctionEndDate'] ?? '');

# List of allowed conditions from the database
$allowedConditions = ['Unused - New', 'Used - Like New', 'Used - Good', 'Used - Fair', 'For Parts'];
# Collect any mistakes here
$errors = [];

# Check title isn't empty or too long
if ($title === '' || mb_strlen($title) > 150) {
  $errors[] = "Title is required and must be 150 characters or fewer.";
}
# Check description isn't empty
if ($description === '') {
  $errors[] = "Details / description is required.";
}
# Check category is a real number
if (!$categoryId || $categoryId < 1) {
  $errors[] = "Please select a valid category.";
}
# Check condition matches one of the allowed choices
if (!in_array($condition, $allowedConditions, true)) {
  $errors[] = "Please select a valid item condition.";
}
# Check starting price is a number and not below 0
if ($startPriceRaw === '' || !is_numeric($startPriceRaw) || (float)$startPriceRaw < 0) {
  $errors[] = "Starting price must be a number of £0.00 or more.";
}

# Turn starting price into a clean 2-decimal number
$startPrice = round((float)$startPriceRaw, 2);
# Reserve price is optional (null if left blank)
$reservePrice = null;
if ($reservePriceRaw !== '') {
  # Reserve price can't be lower than starting price
  if (!is_numeric($reservePriceRaw) || (float)$reservePriceRaw < $startPrice) {
    $errors[] = "Reserve price must be empty or at least equal to the starting price.";
  } else {
    $reservePrice = round((float)$reservePriceRaw, 2);
  }
}

# Check end date is valid and in the future
$now = new DateTime();
$endDt = DateTime::createFromFormat('Y-m-d\TH:i', $endDateRaw) ?: DateTime::createFromFormat('Y-m-d H:i:s', $endDateRaw);
if (!$endDt || $endDt <= $now) {
  $errors[] = "End date and time must be in the future.";
}

# If there were any mistakes, show them and stop before saving to DB
if (!empty($errors)) {
  echo '<div class="alert alert-danger"><h5>Could not create auction:</h5><ul class="mb-0">';
  foreach ($errors as $err) {
    echo '<li>' . htmlspecialchars($err) . '</li>';
  }
  echo '</ul></div><a href="create_auction.php" class="btn btn-secondary">Back to form</a>';
  include_once("footer.php");
  exit;
}

# TODO 3: Save the new Item and Auction into the database
try {
  # Start a transaction so both Item and Auction save together (or neither does)
  $pdo->beginTransaction();

  # Step 1: Insert the item into the Item table
  $stmtItem = $pdo->prepare("
    INSERT INTO Item (SellerID, CategoryID, Title, Description, ItemCondition)
    VALUES (:seller_id, :category_id, :title, :description, :condition)
  ");
  $stmtItem->execute([
    ':seller_id' => (int)$sellerId,
    ':category_id' => (int)$categoryId,
    ':title' => $title,
    ':description' => $description,
    ':condition' => $condition,
  ]);
  # Get the new ItemID that MySQL just made
  $itemId = (int)$pdo->lastInsertId();

  # Step 2: Insert the auction linked to that new ItemID
  $stmtAuction = $pdo->prepare("
    INSERT INTO Auction (ItemID, StartingPrice, ReservePrice, StartDateTime, EndDateTime, Status)
    VALUES (:item_id, :start_price, :reserve_price, :start_dt, :end_dt, 'open')
  ");
  $stmtAuction->execute([
    ':item_id' => $itemId,
    ':start_price' => number_format($startPrice, 2, '.', ''),
    ':reserve_price' => $reservePrice !== null ? number_format($reservePrice, 2, '.', '') : null,
    ':start_dt' => $now->format('Y-m-d H:i:s'),
    ':end_dt' => $endDt->format('Y-m-d H:i:s'),
  ]);
  # Get the new AuctionID
  $auctionId = (int)$pdo->lastInsertId();

  # Save both inserts permanently
  $pdo->commit();

  # Show success message and links
  echo '<div class="alert alert-success text-center">';
  echo 'Auction successfully created! <a href="listing.php?auction_id=' . $auctionId . '" class="alert-link">View your new listing</a> or <a href="mylistings.php" class="alert-link">see My Listings</a>.';
  echo '</div>';
} catch (Throwable $e) {
  # Undo changes if MySQL threw an error
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }
  echo '<div class="alert alert-danger">Database error while creating auction: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>
</div>

<?php
# Load bottom footer
include_once("footer.php");
?>
