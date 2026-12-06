<?php
// Seller's own auctions. Login + seller role required.

require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to see your listings.');

include_once("header.php");
require_once("database.php");

$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$allowedRoles = ['seller', 'both', 'admin'];

if (!in_array($role, $allowedRoles, true)) {
  echo '<div class="container my-5"><div class="alert alert-warning">Please log in with a seller account to view your listings.</div></div>';
  include_once("footer.php");
  exit;
}

$perPage = 10;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($page !== false && $page !== null && $page > 0) ? $page : 1;

$countStmt = $pdo->prepare("
  SELECT COUNT(*)
  FROM Auction a
  JOIN Item i ON a.ItemID = i.ItemID
  WHERE i.SellerID = :seller_id
");
$countStmt->execute(['seller_id' => $userId]);
$total = (int)$countStmt->fetchColumn();
$maxPage = max(1, (int)ceil($total / $perPage));
$page = min($page, $maxPage);
$offset = ($page - 1) * $perPage;

$sql = "
  SELECT
    a.AuctionID,
    a.StartingPrice,
    a.ReservePrice,
    a.StartDateTime,
    a.EndDateTime,
    a.Status,
    ao.OutcomeStatus,
    i.ItemID,
    i.Title,
    i.Description,
    i.ItemCondition,
    i.ImagePath,
    c.Name AS CategoryName,
    COUNT(b.BidID) AS BidCount,
    MAX(b.Amount) AS HighestBid,
    EXISTS (
      SELECT 1
      FROM Auction live
      WHERE live.ItemID = i.ItemID
        AND live.Status = 'open'
        AND live.EndDateTime > NOW()
    ) AS HasLiveAuction
  FROM Auction a
  JOIN Item i ON a.ItemID = i.ItemID
  JOIN Category c ON i.CategoryID = c.CategoryID
  LEFT JOIN Bid b ON a.AuctionID = b.AuctionID
  LEFT JOIN Auction_Outcome ao ON a.AuctionID = ao.AuctionID
  WHERE i.SellerID = :seller_id
  GROUP BY
    a.AuctionID, a.StartingPrice, a.ReservePrice, a.StartDateTime,
    a.EndDateTime, a.Status, ao.OutcomeStatus, i.ItemID, i.Title,
    i.Description, i.ItemCondition, i.ImagePath, c.Name
  ORDER BY a.AuctionID DESC
  LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':seller_id', $userId, PDO::PARAM_INT);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$listings = $stmt->fetchAll();

function mylistings_page_url($pageNumber) {
  return 'mylistings.php?' . http_build_query(['page' => $pageNumber]);
}
?>

<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="my-0">My listings</h2>
    <a href="create_auction.php" class="btn btn-primary">+ Create auction</a>
  </div>

  <?php if ($total === 0): ?>
    <div class="alert alert-info">
      You haven't created any listings yet. <a href="create_auction.php">Create your first auction</a>.
    </div>
  <?php else: ?>
    <p class="text-muted mb-3"><?= $total ?> listing<?= $total === 1 ? '' : 's' ?> · page <?= $page ?> of <?= $maxPage ?></p>
    <ul class="list-group">
      <?php foreach ($listings as $row): ?>
        <?php
        // Show highest bid, otherwise show the starting price
        if ($row['HighestBid'] !== null) {
          $currentPrice = $row['HighestBid'];
        } else {
          $currentPrice = $row['StartingPrice'];
        }

        // Relist only if this auction finished unsold and the item has no live auction.
        $isFinished = ($row['Status'] !== 'open') || (strtotime($row['EndDateTime']) <= time());
        $isUnsold = ($row['OutcomeStatus'] !== 'sold');
        $hasLive = !empty($row['HasLiveAuction']);
        $canRelist = $isFinished && $isUnsold && !$hasLive;

        if ($row['OutcomeStatus'] === 'no_bids') {
          $statusLabel = 'closed with no bids';
        } elseif ($row['OutcomeStatus'] === 'reserve_not_met') {
          $statusLabel = 'closed — reserve not met';
        } elseif ($row['OutcomeStatus'] === 'sold') {
          $statusLabel = 'closed — sold';
        } elseif ($row['Status'] === 'open' && !$isFinished) {
          $statusLabel = 'open';
        } else {
          $statusLabel = $row['Status'];
        }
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
                <a href="listing.php?auction_id=<?= (int)$row['AuctionID'] ?>">
                  <?= htmlspecialchars($row['Title']) ?>
                </a>
              </h5>
              <p class="mb-1 text-muted">
                <?= htmlspecialchars($row['CategoryName']) ?> &middot;
                <?= htmlspecialchars($row['ItemCondition']) ?> &middot;
                Status: <strong><?= htmlspecialchars($statusLabel) ?></strong>
              </p>
              <p class="mb-0"><?= htmlspecialchars($row['Description']) ?></p>

              <?php if ($canRelist): ?>
                <div class="mt-2">
                  <a href="create_auction.php?relist_item_id=<?= (int)$row['ItemID'] ?>" class="btn btn-sm btn-outline-primary">
                    Relist item
                  </a>
                </div>
              <?php endif; ?>
            </div>

            <div class="text-right text-nowrap">
              <div class="h5 mb-1">&pound;<?= number_format((float)$currentPrice, 2) ?></div>
              <small class="text-muted d-block">Start: &pound;<?= number_format((float)$row['StartingPrice'], 2) ?></small>
              <small class="text-muted d-block"><?= (int)$row['BidCount'] ?> bids</small>
              <small class="text-muted d-block">Ends: <?= htmlspecialchars($row['EndDateTime']) ?></small>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($maxPage > 1): ?>
      <nav class="mt-4" aria-label="My listings pages">
        <ul class="pagination justify-content-center">
          <?php if ($page > 1): ?>
            <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(mylistings_page_url($page - 1)) ?>">Previous</a></li>
          <?php endif; ?>
          <?php for ($p = max(1, $page - 2); $p <= min($maxPage, $page + 2); $p++): ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= htmlspecialchars(mylistings_page_url($p)) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>
          <?php if ($page < $maxPage): ?>
            <li class="page-item"><a class="page-link" href="<?= htmlspecialchars(mylistings_page_url($page + 1)) ?>">Next</a></li>
          <?php endif; ?>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php
include_once("footer.php");
?>
