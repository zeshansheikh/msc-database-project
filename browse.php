<?php
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to browse auctions.');
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/utilities.php';

function browse_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$allowedConditions = ['Unused - New', 'Used - Like New', 'Used - Good', 'Used - Fair', 'For Parts'];

$keyword = trim((string)($_GET['keyword'] ?? ''));
$category = filter_input(INPUT_GET, 'cat', FILTER_VALIDATE_INT);
$category = ($category !== false && $category !== null && $category > 0) ? $category : null;

$condition = trim((string)($_GET['condition'] ?? ''));
if ($condition !== '' && !in_array($condition, $allowedConditions, true)) {
    $condition = '';
}

$minPriceRaw = trim((string)($_GET['min_price'] ?? ''));
$maxPriceRaw = trim((string)($_GET['max_price'] ?? ''));
$minPrice = ($minPriceRaw !== '' && is_numeric($minPriceRaw) && (float)$minPriceRaw >= 0)
    ? round((float)$minPriceRaw, 2) : null;
$maxPrice = ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float)$maxPriceRaw >= 0)
    ? round((float)$maxPriceRaw, 2) : null;
$priceError = null;
$applyPriceFilter = true;
if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
    $priceError = 'Minimum price cannot be greater than maximum price. The price filter was not applied.';
    $applyPriceFilter = false;
}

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
if ($condition !== '') {
    $where[] = 'i.ItemCondition = :item_condition';
    $params[':item_condition'] = $condition;
}
if ($minPrice !== null && $applyPriceFilter) {
    $where[] = 'COALESCE(b.HighestBid, a.StartingPrice) >= :min_price';
    $params[':min_price'] = $minPrice;
}
if ($maxPrice !== null && $applyPriceFilter) {
    $where[] = 'COALESCE(b.HighestBid, a.StartingPrice) <= :max_price';
    $params[':max_price'] = $maxPrice;
}
$whereSql = implode(' AND ', $where);

$fromSql = "FROM Auction a
    JOIN Item i ON i.ItemID = a.ItemID
    LEFT JOIN (
        SELECT AuctionID, MAX(Amount) AS HighestBid, COUNT(*) AS BidCount
        FROM Bid GROUP BY AuctionID
    ) b ON b.AuctionID = a.AuctionID";

$countSql = "SELECT COUNT(*) $fromSql WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$maxPage = max(1, (int)ceil($total / $perPage));
$page = min($page, $maxPage);
$offset = ($page - 1) * $perPage;

$listSql = "SELECT a.AuctionID, i.Title, i.Description, i.ImagePath, i.ItemCondition,
    a.EndDateTime,
    COALESCE(b.HighestBid, a.StartingPrice) AS CurrentPrice,
    COALESCE(b.BidCount, 0) AS BidCount
    $fromSql
    WHERE $whereSql
    ORDER BY {$sortOptions[$ordering]}
    LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($listSql);
