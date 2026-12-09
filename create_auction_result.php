<?php
require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/database.php';

function auction_form_redirect($errors, $relistItemId = 0) {
  $_SESSION['auction_form_errors'] = $errors;
  $_SESSION['auction_form'] = [
    'relist_item_id'      => $relistItemId,
    'auctionTitle'        => trim($_POST['auctionTitle'] ?? ''),
    'auctionDetails'      => trim($_POST['auctionDetails'] ?? ''),
    'auctionCategory'     => $_POST['auctionCategory'] ?? '',
    'auctionCondition'    => $_POST['auctionCondition'] ?? '',
    'auctionStartPrice'   => trim($_POST['auctionStartPrice'] ?? ''),
    'auctionReservePrice' => trim($_POST['auctionReservePrice'] ?? ''),
    'auctionBuyNowPrice'  => trim($_POST['auctionBuyNowPrice'] ?? ''),
    'auctionEndDate'      => trim($_POST['auctionEndDate'] ?? ''),
  ];

  $url = 'create_auction.php';
  if ($relistItemId > 0) {
    $url .= '?relist_item_id=' . (int)$relistItemId;
  }
  header('Location: ' . $url);
  exit;
}

require_login('Please log in before creating or relisting an auction.');

$sellerId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$allowedRoles = ['seller', 'both', 'admin'];

if (!in_array($role, $allowedRoles, true)) {
  include_once("header.php");
  echo '<div class="container my-5"><div class="alert alert-warning">Please log in with a seller account before creating or relisting an auction.</div></div>';
  include_once("footer.php");
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: create_auction.php');
  exit;
}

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

if ($title === '' || strlen($title) > 150) {
  $errors[] = 'Please enter a title (max 150 characters).';
}
if ($description === '') {
  $errors[] = 'Please enter the item details.';
}
if ($categoryId <= 0) {
  $errors[] = 'Please choose a category.';
}
if (!in_array($condition, $allowedConditions, true)) {
  $errors[] = 'Please choose a valid condition.';
}
if ($startPriceRaw === '' || !is_numeric($startPriceRaw) || (float)$startPriceRaw < 0) {
  $errors[] = 'Please enter a valid starting price.';
}

$startPrice = round((float)$startPriceRaw, 2);
$reservePrice = null;

if ($reservePriceRaw !== '') {
  if (!is_numeric($reservePriceRaw) || (float)$reservePriceRaw < $startPrice) {
    $errors[] = 'Reserve price must be empty or at least the starting price.';
  } else {
    $reservePrice = round((float)$reservePriceRaw, 2);
  }
}

$buyNowPrice = null;
if ($buyNowPriceRaw !== '') {
  if (!is_numeric($buyNowPriceRaw) || (float)$buyNowPriceRaw < $startPrice) {
    $errors[] = 'Buy It Now price must be empty or at least the starting price.';
  } elseif ($reservePrice !== null && (float)$buyNowPriceRaw < $reservePrice) {
    $errors[] = 'Buy It Now price must be at least the reserve price.';
  } else {
    $buyNowPrice = round((float)$buyNowPriceRaw, 2);
  }
}

$endTimestamp = strtotime($endDateRaw);
if ($endDateRaw === '' || $endTimestamp === false || $endTimestamp <= time()) {
  $errors[] = 'End date must be in the future.';
}

$uploadFile = null;
$uploadExt = null;
$hasNewPhoto = isset($_FILES['itemImage']) && $_FILES['itemImage']['error'] !== UPLOAD_ERR_NO_FILE;
if ($hasNewPhoto) {
  if ($_FILES['itemImage']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'The photo could not be uploaded. Please try another file.';
  } else {
    $tmp = $_FILES['itemImage']['tmp_name'];
    $size = (int)$_FILES['itemImage']['size'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = [
      'image/jpeg' => 'jpg',
      'image/png'  => 'png',
      'image/gif'  => 'gif',
      'image/webp' => 'webp',
    ];
    if ($size <= 0 || $size > 30 * 1024 * 1024 || !isset($allowed[$mime])) {
      $errors[] = 'Photo must be JPEG, PNG, GIF or WebP and at most 30 MB.';
    } else {
      $uploadsDir = __DIR__ . '/uploads';
      if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0777, true);
      }
      @chmod($uploadsDir, 0777);
      if (!is_writable($uploadsDir)) {
        $errors[] = 'Photo could not be saved: the uploads folder is not writable (run chmod 777 uploads).';
      } else {
        $uploadFile = $tmp;
        $uploadExt = $allowed[$mime];
      }
    }
  }
} else {
  $relistHasPhoto = false;
  if ($relistItemId > 0) {
    $imgCheck = $pdo->prepare("SELECT ImagePath FROM Item WHERE ItemID = ? AND SellerID = ?");
    $imgCheck->execute([$relistItemId, $sellerId]);
    $existingPath = $imgCheck->fetchColumn();
    $relistHasPhoto = is_string($existingPath) && $existingPath !== '';
  }
  if (!$relistHasPhoto) {
    $errors[] = 'Please add a photo of the item.';
  }
}

