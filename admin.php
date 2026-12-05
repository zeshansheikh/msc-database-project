<?php
// Admin page (E2): manage categories and view site statistics.
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to open the admin page.');
require_once("database.php");

// Only admin accounts can use this page.
if (($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: browse.php");
  exit();
}

// Handle the category forms, then reload the page so a refresh doesn't resubmit.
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
      // Names must be unique (ignoring the category being renamed).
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
    // Get the name first, so the message can say which category it was.
    $stmt = $pdo->prepare("SELECT Name FROM Category WHERE CategoryID = ?");
    $stmt->execute([$id]);
    $cat_name = $stmt->fetchColumn();

    // A category can't be deleted while items still use it (foreign key from Item).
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
      $stmt = $pdo->prepare("DELETE FROM Category WHERE CategoryID = ?");
      $stmt->execute([$id]);
      $message = ['success', 'Category "' . $cat_name . '" deleted.'];
    }
  }

  $_SESSION['admin_message'] = $message;
  header("Location: admin.php");
  exit();
}

$message = $_SESSION['admin_message'] ?? null;
unset($_SESSION['admin_message']);

// Categories with how many items each one has.
$categories = $pdo->query("
  SELECT c.CategoryID, c.Name, COUNT(i.ItemID) AS NumItems
  FROM Category c
  LEFT JOIN Item i ON i.CategoryID = c.CategoryID
  GROUP BY c.CategoryID, c.Name
  ORDER BY c.Name
")->fetchAll();

// Users per role.
$users_per_role = $pdo->query("
  SELECT RoleName, COUNT(*) AS NumUsers
  FROM `User`
  GROUP BY RoleName
  ORDER BY RoleName
")->fetchAll();

// Open and closed auctions.
$auction_status = $pdo->query("
  SELECT Status, COUNT(*) AS NumAuctions
  FROM Auction
  GROUP BY Status
")->fetchAll();

// Sales per category: only auctions that closed as 'sold', using the winning bid.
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

// Total value of everything sold on the site.
$total_sales = $pdo->query("
  SELECT COUNT(*) AS NumSales, COALESCE(SUM(b.Amount), 0) AS SalesValue
  FROM Auction_Outcome o
  JOIN Bid b ON b.BidID = o.WinningBidID
  WHERE o.OutcomeStatus = 'sold'
")->fetch();

// The five auctions with the most bids.
$most_bid = $pdo->query("
  SELECT a.AuctionID, i.Title, a.Status, COUNT(b.BidID) AS NumBids
  FROM Auction a
  JOIN Item i ON i.ItemID = a.ItemID
  LEFT JOIN Bid b ON b.AuctionID = a.AuctionID
  GROUP BY a.AuctionID, i.Title, a.Status
  ORDER BY NumBids DESC, a.AuctionID
  LIMIT 5
")->fetchAll();

include_once("header.php");
?>

<div class="container">
<h2 class="my-3">Admin</h2>

<?php if ($message): ?>
  <div class="alert alert-<?php echo $message[0]; ?>"><?php echo htmlspecialchars($message[1]); ?></div>
<?php endif ?>

<h4 class="mt-4">Site statistics</h4>
<div class="row">
  <div class="col-md-4">
    <h6>Users per role</h6>
    <table class="table table-sm">
      <?php foreach ($users_per_role as $row): ?>
        <tr><td><?php echo htmlspecialchars($row['RoleName']); ?></td><td><?php echo $row['NumUsers']; ?></td></tr>
      <?php endforeach ?>
    </table>
  </div>
  <div class="col-md-4">
    <h6>Auctions</h6>
    <table class="table table-sm">
      <?php foreach ($auction_status as $row): ?>
        <tr><td><?php echo htmlspecialchars($row['Status']); ?></td><td><?php echo $row['NumAuctions']; ?></td></tr>
      <?php endforeach ?>
    </table>
  </div>
  <div class="col-md-4">
    <h6>Total sales</h6>
    <p class="lead mb-0">£<?php echo number_format($total_sales['SalesValue'], 2); ?></p>
    <p class="text-muted"><?php echo $total_sales['NumSales']; ?> item(s) sold</p>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <h6>Sales per category</h6>
    <table class="table table-sm">
      <thead><tr><th>Category</th><th>Sold</th><th>Value</th></tr></thead>
      <?php foreach ($sales_per_category as $row): ?>
        <tr>
          <td><?php echo htmlspecialchars($row['Name']); ?></td>
          <td><?php echo $row['NumSales']; ?></td>
          <td>£<?php echo number_format($row['SalesValue'], 2); ?></td>
        </tr>
      <?php endforeach ?>
    </table>
  </div>
  <div class="col-md-6">
    <h6>Most-bid auctions</h6>
    <table class="table table-sm">
      <thead><tr><th>Auction</th><th>Status</th><th>Bids</th></tr></thead>
      <?php foreach ($most_bid as $row): ?>
        <tr>
          <td><a href="listing.php?auction_id=<?php echo $row['AuctionID']; ?>"><?php echo htmlspecialchars($row['Title']); ?></a></td>
          <td><?php echo htmlspecialchars($row['Status']); ?></td>
          <td><?php echo $row['NumBids']; ?></td>
        </tr>
      <?php endforeach ?>
    </table>
  </div>
</div>

<h4 class="mt-4">Categories</h4>
<table class="table table-sm">
  <thead><tr><th>Name</th><th>Items</th><th>Rename</th><th></th></tr></thead>
  <?php foreach ($categories as $cat): ?>
    <tr>
      <td><?php echo htmlspecialchars($cat['Name']); ?></td>
      <td><?php echo $cat['NumItems']; ?></td>
      <td>
        <form method="POST" action="admin.php" class="form-inline">
          <input type="hidden" name="action" value="rename">
          <input type="hidden" name="category_id" value="<?php echo $cat['CategoryID']; ?>">
          <input type="text" name="name" class="form-control form-control-sm mr-2" maxlength="100" required
                 value="<?php echo htmlspecialchars($cat['Name']); ?>">
          <button type="submit" class="btn btn-sm btn-outline-primary">Rename</button>
        </form>
      </td>
      <td>
        <form method="POST" action="admin.php" onsubmit="return confirm('Delete this category?');">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="category_id" value="<?php echo $cat['CategoryID']; ?>">
          <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
</table>

<form method="POST" action="admin.php" class="form-inline mb-5">
  <input type="hidden" name="action" value="add">
  <input type="text" name="name" class="form-control mr-2" placeholder="New category name" maxlength="100" required>
  <button type="submit" class="btn btn-primary">Add category</button>
</form>

</div>

<?php include_once("footer.php")?>
