<?php
require_once __DIR__ . '/session_bootstrap.php';
require_once("database.php");
require_once("notify.php");

function go_back($auction_id, $type, $text) {
  global $pdo;
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }
  $_SESSION['bid_message'] = ['type' => $type, 'text' => $text];
  header("Location: listing.php?auction_id=$auction_id");
  exit();
}

$auction_id = (int)($_POST['auction_id'] ?? 0);
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;
if (!$user_id) {
  go_back($auction_id, 'danger', 'Please log in to buy this item.');
}
if ($role != 'buyer' && $role != 'both') {
  go_back($auction_id, 'danger', 'Only buyer accounts can buy now.');
}

$pdo->beginTransaction();
$stmt = $pdo->prepare("
  SELECT a.StartingPrice, a.ReservePrice, a.BuyNowPrice, i.SellerID,
         (a.Status = 'open' AND a.EndDateTime > NOW()) AS IsLive
  FROM Auction a
  JOIN Item i ON i.ItemID = a.ItemID
  WHERE a.AuctionID = ?
  FOR UPDATE
");
$stmt->execute([$auction_id]);
$auction = $stmt->fetch();

if (!$auction) {
  go_back($auction_id, 'danger', 'This auction does not exist.');
}
if ($auction['IsLive'] == 0) {
  go_back($auction_id, 'danger', 'This auction has ended.');
}
if ($auction['SellerID'] == $user_id) {
  go_back($auction_id, 'danger', 'You cannot buy your own item.');
}
if ($auction['BuyNowPrice'] === null) {
  go_back($auction_id, 'danger', 'This auction has no Buy It Now price.');
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM Bid WHERE AuctionID = ?");
$stmt->execute([$auction_id]);
if ((int)$stmt->fetchColumn() > 0) {
  go_back($auction_id, 'danger', 'Buy It Now is no longer available after bidding has started.');
}
$price = $auction['BuyNowPrice'];

$stmt = $pdo->prepare("INSERT INTO Bid (AuctionID, BuyerID, Amount, BidTime) VALUES (?, ?, ?, NOW())");
$stmt->execute([$auction_id, $user_id, $price]);
$stmt = $pdo->prepare("UPDATE Auction SET EndDateTime = NOW() WHERE AuctionID = ?");
$stmt->execute([$auction_id]);
$pdo->commit();

try {
  $pdo->exec("CALL close_due_auctions()");
} catch (PDOException $e) {
  if ((int)($e->errorInfo[1] ?? 0) !== 1213) {
    throw $e;
  }
}

$stmt = $pdo->prepare("SELECT UserID FROM Watchlist WHERE AuctionID = ? AND UserID <> ?");
$stmt->execute([$auction_id, $user_id]);
foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $watcher_id) {
  notify_user(
    $pdo,
    (int)$watcher_id,
    $auction_id,
    'watch_sold',
    'An auction you were watching was bought via Buy It Now for £' . number_format($price, 2) . '.'
  );
}

ob_start();
include("send_emails.php");
ob_end_clean();

go_back($auction_id, 'success', 'You bought this item for £' . number_format($price, 2) . '.');
?>