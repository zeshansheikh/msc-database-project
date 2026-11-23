<?php
# Load top navbar and start the session
include_once("header.php");
# Connect to the database ($pdo)
require_once("database.php");

# Check who is logged in from the session
$role = $_SESSION['role'] ?? $_SESSION['account_type'] ?? $_SESSION['RoleName'] ?? null;
$userId = $_SESSION['user_id'] ?? $_SESSION['UserID'] ?? null;

# Temp test fallback: pretend we are seller #2 if login isn't set up yet
if (!$userId || !in_array($role, ['seller', 'both'], true)) {
  $userId = 2;
}

# Grab categories from the database for the dropdown list
$categories = $pdo->query("SELECT CategoryID, Name FROM Category ORDER BY Name ASC")->fetchAll();
# Allowed item conditions from the database rules
$conditions = ['Unused - New', 'Used - Like New', 'Used - Good', 'Used - Fair', 'For Parts'];
?>

<div class="container">
  <div style="max-width: 800px; margin: 10px auto">
    <h2 class="my-3">Create new auction</h2>
    <div class="card">
      <div class="card-body">
        <!-- Send form answers to create_auction_result.php using POST -->
        <form method="post" action="create_auction_result.php">
          <div class="form-group row">
            <label for="auctionTitle" class="col-sm-2 col-form-label text-right">Title of auction</label>
            <div class="col-sm-10">
              <input type="text" class="form-control" id="auctionTitle" name="auctionTitle" maxlength="150" placeholder="e.g. Black mountain bike" required>
              <small id="titleHelp" class="form-text text-muted"><span class="text-danger">* Required.</span> A short description of the item you're selling.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionDetails" class="col-sm-2 col-form-label text-right">Details</label>
            <div class="col-sm-10">
              <textarea class="form-control" id="auctionDetails" name="auctionDetails" rows="4" required></textarea>
              <small id="detailsHelp" class="form-text text-muted"><span class="text-danger">* Required.</span> Full details of the listing to help bidders decide.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionCategory" class="col-sm-2 col-form-label text-right">Category</label>
            <div class="col-sm-10">
              <select class="form-control" id="auctionCategory" name="auctionCategory" required>
                <option value="" selected disabled>Choose...</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['CategoryID'] ?>"><?= htmlspecialchars($cat['Name']) ?></option>
                <?php endforeach; ?>
              </select>
              <small id="categoryHelp" class="form-text text-muted"><span class="text-danger">* Required.</span> Select a category for this item.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionCondition" class="col-sm-2 col-form-label text-right">Condition</label>
            <div class="col-sm-10">
              <select class="form-control" id="auctionCondition" name="auctionCondition" required>
                <option value="" selected disabled>Choose...</option>
                <?php foreach ($conditions as $cond): ?>
                  <option value="<?= htmlspecialchars($cond) ?>"><?= htmlspecialchars($cond) ?></option>
                <?php endforeach; ?>
              </select>
              <small id="conditionHelp" class="form-text text-muted"><span class="text-danger">* Required.</span> Item condition.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionStartPrice" class="col-sm-2 col-form-label text-right">Starting price</label>
            <div class="col-sm-10">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text">£</span>
                </div>
                <input type="number" step="0.01" min="0" class="form-control" id="auctionStartPrice" name="auctionStartPrice" required>
              </div>
              <small id="startBidHelp" class="form-text text-muted"><span class="text-danger">* Required.</span> Initial bid amount.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionReservePrice" class="col-sm-2 col-form-label text-right">Reserve price</label>
            <div class="col-sm-10">
              <div class="input-group">
                <div class="input-group-prepend">
                  <span class="input-group-text">£</span>
                </div>
                <input type="number" step="0.01" min="0" class="form-control" id="auctionReservePrice" name="auctionReservePrice">
              </div>
              <small id="reservePriceHelp" class="form-text text-muted">Optional. Must be at least the starting price if set.</small>
            </div>
          </div>

          <div class="form-group row">
            <label for="auctionEndDate" class="col-sm-2 col-form-label text-right">End date</label>
            <div class="col-sm-10">
              <input type="datetime-local" class="form-control" id="auctionEndDate" name="auctionEndDate" required>
              <small id="endDateHelp" class="form-text text-muted"><span class="text-danger">* Required.</span> Date and time for the auction to end.</small>
            </div>
          </div>

          <button type="submit" class="btn btn-primary form-control">Create Auction</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
# Load bottom footer
include_once("footer.php");
?>
