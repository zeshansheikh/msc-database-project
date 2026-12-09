<?php
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to open the admin page.');
require_once("database.php");

// Only admin accounts can use this page.
if (($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: browse.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $id = (int)($_POST['category_id'] ?? 0);
  $name = trim($_POST['name'] ?? '');
  $message = null;

  if ($action === 'add' || $action === 'rename') {
    if ($name === '' || strlen($name) > 100) {
      $message = ['danger', 'Category names must be between 1 and 100 characters.'];
    }
    else {
      // Making sure category names are unique 
      $stmt = $pdo->prepare("SELECT COUNT(*) FROM Category WHERE Name = ? AND CategoryID <> ?");
      $stmt->execute([$name, $id]);
      if ($stmt->fetchColumn() > 0) {
        $message = ['danger', 'A category called "' . $name . '" already exists.'];
      }
      else if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO Category (Name) VALUES (?)");
        $stmt->execute([$name]);
        $message = ['success', 'Category "' . $name . '" added.'];
      }
      else {
        $stmt = $pdo->prepare("UPDATE Category SET Name = ? WHERE CategoryID = ?");
        $stmt->execute([$name, $id]);
        $message = ['success', 'Category renamed to "' . $name . '".'];
      }
    }
  }
  else if ($action === 'delete') {
    $stmt = $pdo->prepare("SELECT Name FROM Category WHERE CategoryID = ?");
    $stmt->execute([$id]);
    $cat_name = $stmt->fetchColumn();

    // A ctaegory can't be deleted if items are still using it
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Item WHERE CategoryID = ?");
    $stmt->execute([$id]);
    $items = $stmt->fetchColumn();

    if ($cat_name === false) {
      $message = ['danger', 'That category no longer exists.'];
    }
    else if ($items > 0) {
      $message = ['danger', 'Category "' . $cat_name . "\" can't be deleted because $items item(s) use it."];
    }
    else {
      try {
        $stmt = $pdo->prepare("DELETE FROM Category WHERE CategoryID = ?");
        $stmt->execute([$id]);
        $message = ['success', 'Category "' . $cat_name . '" deleted.'];
      } catch (PDOException $e) {
        // 1451: a seller added an item to this category after the count above.
        if ((int)($e->errorInfo[1] ?? 0) !== 1451) {
          throw $e;
        }
        $message = ['danger', 'Category "' . $cat_name . "\" can't be deleted because items are using it."];
      }
    }
  }
  $_SESSION['admin_message'] = $message;
  header('Location: admin.php', true, 303);
  exit();
}

$message = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);

