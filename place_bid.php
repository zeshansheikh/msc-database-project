<?php
require_once __DIR__ . '/session_bootstrap.php';
require_once("database.php");
require_once("notify.php");

function go_back($auction_id, $type, $text) {
    global $pdo;
    if ($pdo -> inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['bid_message'] = ['type' => $type, 'text' => $text];
    header("Location: listing.php?auction_id=$auction_id");
    exit();
}

$auction_id = (int)($_POST['auction_id'] ?? 0);
$amount = trim($_POST['bid_amount'] ?? '');
$user_id = $_SESSION['user_id'] ?? null;
$role = $_SESSION['role'] ?? null;

if (!$user_id) {
    go_back($auction_id, 'danger', 'Please log in to place a bid');
}
if ($role != 'buyer' && $role != 'both') {
    go_back($auction_id, 'danger', 'Only buyer accounts can place bids');
}
if (!is_numeric($amount) || $amount <= 0 || round($amount, 2) != $amount) {
    go_back($auction_id, 'danger', 'Please enter a valid bid amount');
}

$pdo->beginTransaction();
$stmt = $pdo->prepare("
    SELECT a.StartingPrice, i.SellerID,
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
    go_back($auction_id, 'danger', 'This auction has ended, so no more bids can be placed.');
}
if ($auction['SellerID'] == $user_id) {
    go_back($auction_id, 'danger', 'You cannot bid on your own auction.');
}

$stmt = $pdo->prepare("SELECT MAX(Amount) FROM Bid WHERE AuctionID = ?");
$stmt->execute([$auction_id]);
$highest = $stmt->fetchColumn();
if ($highest === null) {
    if ($amount < $auction['StartingPrice']) {
        go_back($auction_id, 'danger', 'Your bid must be at least the starting price of £' . number_format($auction['StartingPrice'], 2) . '.');
    }
}
else {
    if ($amount <= $highest) {
        go_back($auction_id, 'danger', 'Your bid must be higher than the current highest bid of £' . number_format($highest, 2) . '.');
    }
}

$previous_leader = null;
if ($highest != null) {
    $stmt = $pdo->prepare("
    SELECT BuyerID FROM Bid
    WHERE AuctionID = ? AND Amount = ?
    ORDER BY BidTime ASC
    LIMIT 1
    ");
    $stmt->execute([$auction_id, $highest]);
    $previous_leader = $stmt->fetchColumn();
}
    
$stmt = $pdo->prepare("INSERT INTO Bid (AuctionID, BuyerID, Amount, BidTime) VALUES (?, ?, ?, NOW())");
$stmt->execute([$auction_id, $user_id, $amount]);
$stmt = $pdo->prepare(
    "UPDATE Auction
    SET EndDateTime = NOW() + INTERVAL 2 MINUTE
    WHERE AuctionID = ? AND EndDateTime < NOW() + INTERVAL 20 SECOND"
);
$stmt->execute([$auction_id]);
$extended = ($stmt->rowCount() > 0);

if ($previous_leader !== null && (int)$previous_leader !== (int)$user_id) {
  notify_user(
    $pdo,
    (int)$previous_leader,
    $auction_id,
    'outbid',
    'You have been outbid. The new highest bid is £' . number_format($amount, 2) . '.'
  );
}

$stmt = $pdo->prepare("
  SELECT UserID FROM Watchlist
  WHERE AuctionID = ? AND UserID <> ?
");
$stmt->execute([$auction_id, $user_id]);
$watchers = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($watchers as $watcher_id) {
  notify_user(
    $pdo,
    (int)$watcher_id,
    $auction_id,
    'watch_bid',
    'New bid of £' . number_format($amount, 2) . ' on an auction you are watching.'
  );
}

$pdo->commit();

$text = 'Your bid of £' . number_format($amount, 2) . ' has been placed.';
if ($extended) {
  $text .= ' The auction was extended by 2 minutes because your bid came near the end.';
}

ob_start();
include("send_emails.php");
ob_end_clean();
go_back($auction_id, 'success', $text);
?>