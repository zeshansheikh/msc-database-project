<?php
include_once("header.php");
require_once("database.php");

// 1. Check who is logged in and their role
$userId = 0;
if (isset($_SESSION['user_id'])) {
  $userId = (int)$_SESSION['user_id'];
} elseif (isset($_SESSION['UserID'])) {
  $userId = (int)$_SESSION['UserID'];
}

$role = $_SESSION['role'] ?? $_SESSION['account_type'] ?? $_SESSION['RoleName'] ?? '';
$allowedRoles = ['seller', 'both', 'admin'];

if ($userId <= 0 || !in_array($role, $allowedRoles, true)) {
  echo '<div class="container my-5"><div class="alert alert-warning">Please log in with a seller account to view your listings.</div></div>';
  include_once("footer.php");
  exit;
}

// 2. Get seller's auctions and outcome status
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
    MAX(b.Amount) AS HighestBid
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
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['seller_id' => $userId]);
$listings = $stmt->fetchAll();
?>

<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="my-0">My listings</h2>
    <a href="create_auction.php" class="btn btn-primary">+ Create auction</a>
  </div>

  <?php if (count($listings) === 0): ?>
    <div class="alert alert-info">
      You haven't created any listings yet. <a href="create_auction.php">Create your first auction</a>.
    </div>
  <?php else: ?>
    <ul class="list-group">
      <?php foreach ($listings as $row): ?>
        <?php
        // Show highest bid, otherwise show the starting price
        if ($row['HighestBid'] !== null) {
          $currentPrice = $row['HighestBid'];
        } else {
          $currentPrice = $row['StartingPrice'];
        }

        // Relist only if the auction has ended/closed without sale
        $isFinished = ($row['Status'] !== 'open') || (strtotime($row['EndDateTime']) <= time());
        $isUnsold = ($row['OutcomeStatus'] !== 'sold');
        $canRelist = $isFinished && $isUnsold;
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
                Status: <strong><?= htmlspecialchars($row['Status']) ?></strong>
                <?php if (!empty($row['OutcomeStatus'])): ?>
                  (<?= htmlspecialchars($row['OutcomeStatus']) ?>)
                <?php endif; ?>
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
  <?php endif; ?>
</div>

<?php
include_once("footer.php");
?>