<?php
// Shows the highest bid and recent bids for one auction.
// Anyone can view amounts; names stay anonymous.

require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/database.php';

$auction_id = (int)($_GET['auction_id'] ?? 0);
if ($auction_id <= 0) {
  exit();
}

$viewer_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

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
        <td><?php
          if ($viewer_id > 0 && (int)$bid['BuyerID'] === $viewer_id) {
            echo 'You';
          } else {
            echo 'Another bidder';
          }
        ?></td>
        <td>£<?php echo(number_format($bid['Amount'], 2)); ?></td>
        <td><?php echo(date('j M H:i', strtotime($bid['BidTime']))); ?></td>
      </tr>
    <?php endforeach ?>
  </table>
<?php endif ?>