if (count($errors) > 0) {
  auction_form_redirect($errors, $relistItemId);
}

if ($relistItemId > 0) {
  try {
    $pdo->exec("CALL close_due_auctions()");
  } catch (PDOException $e) {
    if ((int)($e->errorInfo[1] ?? 0) !== 1213) {
      throw $e;
    }
  }
}

$startDateTime = date('Y-m-d H:i:s');
$endDateTime = date('Y-m-d H:i:s', $endTimestamp);

$pdo->beginTransaction();
try {
  if ($relistItemId > 0) {
    $lockStmt = $pdo->prepare("SELECT ItemID FROM Item WHERE ItemID = ? AND SellerID = ? FOR UPDATE");
    $lockStmt->execute([$relistItemId, $sellerId]);
    if (!$lockStmt->fetch()) {
      $pdo->rollBack();
      auction_form_redirect(['You can only relist items that were unsold.'], $relistItemId);
    }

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
          WHERE a.ItemID = i.ItemID AND a.Status = 'open'
        )
      LIMIT 1
    ");
    $checkStmt->execute([
      'item_id' => $relistItemId,
      'seller_id' => $sellerId
    ]);
    if (!$checkStmt->fetch()) {
      $pdo->rollBack();
      auction_form_redirect(['You can only relist items that were unsold.'], $relistItemId);
    }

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
  $pdo->commit();
} catch (PDOException $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }
  if ((int)($e->errorInfo[1] ?? 0) === 1452) {
    auction_form_redirect(['That category no longer exists. Please choose another category.'], $relistItemId);
  }
  throw $e;
}

$photoWarning = null;
if ($uploadFile !== null && $uploadExt !== null) {
  $uploadsDir = __DIR__ . '/uploads';
  $imagePath = 'uploads/item_' . $itemId . '_' . time() . '.' . $uploadExt;
  $oldPathStmt = $pdo->prepare("SELECT ImagePath FROM Item WHERE ItemID = ? AND SellerID = ?");
  $oldPathStmt->execute([$itemId, $sellerId]);
  $oldPath = $oldPathStmt->fetchColumn();
  if (is_string($oldPath) && $oldPath !== '' && strpos($oldPath, 'uploads/') === 0) {
    $oldFull = __DIR__ . '/' . $oldPath;
    if (is_file($oldFull)) {
      @unlink($oldFull);
    }
  }
  if (move_uploaded_file($uploadFile, __DIR__ . '/' . $imagePath)) {
    @chmod(__DIR__ . '/' . $imagePath, 0644);
    $imgStmt = $pdo->prepare("UPDATE Item SET ImagePath = ? WHERE ItemID = ? AND SellerID = ?");
    $imgStmt->execute([$imagePath, $itemId, $sellerId]);
  } else {
    $photoWarning = 'Auction was created, but the photo could not be saved. Check that the uploads folder is writable.';
  }
}

include_once("header.php");
?>
<div class="container my-5">
<?php if ($photoWarning !== null): ?>
  <div class="alert alert-warning text-center"><?= htmlspecialchars($photoWarning) ?></div>
<?php endif; ?>
  <div class="alert alert-success text-center">
    <?= $relistItemId > 0 ? 'Auction was relisted ' : 'Created Auction ' ?>
    <a href="listing.php?auction_id=<?= $auctionId ?>" class="alert-link">View your listing</a>
    or <a href="mylistings.php" class="alert-link">see My Listings</a>.
  </div>
</div>
<?php include_once("footer.php"); ?>
