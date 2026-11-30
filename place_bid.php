<?php
session_start();
require_once("database.php");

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
$stmt = $pdo->prepare("INSERT INTO Bid (AuctionID, BuyerID, Amount, BidTime) VALUES (?, ?, ?, NOW())");
$stmt->execute([$auction_id, $user_id, $amount]);
$stmt = $pdo->prepare(
    "UPDATE Auction
    SET EndDateTime = NOW() + INTERVAL 2 MINUTE
    WHERE AuctionId = ? AND EndDateTime < NOW() + INTERVAL 2 MINUTE"
);
$stmt->execute([$auction_id]);
$extended = ($stmt->rowCount() > 0);
$pdo->commit();

$text = 'Your bid of £' . number_format($amount, 2) . ' has been placed.';
if ($extended) {
  $text .= ' The auction was extended by 2 minutes because your bid came near the end.';
}
go_back($auction_id, 'success', $text);
?>