// Calculates how many items each category has
$categories = $pdo->query("
  SELECT c.CategoryID, c.Name, COUNT(i.ItemID) AS NumItems
  FROM Category c
  LEFT JOIN Item i ON i.CategoryID = c.CategoryID
  GROUP BY c.CategoryID, c.Name
  ORDER BY c.Name
")->fetchAll();

// Calculates number of users per role
$users_per_role = $pdo->query("
  SELECT RoleName, COUNT(*) AS NumUsers
  FROM `User`
  GROUP BY RoleName
  ORDER BY RoleName
")->fetchAll();

// Calculates number of open and close auctions
$auction_status = $pdo->query("
  SELECT Status, COUNT(*) AS NumAuctions
  FROM Auction
  GROUP BY Status
")->fetchAll();

// Calculates number of sales per category
$sales_per_category = $pdo->query("
  SELECT c.Name, COUNT(o.AuctionID) AS NumSales, COALESCE(SUM(b.Amount), 0) AS SalesValue
  FROM Category c
  LEFT JOIN Item i ON i.CategoryID = c.CategoryID
  LEFT JOIN Auction a ON a.ItemID = i.ItemID
  LEFT JOIN Auction_Outcome o ON o.AuctionID = a.AuctionID AND o.OutcomeStatus = 'sold'
  LEFT JOIN Bid b ON b.BidID = o.WinningBidID
  GROUP BY c.CategoryID, c.Name
  ORDER BY SalesValue DESC, c.Name
")->fetchAll();

// Calculates the total value of everything sold on the site.
$total_sales = $pdo->query("
  SELECT COUNT(*) AS NumSales, COALESCE(SUM(b.Amount), 0) AS SalesValue
  FROM Auction_Outcome o
  JOIN Bid b ON b.BidID = o.WinningBidID
  WHERE o.OutcomeStatus = 'sold'
")->fetch();

// Calculates the five auctions with the most bids.
$most_bid = $pdo->query("
  SELECT a.AuctionID, i.Title, a.Status, COUNT(b.BidID) AS NumBids
  FROM Auction a
  JOIN Item i ON i.ItemID = a.ItemID
  LEFT JOIN Bid b ON b.AuctionID = a.AuctionID
  GROUP BY a.AuctionID, i.Title, a.Status
  ORDER BY NumBids DESC, a.AuctionID
  LIMIT 5
")->fetchAll();

$total_users = 0;
foreach ($users_per_role as $row) {
  $total_users += (int)$row['NumUsers'];
}

$auctions_open = 0;
$auctions_closed = 0;
$auctions_total = 0;
foreach ($auction_status as $row) {
  $n = (int)$row['NumAuctions'];
  $auctions_total += $n;
  if ($row['Status'] === 'open') {
    $auctions_open = $n;
  } elseif ($row['Status'] === 'closed') {
    $auctions_closed = $n;
  }
}

$max_category_sales = 0.0;
foreach ($sales_per_category as $row) {
  $max_category_sales = max($max_category_sales, (float)$row['SalesValue']);
}

$max_bid_count = 0;
foreach ($most_bid as $row) {
  $max_bid_count = max($max_bid_count, (int)$row['NumBids']);
}

include_once("header.php");
?>

<div class="container admin-page">
  <div class="page-kicker">Operations</div>
  <h1 class="page-title">Admin</h1>
  <p class="admin-lead">Site-wide figures and category management for Group 22 Auctions.</p>

<?php if ($message): ?>
  <div class="alert alert-<?php echo htmlspecialchars($message[0]); ?>"><?php echo htmlspecialchars($message[1]); ?></div>
<?php endif ?>

  <section class="admin-section" aria-labelledby="admin-stats-heading">
    <div class="admin-section-head">
      <h2 id="admin-stats-heading" class="admin-section-title">Site statistics</h2>
      <p class="admin-section-copy">Live aggregates from users, auctions, bids, and sales.</p>
    </div>

    <div class="admin-hero">
      <div class="admin-hero-main">
        <p class="admin-metric-label">Total sales</p>
        <p class="admin-hero-value">£<?php echo number_format((float)$total_sales['SalesValue'], 2); ?></p>
        <p class="admin-hero-note"><?php echo (int)$total_sales['NumSales']; ?> item<?php echo ((int)$total_sales['NumSales'] === 1) ? '' : 's'; ?> sold across the marketplace</p>
      </div>
      <div class="admin-hero-side">
        <div class="admin-metric">
          <p class="admin-metric-label">Users</p>
          <p class="admin-metric-value"><?php echo (int)$total_users; ?></p>
        </div>
        <div class="admin-metric">
          <p class="admin-metric-label">Live auctions</p>
          <p class="admin-metric-value"><?php echo (int)$auctions_open; ?></p>
        </div>
        <div class="admin-metric">
          <p class="admin-metric-label">Closed</p>
          <p class="admin-metric-value"><?php echo (int)$auctions_closed; ?></p>
        </div>
        <div class="admin-metric">
          <p class="admin-metric-label">All auctions</p>
          <p class="admin-metric-value"><?php echo (int)$auctions_total; ?></p>
        </div>
      </div>
    </div>

    <div class="admin-panels">
      <div class="admin-panel">
        <h3 class="admin-panel-title">Users by role</h3>
        <ul class="admin-role-list">
          <?php foreach ($users_per_role as $row):
            $share = $total_users > 0 ? ((int)$row['NumUsers'] / $total_users) * 100 : 0;
          ?>
            <li>
              <div class="admin-role-row">
                <span class="admin-role-name"><?php echo htmlspecialchars($row['RoleName']); ?></span>
                <span class="admin-role-count"><?php echo (int)$row['NumUsers']; ?></span>
              </div>
              <div class="admin-bar" aria-hidden="true">
                <span class="admin-bar-fill" style="width: <?php echo number_format($share, 1); ?>%"></span>
              </div>
            </li>
          <?php endforeach ?>
        </ul>
      </div>

      <div class="admin-panel admin-panel-wide">
        <h3 class="admin-panel-title">Items sold by category</h3>
        <?php if (!$sales_per_category): ?>
          <p class="text-muted mb-0">No categories yet.</p>
        <?php else:
          $chart_labels = [];
          $chart_sold = [];
          $chart_value = [];
          foreach ($sales_per_category as $row) {
            $chart_labels[] = $row['Name'];
            $chart_sold[] = (int)$row['NumSales'];
            $chart_value[] = round((float)$row['SalesValue'], 2);
          }
        ?>
          <div class="admin-chart-wrap">
            <canvas id="salesByCategoryChart" aria-label="Bar chart of items sold per category" role="img"></canvas>
          </div>
          <p class="admin-chart-hint text-muted mb-0">Hover a bar for sold count and £ sales value.</p>
          <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
          <script>
          (function () {
            var labels = <?php echo json_encode($chart_labels, JSON_UNESCAPED_UNICODE); ?>;
            var sold = <?php echo json_encode($chart_sold); ?>;
            var values = <?php echo json_encode($chart_value); ?>;
            var canvas = document.getElementById('salesByCategoryChart');
            if (!canvas || typeof Chart === 'undefined') return;
            new Chart(canvas, {
              type: 'bar',
              data: {
                labels: labels,
                datasets: [{
                  label: 'Items sold',
                  data: sold,
                  backgroundColor: 'rgba(26, 47, 90, 0.85)',
                  hoverBackgroundColor: 'rgba(26, 47, 90, 1)',
                  borderWidth: 0,
                  borderRadius: 2,
                  maxBarThickness: 48
                }]
              },
              options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                  legend: { display: false },
                  tooltip: {
                    callbacks: {
                      afterLabel: function (ctx) {
                        var v = values[ctx.dataIndex];
                        return 'Value: £' + Number(v).toFixed(2);
                      }
                    }
                  }
                },
                scales: {
                  x: {
                    ticks: { maxRotation: 45, minRotation: 0, color: '#5c584f' },
                    grid: { display: false }
                  },
                  y: {
                    beginAtZero: true,
                    min: 0,
                    max: 50,
                    ticks: {
                      precision: 0,
                      stepSize: 10,
                      color: '#5c584f'
                    },
                    title: {
                      display: true,
                      text: 'Items sold',
                      color: '#5c584f'
                    },
                    grid: { color: 'rgba(11, 13, 18, 0.06)' }
                  }
                }
              }
            });
          })();
          </script>
        <?php endif ?>
      </div>

      <div class="admin-panel admin-panel-wide">
        <h3 class="admin-panel-title">Most-bid auctions</h3>
        <?php if (!$most_bid): ?>
          <p class="text-muted mb-0">No auctions yet.</p>
        <?php else: ?>
          <ol class="admin-rank-list">
            <?php foreach ($most_bid as $i => $row):
              $bids = (int)$row['NumBids'];
              $share = $max_bid_count > 0 ? ($bids / $max_bid_count) * 100 : 0;
              $statusLabel = $row['Status'] === 'open' ? 'open' : 'closed';
            ?>
              <li>
                <span class="admin-rank-index"><?php echo $i + 1; ?></span>
                <div class="admin-rank-body">
                  <div class="admin-rank-top">
                    <a class="admin-rank-title" href="listing.php?auction_id=<?php echo (int)$row['AuctionID']; ?>">
                      <?php echo htmlspecialchars($row['Title']); ?>
                    </a>
                    <span class="admin-rank-bids"><?php echo $bids; ?> bid<?php echo $bids === 1 ? '' : 's'; ?></span>
                  </div>
                  <div class="admin-rank-meta">Status: <?php echo htmlspecialchars($statusLabel); ?></div>
                  <div class="admin-bar" aria-hidden="true">
                    <span class="admin-bar-fill" style="width: <?php echo number_format($share, 1); ?>%"></span>
                  </div>
                </div>
              </li>
            <?php endforeach ?>
          </ol>
        <?php endif ?>
      </div>
    </div>
  </section>

  <section class="admin-section" aria-labelledby="admin-cats-heading">
    <div class="admin-section-head">
      <h2 id="admin-cats-heading" class="admin-section-title">Categories</h2>
      <p class="admin-section-copy">Add, rename, or remove catalogue categories. Categories in use cannot be deleted.</p>
    </div>

    <div class="admin-panel admin-panel-table">
      <table class="table admin-table mb-0">
        <thead>
          <tr>
            <th>Name</th>
            <th>Items</th>
            <th>Rename</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $cat): ?>
            <tr>
              <td class="admin-cat-name"><?php echo htmlspecialchars($cat['Name']); ?></td>
              <td><?php echo (int)$cat['NumItems']; ?></td>
              <td>
                <form method="POST" action="admin.php" class="admin-inline-form">
                  <input type="hidden" name="action" value="rename">
                  <input type="hidden" name="category_id" value="<?php echo (int)$cat['CategoryID']; ?>">
                  <input type="text" name="name" class="form-control form-control-sm" maxlength="100" required
                         value="<?php echo htmlspecialchars($cat['Name']); ?>">
                  <button type="submit" class="btn btn-sm btn-outline-primary">Rename</button>
                </form>
              </td>
              <td class="text-right">
                <form method="POST" action="admin.php" onsubmit="return confirm('Delete this category?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="category_id" value="<?php echo (int)$cat['CategoryID']; ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach ?>
        </tbody>
      </table>
    </div>

    <form method="POST" action="admin.php" class="admin-add-form">
      <input type="hidden" name="action" value="add">
      <label class="sr-only" for="adminNewCategory">New category name</label>
      <input type="text" id="adminNewCategory" name="name" class="form-control" placeholder="New category name" maxlength="100" required>
      <button type="submit" class="btn btn-primary">Add category</button>
    </form>
  </section>
</div>

<?php include_once("footer.php"); ?>
