<?php
include_once("header.php");
require_once("database.php");

if (!isset($_SESSION['user_id'])) {
  echo '<div class="container my-4"><h4>Please log in to see your watchlist.</h4></div>';
  include_once("footer.php");
  exit();
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
  SELECT a.AuctionID, i.Title, a.EndDateTime, a.Status,
         COALESCE((SELECT MAX(Amount) FROM Bid b WHERE b.AuctionID = a.AuctionID), a.StartingPrice) AS CurrentPrice
  FROM Watchlist w
  JOIN Auction a ON a.AuctionID = w.AuctionID
  JOIN Item i ON i.ItemID = a.ItemID
  WHERE w.UserID = ?
  ORDER BY a.EndDateTime ASC
");

$stmt->execute([$user_id]);
$rows = $stmt->fetchAll();
?>

<div class="container">
  <h2 class="my-3">My watchlist</h2>
  <?php if (!$rows): ?>
    <p>You are not watching any auctions.</p>
  <?php else: ?>
    <ul class="list-group">
      <?php foreach ($rows as $r): ?>
        <li class="list-group-item">
          <a href="listing.php?auction_id=<?php echo (int)$r['AuctionID']; ?>">
            <?php echo htmlspecialchars($r['Title']); ?>
          </a>
          — £<?php echo number_format($r['CurrentPrice'], 2); ?>
          — <?php echo htmlspecialchars($r['Status']); ?>
          — ends <?php echo htmlspecialchars($r['EndDateTime']); ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
<?php include_once("footer.php"); ?>