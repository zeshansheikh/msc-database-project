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
  echo '<div class="container my-5"><div class="alert alert-warning">Please log in with a seller account to create or relist an auction.</div></div>';
  include_once("footer.php");
  exit;
}

// 2. The categories for the dropdown
$catStmt = $pdo->prepare("SELECT CategoryID, Name FROM Category ORDER BY Name ASC");
$catStmt->execute();
$categories = $catStmt->fetchAll();

// Item conditions to choose from
$conditions = ['Unused - New', 'Used - Like New', 'Used - Good', 'Used - Fair', 'For Parts'];

// 3. If relisting an unsold item owned by this user, reload its details
$relistItem = null;
if (isset($_GET['relist_item_id']) && is_numeric($_GET['relist_item_id'])) {
  $relistId = (int)$_GET['relist_item_id'];

  $itemStmt = $pdo->prepare("
    SELECT i.ItemID, i.CategoryID, i.Title, i.Description, i.ItemCondition
    FROM Item i
    WHERE i.ItemID = :item_id
      AND i.SellerID = :seller_id
      AND NOT EXISTS (
        SELECT 1
        FROM Auction a
        JOIN Auction_Outcome ao ON a.AuctionID = ao.AuctionID
        WHERE a.ItemID = i.ItemID AND ao.OutcomeStatus = 'sold'
      )
      AND NOT EXISTS (
        SELECT 1
        FROM Auction a
        WHERE a.ItemID = i.ItemID AND a.Status = 'open' AND a.EndDateTime > NOW()
      )
    LIMIT 1
  ");
  $itemStmt->execute([
    'item_id' => $relistId,
    'seller_id' => $userId
  ]);
  $relistItem = $itemStmt->fetch();
}

// Preset values for the auction form
$titleValue = $relistItem ? $relistItem['Title'] : '';
$detailsValue = $relistItem ? $relistItem['Description'] : '';
$selectedCategory = $relistItem ? (int)$relistItem['CategoryID'] : 0;
$selectedCondition = $relistItem ? $relistItem['ItemCondition'] : '';
?>

<div class="container">
  <div style="max-width: 800px; margin: 10px auto">
    <h2 class="my-3"><?= $relistItem ? 'Relist item' : 'Create new auction' ?></h2>

    <?php if ($relistItem): ?>
      <div class="alert alert-info">
        Relisting <strong><?= htmlspecialchars($relistItem['Title']) ?></strong>. Enter a new price and future end date.
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-body">
        <form method="post" action="create_auction_result.php" enctype="multipart/form-data">
          <?php if ($relistItem): ?>
            <input type="hidden" name="relist_item_id" value="<?= (int)$relistItem['ItemID'] ?>">
          <?php endif; ?>

          <div class="form-group row">
            <label for="auctionTitle" class="col-sm-2 col-form-label text-right">Title of auction</label>
            <div class="col-sm-10">
              <input
                type="text"
                class="form-control"
                id="auctionTitle"
                name="auctionTitle"
                maxlength="150"
                placeholder="e.g. Black mountain bike"
                value="<?= htmlspecialchars($titleValue) ?>"
                required
              >
              <small class="form-text text-muted"><span class="text-danger">* Required.</span> A short description of the item you're selling.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionDetails" class="col-sm-2 col-form-label text-right">Details</label>
            <div class="col-sm-10">
              <textarea class="form-control" id="auctionDetails" name="auctionDetails" rows="4" required><?= htmlspecialchars($detailsValue) ?></textarea>
              <small class="form-text text-muted"><span class="text-danger">* Required.</span> Full details of the listing to help bidders decide.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="itemImage" class="col-sm-2 col-form-label text-right">Photo</label>
            <div class="col-sm-10">
              <input type="file" class="form-control-file" id="itemImage" name="itemImage" accept="image/jpeg,image/png,image/gif,image/webp">
              <small class="form-text text-muted">Optional. JPEG, PNG, GIF or WebP, max 30&nbsp;MB.<?php if ($relistItem): ?> Leave empty to keep the existing photo.<?php endif; ?></small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionCategory" class="col-sm-2 col-form-label text-right">Category</label>
            <div class="col-sm-10">
              <select class="form-control" id="auctionCategory" name="auctionCategory" required>
                <option value="" <?= $selectedCategory === 0 ? 'selected' : '' ?> disabled>Choose...</option>
                <?php foreach ($categories as $cat): ?>
                  <?php $isSelected = ((int)$cat['CategoryID'] === $selectedCategory); ?>
                  <option value="<?= (int)$cat['CategoryID'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['Name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text text-muted"><span class="text-danger">* Required.</span> Select a category for this item.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionCondition" class="col-sm-2 col-form-label text-right">Condition</label>
            <div class="col-sm-10">
              <select class="form-control" id="auctionCondition" name="auctionCondition" required>
                <option value="" <?= $selectedCondition === '' ? 'selected' : '' ?> disabled>Choose...</option>
                <?php foreach ($conditions as $cond): ?>
                  <?php $isSelected = ($cond === $selectedCondition); ?>
                  <option value="<?= htmlspecialchars($cond) ?>" <?= $isSelected ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cond) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text text-muted"><span class="text-danger">* Required.</span> Item condition.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionStartPrice" class="col-sm-2 col-form-label text-right">Starting price</label>
            <div class="col-sm-10">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text">&pound;</span>
                </div>
                <input type="number" step="0.01" min="0" class="form-control" id="auctionStartPrice" name="auctionStartPrice" required>
              </div>
              <small class="form-text text-muted"><span class="text-danger">* Required.</span> Initial bid amount.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionReservePrice" class="col-sm-2 col-form-label text-right">Reserve price</label>
            <div class="col-sm-10">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text">&pound;</span>
                </div>
                <input type="number" step="0.01" min="0" class="form-control" id="auctionReservePrice" name="auctionReservePrice">
              </div>
              <small class="form-text text-muted">Optional. Must be at least the starting price if set.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionBuyNowPrice" class="col-sm-2 col-form-label text-right">Buy It Now price</label>
            <div class="col-sm-10">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text">&pound;</span>
                </div>
                <input type="number" step="0.01" min="0" class="form-control" id="auctionBuyNowPrice" name="auctionBuyNowPrice">
              </div>
              <small class="form-text text-muted">
                Optional. Leave blank for auction-only. If set, must be at least the starting price
                (and at least the reserve, if you set one).
              </small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionEndDate" class="col-sm-2 col-form-label text-right">End date</label>
            <div class="col-sm-10">
              <input type="datetime-local" class="form-control" id="auctionEndDate" name="auctionEndDate" required>
              <small class="form-text text-muted"><span class="text-danger">* Required.</span> Date and time for the auction to end.</small>
            </div>
          </div>

          <button type="submit" class="btn btn-primary form-control">
            <?= $relistItem ? 'Relist Auction' : 'Create Auction' ?>
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
include_once("footer.php");
?>