<?php
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to create an auction.');

include_once("header.php");
require_once("database.php");

$userId = (int)$_SESSION['user_id'];
$role = $_SESSION['role'] ?? '';
$allowedRoles = ['seller', 'both', 'admin'];

if (!in_array($role, $allowedRoles, true)) {
  echo '<div class="container my-5"><div class="alert alert-warning">Please log in with a seller account to create or relist an auction.</div></div>';
  include_once("footer.php");
  exit;
}

$catStmt = $pdo->prepare("SELECT CategoryID, Name FROM Category ORDER BY Name ASC");
$catStmt->execute();
$categories = $catStmt->fetchAll();

$conditions = ['Unused - New', 'Used - Like New', 'Used - Good', 'Used - Fair', 'For Parts'];

$relistItem = null;
$relistId = 0;
if (isset($_GET['relist_item_id']) && is_numeric($_GET['relist_item_id'])) {
  $relistId = (int)$_GET['relist_item_id'];
} elseif (!empty($_SESSION['auction_form']['relist_item_id'])) {
  $relistId = (int)$_SESSION['auction_form']['relist_item_id'];
}

if ($relistId > 0) {
  $itemStmt = $pdo->prepare("
    SELECT i.ItemID, i.CategoryID, i.Title, i.Description, i.ItemCondition, i.ImagePath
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

$formErrors = $_SESSION['auction_form_errors'] ?? [];
$formData = $_SESSION['auction_form'] ?? [];
unset($_SESSION['auction_form_errors'], $_SESSION['auction_form']);

$titleValue = $formData['auctionTitle'] ?? ($relistItem['Title'] ?? '');
$detailsValue = $formData['auctionDetails'] ?? ($relistItem['Description'] ?? '');
$selectedCategory = isset($formData['auctionCategory'])
  ? (int)$formData['auctionCategory']
  : ($relistItem ? (int)$relistItem['CategoryID'] : 0);
$selectedCondition = $formData['auctionCondition'] ?? ($relistItem['ItemCondition'] ?? '');
$startPriceValue = $formData['auctionStartPrice'] ?? '';
$reservePriceValue = $formData['auctionReservePrice'] ?? '';
$buyNowPriceValue = $formData['auctionBuyNowPrice'] ?? '';
$endDateValue = $formData['auctionEndDate'] ?? '';
?>

<div class="container">
  <div style="max-width: 800px; margin: 10px auto">
    <h2 class="my-3"><?= $relistItem ? 'Relist item' : 'Create new auction' ?></h2>

    <?php if ($relistItem): ?>
      <div class="alert alert-info">
        Relisting <strong><?= htmlspecialchars($relistItem['Title']) ?></strong>. Enter a new price and future end date.
      </div>
    <?php endif; ?>

    <?php if (count($formErrors) > 0): ?>
      <div class="alert alert-danger">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-2">
          <?php foreach ($formErrors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <div id="clientFormError" class="alert alert-danger d-none" role="alert"></div>

    <div class="card">
      <div class="card-body">
        <form method="post" action="create_auction_result.php" enctype="multipart/form-data" id="createAuctionForm" novalidate>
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
              <?php
                $relistHasPhoto = $relistItem && !empty($relistItem['ImagePath']);
                $photoRequired = !$relistHasPhoto;
              ?>
              <input type="file" class="form-control-file" id="itemImage" name="itemImage"
                     accept="image/jpeg,image/png,image/gif,image/webp"
                     <?= $photoRequired ? 'required' : '' ?>
                     data-relist-has-photo="<?= $relistHasPhoto ? '1' : '0' ?>">
              <small class="form-text text-muted">
                <span class="text-danger">* Required.</span>
                JPEG, PNG, GIF or WebP, max 30&nbsp;MB.
                <?php if ($relistHasPhoto): ?>
                  Leave empty to keep the existing photo.
                <?php endif; ?>
              </small>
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
                <input type="number" step="0.01" min="0" class="form-control" id="auctionStartPrice" name="auctionStartPrice" value="<?= htmlspecialchars($startPriceValue) ?>" required>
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
                <input type="number" step="0.01" min="0" class="form-control" id="auctionReservePrice" name="auctionReservePrice" value="<?= htmlspecialchars($reservePriceValue) ?>">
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
                <input type="number" step="0.01" min="0" class="form-control" id="auctionBuyNowPrice" name="auctionBuyNowPrice" value="<?= htmlspecialchars($buyNowPriceValue) ?>">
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
              <input type="datetime-local" class="form-control" id="auctionEndDate" name="auctionEndDate" value="<?= htmlspecialchars($endDateValue) ?>" required>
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

<?php include_once("footer.php"); ?>

<script>
(function () {
  var form = document.getElementById('createAuctionForm');
  if (!form) return;

  var errorBox = document.getElementById('clientFormError');

  function showError(message) {
    errorBox.textContent = message;
    errorBox.classList.remove('d-none');
    errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function clearError() {
    errorBox.textContent = '';
    errorBox.classList.add('d-none');
  }

  // Block past dates in the end-date picker where the browser supports it.
  var endInput = document.getElementById('auctionEndDate');
  if (endInput) {
    var now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    endInput.min = now.toISOString().slice(0, 16);
  }

  form.addEventListener('submit', function (event) {
    clearError();

    var title = (document.getElementById('auctionTitle').value || '').trim();
    var details = (document.getElementById('auctionDetails').value || '').trim();
    var category = document.getElementById('auctionCategory').value;
    var condition = document.getElementById('auctionCondition').value;
    var startRaw = document.getElementById('auctionStartPrice').value;
    var reserveRaw = document.getElementById('auctionReservePrice').value;
    var buyNowRaw = document.getElementById('auctionBuyNowPrice').value;
    var endRaw = document.getElementById('auctionEndDate').value;
    var photo = document.getElementById('itemImage').files[0];

    if (!title) {
      event.preventDefault();
      showError('Please enter a title.');
      return;
    }
    if (!details) {
      event.preventDefault();
      showError('Please enter the item details.');
      return;
    }
    if (!category) {
      event.preventDefault();
      showError('Please choose a category.');
      return;
    }
    if (!condition) {
      event.preventDefault();
      showError('Please choose a condition.');
      return;
    }
    if (startRaw === '' || isNaN(startRaw) || Number(startRaw) < 0) {
      event.preventDefault();
      showError('Please enter a valid starting price.');
      return;
    }

    var start = Number(startRaw);
    if (reserveRaw !== '') {
      if (isNaN(reserveRaw) || Number(reserveRaw) < start) {
        event.preventDefault();
        showError('Reserve price must be empty or at least the starting price.');
        return;
      }
    }
    if (buyNowRaw !== '') {
      if (isNaN(buyNowRaw) || Number(buyNowRaw) < start) {
        event.preventDefault();
        showError('Buy It Now price must be empty or at least the starting price.');
        return;
      }
      if (reserveRaw !== '' && Number(buyNowRaw) < Number(reserveRaw)) {
        event.preventDefault();
        showError('Buy It Now price must be at least the reserve price.');
        return;
      }
    }
    if (!endRaw || isNaN(Date.parse(endRaw)) || Date.parse(endRaw) <= Date.now()) {
      event.preventDefault();
      showError('End date must be in the future.');
      return;
    }
    var relistHasPhoto = document.getElementById('itemImage').getAttribute('data-relist-has-photo') === '1';
    if (!photo && !relistHasPhoto) {
      event.preventDefault();
      showError('Please add a photo of the item.');
      return;
    }
    if (photo && photo.size > 30 * 1024 * 1024) {
      event.preventDefault();
      showError('Photo must be at most 30 MB.');
      return;
    }
  });
})();
</script>