foreach ($params as $name => $value) {
    $type = PDO::PARAM_STR;
    if ($name === ':category_id') {
        $type = PDO::PARAM_INT;
    } elseif ($name === ':min_price' || $name === ':max_price') {
        $type = PDO::PARAM_STR; 
    }
    $stmt->bindValue($name, $value, $type);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$listings = $stmt->fetchAll();

function browse_page_url($pageNumber, $keyword, $category, $ordering, $condition, $minPrice, $maxPrice) {
    $query = [
        'keyword' => $keyword,
        'cat' => $category ?? 'all',
        'order_by' => $ordering,
        'page' => $pageNumber,
    ];
    if ($condition !== '') {
        $query['condition'] = $condition;
    }
    if ($minPrice !== null) {
        $query['min_price'] = $minPrice;
    }
    if ($maxPrice !== null) {
        $query['max_price'] = $maxPrice;
    }
    return 'browse.php?' . http_build_query($query);
}

include_once __DIR__ . '/header.php';
?>
<div class="container mt-4">
  <div class="page-kicker">Catalogue</div>
  <h1 class="page-title">Currently taking bids</h1>
  <form method="get" action="browse.php" class="browse-toolbar">
    <div class="form-row align-items-end">
      <div class="form-group col-md-5">
        <label for="keyword">Search items</label>
        <div class="search-clear-wrap">
          <input class="form-control" type="search" id="keyword" name="keyword" placeholder="Search title or description" value="<?= browse_escape($keyword) ?>" autocomplete="off">
          <button type="button" class="search-clear-btn" id="keywordClear" aria-label="Clear search"<?= $keyword === '' ? ' hidden' : '' ?>>&times;</button>
        </div>
      </div>
      <div class="form-group col-md-3">
        <label for="cat">Category</label>
        <select class="form-control" id="cat" name="cat">
          <option value="all">All categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int)$cat['CategoryID'] ?>" <?= $category === (int)$cat['CategoryID'] ? 'selected' : '' ?>><?= browse_escape($cat['Name']) ?></option>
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
    <div class="form-row align-items-end">
      <div class="form-group col-md-4">
        <label for="condition">Condition</label>
        <select class="form-control" id="condition" name="condition">
          <option value="">All conditions</option>
          <?php foreach ($allowedConditions as $cond): ?>
            <option value="<?= browse_escape($cond) ?>" <?= $condition === $cond ? 'selected' : '' ?>><?= browse_escape($cond) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group col-md-2">
        <label for="min_price">Min price</label>
        <input class="form-control" type="number" id="min_price" name="min_price" min="0" step="0.01" placeholder="0" value="<?= $minPrice !== null ? browse_escape(number_format($minPrice, 2, '.', '')) : '' ?>">
      </div>
      <div class="form-group col-md-2">
        <label for="max_price">Max price</label>
        <input class="form-control" type="number" id="max_price" name="max_price" min="0" step="0.01" placeholder="Any" value="<?= $maxPrice !== null ? browse_escape(number_format($maxPrice, 2, '.', '')) : '' ?>">
      </div>
    </div>
  </form>

  <?php if ($priceError !== null): ?>
    <div class="alert alert-warning"><?= browse_escape($priceError) ?></div>
  <?php endif; ?>

  <p class="browse-count"><?= $total ?> active auction<?= $total === 1 ? '' : 's' ?> found.</p>
  <?php if (!$listings): ?>
    <div class="alert alert-info">No active auctions match your filters. Try another keyword, category, condition, or price range.</div>
  <?php else: ?>
    <div class="row">
      <?php foreach ($listings as $listing): ?>
        <?php
          print_listing_tile(
              (int)$listing['AuctionID'],
              $listing['Title'],
              (float)$listing['CurrentPrice'],
              (int)$listing['BidCount'],
              new DateTime($listing['EndDateTime']),
              $listing['ImagePath'] ?? null,
              $listing['ItemCondition'] ?? null
          );
        ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($maxPage > 1): ?>
    <nav class="mt-4" aria-label="Auction result pages">
      <ul class="pagination justify-content-center">
        <?php if ($page > 1): ?>
          <li class="page-item"><a class="page-link" href="<?= browse_escape(browse_page_url($page - 1, $keyword, $category, $ordering, $condition, $minPrice, $maxPrice)) ?>">Previous</a></li>
        <?php endif; ?>
        <?php for ($p = max(1, $page - 2); $p <= min($maxPage, $page + 2); $p++): ?>
          <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= browse_escape(browse_page_url($p, $keyword, $category, $ordering, $condition, $minPrice, $maxPrice)) ?>"><?= $p ?></a></li>
        <?php endfor; ?>
        <?php if ($page < $maxPage): ?>
          <li class="page-item"><a class="page-link" href="<?= browse_escape(browse_page_url($page + 1, $keyword, $category, $ordering, $condition, $minPrice, $maxPrice)) ?>">Next</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>
<?php include_once __DIR__ . '/footer.php'; ?>

<script>
// Clear button for the search box (works in all browsers).
(function () {
  var input = document.getElementById('keyword');
  var clearBtn = document.getElementById('keywordClear');
  if (!input || !clearBtn) return;

  function syncClear() {
    if (input.value.length > 0) {
      clearBtn.removeAttribute('hidden');
    } else {
      clearBtn.setAttribute('hidden', 'hidden');
    }
  }

  input.addEventListener('input', syncClear);
  clearBtn.addEventListener('click', function () {
    input.value = '';
    syncClear();
    input.focus();
  });
})();
</script>
