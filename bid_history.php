<?php
// This page shows the highest bid and all bids for one auction
if (session_status() == PHP_SESSION_NONE) {
    session_start();
} 
require_once("database.php");
if (!isset($_SESSION['user_id'])) {
  exit();
}
$auction_id = (int)($_GET['auction_id'] ?? 0);
$viewer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT BuyerID, Amount, BidTime
    FROM Bid
    WHERE AuctionID = ?
    ORDER BY Amount DESC, BidTime ASC
    LIMIT 5
");
$stmt->execute([$auction_id]);
$bids = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT COUNT(*) FROM Bid WHERE AuctionID = ?");
$stmt->execute([$auction_id]);
$total_bids = $stmt->fetchColumn();
?>

<?php if (count($bids) == 0): ?>
  <p class="lead">No bids yet</p>
<?php else: ?>
  <p class="lead">Highest bid: £<?php echo(number_format($bids[0]['Amount'], 2)); ?></p>
  <p class="text-muted">
    <?php echo($total_bids); ?> bid<?php if ($total_bids != 1) echo('s'); ?> so far
    <?php if ($total_bids > 5): ?>(showing the latest 5)<?php endif ?>
  </p>
  <table class="table table-sm">
    <tr>
      <th>Bidder</th>
      <th>Amount</th>
      <th>Time</th>
    </tr>
    <?php foreach ($bids as $bid): ?>
      <tr>
        <td><?php echo($bid['BuyerID'] == $viewer_id ? 'You' : 'Another bidder'); ?></td>
        <td>£<?php echo(number_format($bid['Amount'], 2)); ?></td>
        <td><?php echo(date('j M H:i', strtotime($bid['BidTime']))); ?></td>
      </tr>
    <?php endforeach ?>
  </table>
<?php endif ?>