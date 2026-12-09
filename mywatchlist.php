<?php
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to see your watchlist.');

include_once("header.php");
require_once("database.php");
require("utilities.php");

$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
  SELECT a.AuctionID, i.Title, a.EndDateTime, a.Status,
         COALESCE((SELECT MAX(Amount) FROM Bid b WHERE b.AuctionID = a.AuctionID), a.StartingPrice) AS CurrentPrice
  FROM Watchlist w
  JOIN Auction a ON a.AuctionID = w.AuctionID
  JOIN Item i ON i.ItemID = a.ItemID
  WHERE w.UserID = ?
  ORDER BY
    (a.Status = 'open' AND a.EndDateTime > NOW()) DESC,
    CASE WHEN a.Status = 'open' AND a.EndDateTime > NOW() THEN a.EndDateTime END ASC,
    a.EndDateTime DESC,
    a.AuctionID DESC
");
$stmt->execute([$user_id]);
$rows = $stmt->fetchAll();
?>

<div class="container my-4">
  <h2 class="my-3">My watchlist</h2>

  <?php if (count($rows) === 0): ?>
    <div class="alert alert-info">You are not watching any auctions yet.</div>
  <?php else: ?>
    <ul class="list-group">
      <?php foreach ($rows as $row): ?>
        <?php
          $endTime = new DateTime($row['EndDateTime']);
          $now = new DateTime();
          $isLive = ($row['Status'] === 'open' && $endTime > $now);
        ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          <div>
            <a href="listing.php?auction_id=<?= (int)$row['AuctionID'] ?>">
              <?= htmlspecialchars($row['Title']) ?>
            </a>
            <div class="text-muted small">
              Status: <?= htmlspecialchars($row['Status']) ?>
              <?php if ($isLive): ?>
                · Ends <?= htmlspecialchars($endTime->format('j M H:i')) ?>
              <?php else: ?>
                · Ended <?= htmlspecialchars($endTime->format('j M H:i')) ?>
              <?php endif; ?>
            </div>
          </div>
          <div class="text-right">
            <div class="font-weight-bold">
              &pound;<?= number_format((float)$row['CurrentPrice'], 2) ?>
            </div>
            <?php if ($isLive): ?>
              <small
                class="countdown-inline d-block"
                data-countdown-end="<?= htmlspecialchars($endTime->format('c'), ENT_QUOTES, 'UTF-8') ?>"
                data-countdown-suffix=" left"
              ><?= htmlspecialchars(display_time_remaining(date_diff($now, $endTime)) . ' left') ?></small>
            <?php else: ?>
              <small class="text-muted d-block">Ended</small>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<?php include_once("footer.php"); ?>
