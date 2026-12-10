<?php
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to see your bids.');

include_once("header.php");
require_once("database.php");
require("utilities.php");

$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$allowedRoles = ['buyer', 'both', 'admin'];

if (!in_array($role, $allowedRoles, true)) {
  echo '<div class="container my-5"><div class="alert alert-warning">Please log in with a buyer account to view your bids.</div></div>';
  include_once("footer.php");
  exit;
}

try {
  $pdo->exec("CALL close_due_auctions()");
} catch (PDOException $e) {
  if ((int)($e->errorInfo[1] ?? 0) !== 1213) {
    throw $e;
  }
}
ob_start();
include("send_emails.php");
ob_end_clean();

$stmt = $pdo->prepare("
  SELECT
    a.AuctionID,
    a.Status,
    a.EndDateTime,
    a.StartingPrice,
    i.Title,
    i.ImagePath,
    ao.OutcomeStatus,
    COALESCE(
      (SELECT MAX(b2.Amount) FROM Bid b2 WHERE b2.AuctionID = a.AuctionID),
      a.StartingPrice
    ) AS CurrentPrice,
    (SELECT COUNT(*) FROM Bid b3 WHERE b3.AuctionID = a.AuctionID) AS BidCount,
    MAX(b.Amount) AS MyHighestBid,
    MAX(b.BidTime) AS MyLastBidTime,
    (
      SELECT b4.BuyerID
      FROM Bid b4
      WHERE b4.AuctionID = a.AuctionID
      ORDER BY b4.Amount DESC, b4.BidID ASC
      LIMIT 1
    ) AS LeadingBuyerID,
    (
      SELECT b5.BuyerID
      FROM Bid b5
      JOIN Auction_Outcome ao2 ON ao2.WinningBidID = b5.BidID
      WHERE ao2.AuctionID = a.AuctionID
      LIMIT 1
    ) AS WinnerBuyerID
  FROM Bid b
  JOIN Auction a ON a.AuctionID = b.AuctionID
  JOIN Item i ON i.ItemID = a.ItemID
  LEFT JOIN Auction_Outcome ao ON ao.AuctionID = a.AuctionID
  WHERE b.BuyerID = ?
  GROUP BY
    a.AuctionID, a.Status, a.EndDateTime, a.StartingPrice,
    i.Title, i.ImagePath, ao.OutcomeStatus
  ORDER BY (a.Status = 'open' AND a.EndDateTime > NOW()) DESC,
           CASE WHEN a.Status = 'open' AND a.EndDateTime > NOW() THEN a.EndDateTime END ASC,
           a.EndDateTime DESC, a.AuctionID DESC
");
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();
?>

<div class="container my-4">
  <h2 class="my-3">My bids</h2>

  <?php if (count($rows) === 0): ?>
    <div class="alert alert-info">
      You have not placed any bids yet. <a href="browse.php">Browse live auctions</a> to get started.
    </div>
  <?php else: ?>
    <p class="text-muted mb-3"><?= count($rows) ?> auction<?= count($rows) === 1 ? '' : 's' ?> you have bid on.</p>
    <ul class="list-group">
      <?php foreach ($rows as $row): ?>
        <?php
          $auctionId = (int)$row['AuctionID'];
          $endTime = new DateTime($row['EndDateTime']);
          $now = new DateTime();
          $isLive = ($row['Status'] === 'open' && $endTime > $now);
          $isLeading = ((int)$row['LeadingBuyerID'] === $userId);
          $isWinner = ((int)($row['WinnerBuyerID'] ?? 0) === $userId);

          if ($isLive) {
            $statusLabel = $isLeading ? 'Winning' : 'Outbid';
            $statusClass = $isLeading ? 'text-success' : 'text-danger';
            $timeLabel = display_time_remaining(date_diff($now, $endTime)) . ' left';
            $timeIsLive = true;
          } elseif ($row['OutcomeStatus'] === 'sold' && $isWinner) {
            $statusLabel = 'Won';
            $statusClass = 'text-success';
            $timeLabel = 'Ended ' . $endTime->format('j M H:i');
            $timeIsLive = false;
          } elseif ($row['OutcomeStatus'] === 'sold') {
            $statusLabel = 'Lost — sold to another buyer';
            $statusClass = 'text-muted';
            $timeLabel = 'Ended ' . $endTime->format('j M H:i');
            $timeIsLive = false;
          } elseif ($row['OutcomeStatus'] === 'reserve_not_met') {
            $statusLabel = 'Ended — reserve not met';
            $statusClass = 'text-muted';
            $timeLabel = 'Ended ' . $endTime->format('j M H:i');
            $timeIsLive = false;
          } elseif ($row['OutcomeStatus'] === 'no_bids') {
            $statusLabel = 'Ended — no bids';
            $statusClass = 'text-muted';
            $timeLabel = 'Ended ' . $endTime->format('j M H:i');
            $timeIsLive = false;
          } else {
            $statusLabel = $isLeading ? 'Highest bidder when closed' : 'Outbid when closed';
            $statusClass = 'text-muted';
            $timeLabel = 'Ended ' . $endTime->format('j M H:i');
            $timeIsLive = false;
          }

          $bidWord = ((int)$row['BidCount'] === 1) ? 'bid' : 'bids';
        ?>
        <li class="list-group-item py-3">
          <div class="d-flex justify-content-between align-items-start">
            <div class="mylistings-thumb mr-3">
              <?php if (!empty($row['ImagePath'])): ?>
                <img src="<?= htmlspecialchars($row['ImagePath']) ?>" alt="">
              <?php else: ?>
                <div class="mylistings-thumb-empty">No photo</div>
              <?php endif; ?>
            </div>
            <div class="pr-3 flex-grow-1">
              <h5 class="mb-1">
                <a href="listing.php?auction_id=<?= $auctionId ?>">
                  <?= htmlspecialchars($row['Title']) ?>
                </a>
              </h5>
              <p class="mb-1 <?= $statusClass ?> font-weight-bold">
                <?= htmlspecialchars($statusLabel) ?>
              </p>
              <p class="mb-0 text-muted small">
                Your highest bid: £<?= number_format((float)$row['MyHighestBid'], 2) ?>
                · Last bid <?= htmlspecialchars((new DateTime($row['MyLastBidTime']))->format('j M H:i')) ?>
              </p>
            </div>
            <div class="text-right text-nowrap">
              <div class="h5 mb-1">£<?= number_format((float)$row['CurrentPrice'], 2) ?></div>
              <small class="text-muted d-block"><?= (int)$row['BidCount'] ?> <?= $bidWord ?></small>
              <?php if (!empty($timeIsLive)): ?>
                <small
                  class="countdown-inline d-block"
                  data-countdown-end="<?= htmlspecialchars($endTime->format('c'), ENT_QUOTES, 'UTF-8') ?>"
                  data-countdown-suffix=" left"
                ><?= htmlspecialchars($timeLabel) ?></small>
              <?php else: ?>
                <small class="text-muted d-block"><?= htmlspecialchars($timeLabel) ?></small>
              <?php endif; ?>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<?php include_once("footer.php"); ?>
