<?php
// Recommendations (E6): collaborative filtering.
// Suggests open auctions that other buyers, who bid on the same auctions
// as this user, are currently bidding on.
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to see recommendations.');
require_once("database.php");
require_once("utilities.php");

// Only accounts that can buy get recommendations.
$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['buyer', 'both', 'admin'], true)) {
  header("Location: browse.php");
  exit();
}

// Find users who bid on the same auctions as this user, then score each
// auction they bid on by how many of them bid on it.
$stmt = $pdo->prepare("
  SELECT a.AuctionID, i.Title, i.Description, i.ImagePath, i.ItemCondition, a.EndDateTime, a.StartingPrice,
    rec.Score, MAX(b.Amount) AS HighestBid, COUNT(b.BidID) AS NumBids
  FROM (
    SELECT other.AuctionID, COUNT(DISTINCT other.BuyerID) AS Score
    FROM Bid mine
    JOIN Bid same ON same.AuctionID = mine.AuctionID AND same.BuyerID <> mine.BuyerID
    JOIN Bid other ON other.BuyerID = same.BuyerID
    WHERE mine.BuyerID = ?
    GROUP BY other.AuctionID
  ) rec
  JOIN Auction a ON a.AuctionID = rec.AuctionID
  JOIN Item i ON i.ItemID = a.ItemID
  LEFT JOIN Bid b ON b.AuctionID = a.AuctionID
  WHERE a.Status = 'open' AND a.EndDateTime > NOW()
    AND i.SellerID <> ?
    AND a.AuctionID NOT IN (SELECT AuctionID FROM Bid WHERE BuyerID = ?)
  GROUP BY a.AuctionID, i.Title, i.Description, i.ImagePath, i.ItemCondition, a.EndDateTime, a.StartingPrice, rec.Score
  ORDER BY rec.Score DESC, a.EndDateTime
  LIMIT 10
");
$stmt->execute([$user_id, $user_id, $user_id]);
$recommendations = $stmt->fetchAll();
$personalised = count($recommendations) > 0;

// New buyers have no bids to compare yet, so show the most popular open
// auctions instead.
if (!$personalised) {
  $stmt = $pdo->prepare("
    SELECT a.AuctionID, i.Title, i.Description, i.ImagePath, i.ItemCondition, a.EndDateTime, a.StartingPrice,
      MAX(b.Amount) AS HighestBid, COUNT(b.BidID) AS NumBids
    FROM Auction a
    JOIN Item i ON i.ItemID = a.ItemID
    LEFT JOIN Bid b ON b.AuctionID = a.AuctionID
    WHERE a.Status = 'open' AND a.EndDateTime > NOW()
      AND i.SellerID <> ?
      AND a.AuctionID NOT IN (SELECT AuctionID FROM Bid WHERE BuyerID = ?)
    GROUP BY a.AuctionID, i.Title, i.Description, i.ImagePath, i.ItemCondition, a.EndDateTime, a.StartingPrice
    ORDER BY NumBids DESC, a.EndDateTime
    LIMIT 10
  ");
  $stmt->execute([$user_id, $user_id]);
  $recommendations = $stmt->fetchAll();
}

include_once("header.php");
?>

<div class="container">
<div class="page-kicker">For you</div>
<h1 class="page-title">Recommended auctions</h1>

<?php if ($personalised): ?>
  <p class="text-muted">Buyers who bid on the same auctions as you are also bidding on these.</p>
<?php else: ?>
  <p class="text-muted">Bid on some auctions to get personal recommendations. For now, here are the most popular live auctions.</p>
<?php endif ?>

<?php if (empty($recommendations)): ?>
  <div class="alert alert-info">There are no recommendations right now. Check back later.</div>
<?php else: ?>
  <div class="row">
  <?php
    foreach ($recommendations as $row) {
      // Show the highest bid, or the starting price if there are no bids yet.
      $price = $row['HighestBid'] ?? $row['StartingPrice'];
      print_listing_tile(
        $row['AuctionID'],
        $row['Title'],
        $price,
        $row['NumBids'],
        new DateTime($row['EndDateTime']),
        $row['ImagePath'] ?? null,
        $row['ItemCondition'] ?? null
      );
    }
  ?>
  </div>
<?php endif ?>
</div>

<?php include_once("footer.php")?>
