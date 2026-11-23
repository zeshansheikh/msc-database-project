<?php
# Load top navbar, database ($pdo), and optional helper file
include_once("header.php");
require_once("database.php");
if (file_exists("utilities.php")) {
  require_once("utilities.php");
}

# TODO 1: Check logged-in user (use seller #2 as temp fallback if login isn't set up yet)
$role = $_SESSION['role'] ?? $_SESSION['account_type'] ?? $_SESSION['RoleName'] ?? null;
$userId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null;

if (!$userId || !in_array($role, ['seller', 'both'], true)) {
  $userId = 2;
}
?>

<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="my-0">My listings</h2>
    <!-- Quick button to make another auction -->
    <a href="create_auction.php" class="btn btn-primary">+ Create auction</a>
  </div>

  <?php
  # TODO 2: Run SQL query to get this seller's auctions
  $stmt = $pdo->prepare("
    SELECT
      a.AuctionID,
      a.StartingPrice,
      a.ReservePrice,
      a.StartDateTime,
      a.EndDateTime,
      a.Status,
      i.ItemID,
      i.Title,
      i.Description,
      i.ItemCondition,
      c.Name AS CategoryName,
      COUNT(b.BidID) AS BidCount,
      MAX(b.Amount) AS HighestBid
    FROM Auction a
    INNER JOIN Item i ON a.ItemID = i.ItemID
    INNER JOIN Category c ON i.CategoryID = c.CategoryID
    LEFT JOIN Bid b ON a.AuctionID = b.AuctionID
    WHERE i.SellerID = :seller_id
    GROUP BY
      a.AuctionID, a.StartingPrice, a.ReservePrice, a.StartDateTime,
      a.EndDateTime, a.Status, i.ItemID, i.Title, i.Description,
      i.ItemCondition, c.Name
    ORDER BY a.AuctionID DESC
  ");
  # Run query safely with seller ID
  $stmt->execute([':seller_id' => (int)$userId]);
  # Store all rows in a list/array
  $listings = $stmt->fetchAll();
  ?>

  <!-- TODO 3: Show a message if empty, or loop through and print each listing -->
  <?php if (empty($listings)): ?>
    <div class="alert alert-info">You haven't created any listings yet. <a href="create_auction.php">Create your first auction</a>.</div>
  <?php else: ?>
    <ul class="list-group">
      <!-- Loop through each auction (like "for row in listings:") -->
      <?php foreach ($listings as $row): ?>
        <?php
        # Show highest bid if someone bid, otherwise show starting price
        $currentPrice = $row['HighestBid'] !== null ? $row['HighestBid'] : $row['StartingPrice'];
        $bidCount = (int)$row['BidCount'];
        ?>
        <li class="list-group-item py-3">
          <div class="d-flex justify-content-between align-items-start">
            <div class="pr-3">
              <h5 class="mb-1">
                <!-- Link to the listing page for this auction -->
                <a href="listing.php?auction_id=<?= (int)$row['AuctionID'] ?>">
                  <?= htmlspecialchars($row['Title']) ?>
                </a>
              </h5>
              <p class="mb-1 text-muted">
                <?= htmlspecialchars($row['CategoryName']) ?> &middot; <?= htmlspecialchars($row['ItemCondition']) ?> &middot; Status: <strong><?= htmlspecialchars($row['Status']) ?></strong>
              </p>
              <p class="mb-0"><?= htmlspecialchars($row['Description']) ?></p>
            </div>
            <div class="text-right text-nowrap">
              <div class="h5 mb-1">£<?= number_format((float)$currentPrice, 2) ?></div>
              <small class="text-muted d-block">Start: £<?= number_format((float)$row['StartingPrice'], 2) ?></small>
              <small class="text-muted d-block"><?= $bidCount ?> <?= $bidCount === 1 ? 'bid' : 'bids' ?></small>
              <small class="text-muted d-block">Ends: <?= htmlspecialchars($row['EndDateTime']) ?></small>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

<?php
# Load bottom footer
include_once("footer.php");
?>
