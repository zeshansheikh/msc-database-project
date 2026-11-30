<?php
// Component 3: standalone review version. Does not replace browse.php.
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/utilities.php';

function c3_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$keyword = trim((string)($_GET['keyword'] ?? ''));
$category = filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT);
$category = ($category !== false && $category !== null && $category > 0) ? $category : null;
$ordering = (string)($_GET['order_by'] ?? 'date');
$sortOptions = [
    'pricelow' => 'CurrentPrice ASC, a.EndDateTime ASC, a.AuctionID ASC',
    'pricehigh' => 'CurrentPrice DESC, a.EndDateTime ASC, a.AuctionID ASC',
    'date' => 'a.EndDateTime ASC, a.AuctionID ASC',
];
if (!array_key_exists($ordering, $sortOptions)) {
    $ordering = 'date';
}
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($page !== false && $page !== null && $page > 0) ? $page : 1;
$perPage = 10;

$categories = $pdo->query('SELECT CategoryID, Name FROM Category ORDER BY Name')->fetchAll();
$where = ["a.Status = 'open'", 'a.StartDateTime <= NOW()', 'a.EndDateTime > NOW()'];
$params = [];
if ($keyword !== '') {
    $where[] = '(i.Title LIKE :title_keyword OR i.Description LIKE :description_keyword)';
    $params[':title_keyword'] = '%' . $keyword . '%';
    $params[':description_keyword'] = '%' . $keyword . '%';
}
if ($category !== null) {
    $where[] = 'i.CategoryID = :category_id';
    $params[':category_id'] = $category;
}
$whereSql = implode(' AND ', $where);
$countSql = "SELECT COUNT(*) FROM Auction a JOIN Item i ON i.ItemID = a.ItemID WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$maxPage = max(1, (int)ceil($total / $perPage));
$page = min($page, $maxPage);
$offset = ($page - 1) * $perPage;

// The derived table gives exactly one row per auction and avoids duplicate
// listings when an auction has several bids.
$listSql = "SELECT a.AuctionID, i.ItemID, i.Title, i.Description, c.Name AS CategoryName,
    a.EndDateTime,
    COALESCE(b.HighestBid, a.StartingPrice) AS CurrentPrice,
    COALESCE(b.BidCount, 0) AS BidCount
    FROM Auction a
    JOIN Item i ON i.ItemID = a.ItemID
    JOIN Category c ON c.CategoryID = i.CategoryID
    LEFT JOIN (
        SELECT AuctionID, MAX(Amount) AS HighestBid, COUNT(*) AS BidCount
        FROM Bid GROUP BY AuctionID
    ) b ON b.AuctionID = a.AuctionID
    WHERE $whereSql
    ORDER BY {$sortOptions[$ordering]}
    LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($listSql);
foreach ($params as $name => $value) {
    $stmt->bindValue($name, $value, $name === ':category_id' ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$listings = $stmt->fetchAll();

function c3_page_url($pageNumber, $keyword, $category, $ordering) {
    return 'browse_component3.php?' . http_build_query([
        'keyword' => $keyword,
        'cat' => $category ?? 'all',
        'order_by' => $ordering,
        'page' => $pageNumber,
    ]);
}

include_once __DIR__ . '/header.php';
?>
<div class="container mt-4">
  <h2 class="mb-3">Browse auction listings</h2>
  <p class="text-muted">Component 3 review version — search, category browsing and sorting.</p>
  <form method="get" action="browse_component3.php" class="mb-4">
    <div class="form-row align-items-end">
      <div class="form-group col-md-5">
        <label for="keyword">Search items</label>
        <input class="form-control" type="search" id="keyword" name="keyword" placeholder="Search title or description" value="<?= c3_escape($keyword) ?>">
      </div>
      <div class="form-group col-md-3">
        <label for="cat">Category</label>
        <select class="form-control" id="cat" name="cat">
          <option value="all">All categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['CategoryID'] ?>" <?= $category === (int)$cat['CategoryID'] ? 'selected' : '' ?>><?= c3_escape($cat['Name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group col-md-3">
        <label for="order_by">Sort by</label>
        <select class="form-control" id="order_by" name="order_by">
          <option value="date" <?= $ordering === 'date' ? 'selected' : '' ?>>Ending soonest</option>
          <option value="pricelow" <?= $ordering === 'pricelow' ? 'selected' : '' ?>>Price: low to high</option>
          <option value="pricehigh" <?= $ordering === 'pricehigh' ? 'selected' : '' ?>>Price: high to low</option>
        </select>
      </div>
      <div class="form-group col-md-1">
        <button class="btn btn-primary" type="submit">Search</button>
      </div>
    </div>
  </form>

  <p><?= $total ?> active auction<?= $total === 1 ? '' : 's' ?> found.</p>
  <?php if (!$listings): ?>
    <div class="alert alert-info">No active auctions match your search. Try another keyword or category.</div>
  <?php else: ?>
    <ul class="list-group">
      <?php foreach ($listings as $listing): ?>
        <?php
          // Escape user-generated strings before passing to the shared rendering helper.
          print_listing_li(
              (int)$listing['ItemID'],
              c3_escape($listing['Title']),
              c3_escape($listing['Description']),
              (float)$listing['CurrentPrice'],
              (int)$listing['BidCount'],
              new DateTime($listing['EndDateTime'])
          );
        ?>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php if ($maxPage > 1): ?>
    <nav class="mt-4" aria-label="Auction result pages">
      <ul class="pagination justify-content-center">
        <?php if ($page > 1): ?>
          <li class="page-item"><a class="page-link" href="<?= c3_escape(c3_page_url($page - 1, $keyword, $category, $ordering)) ?>">Previous</a></li>
        <?php endif; ?>
        <?php for ($p = max(1, $page - 2); $p <= min($maxPage, $page + 2); $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= c3_escape(c3_page_url($p, $keyword, $category, $ordering)) ?>"><?= $p ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $maxPage): ?>
          <li class="page-item"><a class="page-link" href="<?= c3_escape(c3_page_url($page + 1, $keyword, $category, $ordering)) ?>">Next</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>
<?php include_once __DIR__ . '/footer.php'; ?>
