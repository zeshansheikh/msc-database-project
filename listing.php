<?php
  // Auction detail page — login required to view.
  require_once __DIR__ . '/session_bootstrap.php';
  require_login('Please log in to view this auction.');

  include_once("header.php");
  require("utilities.php");
  require_once("database.php");

  // Message from place_bid.php / buy_now.php, if any:
  $message = $_SESSION['bid_message'] ?? null;
  unset($_SESSION['bid_message']);
  
  $pdo->exec("CALL close_due_auctions()");
  $auction_id = (int)($_GET['auction_id'] ?? 0);

  $stmt = $pdo->prepare("
    SELECT a.ItemID, a.StartingPrice, a.BuyNowPrice, a.EndDateTime, i.Title, i.Description, i.ItemCondition,
      i.SellerID, i.ImagePath, c.Name AS CategoryName,
      (a.Status = 'open' AND a.EndDateTime > NOW()) AS IsLive,
      o.OutcomeStatus, wb.Amount AS WinningAmount, wb.BuyerID AS WinnerID
    FROM Auction a
    JOIN Item i ON a.ItemID = i.ItemID
    JOIN Category c ON c.CategoryID = i.CategoryID
    LEFT JOIN Auction_Outcome o ON o.AuctionID = a.AuctionID
    LEFT JOIN Bid wb ON wb.BidID = o.WinningBidID
    WHERE a.AuctionID = ?
  ");
  $stmt->execute([$auction_id]);
  $auction = $stmt->fetch();

  if (!$auction) {
    echo '<div class="container"><h2 class="my-3">Auction not found</h2></div>';
    include_once("footer.php");
    exit();
  }

  $title = $auction['Title'];
  $description = $auction['Description'];
  $item_condition = $auction['ItemCondition'];
  $category_name = $auction['CategoryName'];
  $image_path = $auction['ImagePath'];
  $starting_price = $auction['StartingPrice'];
  $end_time = new DateTime($auction['EndDateTime']);
  $is_live = ($auction['IsLive'] == 1);
  $outcome = $auction['OutcomeStatus'];

  $now = new DateTime();
  
  $countdown_initial = '';
  if ($is_live) {
    $time_to_end = date_diff($now, $end_time);
    $countdown_initial = display_time_remaining($time_to_end);
  }
  
  $user_id = $_SESSION['user_id'] ?? null;
  $role = $_SESSION['role'] ?? null;
  $is_seller = ($user_id == $auction['SellerID']);
  $can_bid = $user_id && ($role == 'buyer' || $role == 'both') && !$is_seller;
  $buy_now_price = $auction['BuyNowPrice'];
  $can_buy_now = false;
  if ($is_live && $can_bid && $buy_now_price !== null) {
    $stmt = $pdo->prepare("SELECT MAX(Amount) FROM Bid WHERE AuctionID = ?");
    $stmt->execute([$auction_id]);
    $highest_so_far = $stmt->fetchColumn();
    $can_buy_now = ($highest_so_far === null || $highest_so_far < $buy_now_price);
  }
  $is_winner = ($auction['WinnerID'] != null && $user_id == $auction['WinnerID']);
  $relisted_id = null;
  if (!$is_live) {
    $stmt = $pdo->prepare("
      SELECT AuctionID FROM Auction
      WHERE ItemID = ? AND AuctionID > ?
      ORDER BY AuctionID DESC
      LIMIT 1
    ");
    $stmt->execute([$auction['ItemID'], $auction_id]);
    $relisted_id = $stmt->fetchColumn();
  }
  $has_session = ($user_id != null);
  $watching = false;
  if ($has_session) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM Watchlist WHERE UserID = ? AND AuctionID = ?");
    $stmt->execute([$user_id, $auction_id]);
    $watching = ($stmt->fetchColumn() > 0);
  }
?>


<div class="container listing-page">
  <?php if ($message): ?>
  <?php $alert_type = in_array($message['type'] ?? '', ['success', 'danger', 'warning', 'info'], true) ? $message['type'] : 'info'; ?>
  <div class="alert alert-<?php echo($alert_type); ?> listing-alert">
    <?php echo(htmlspecialchars($message['text'])); ?>
  </div>
  <?php endif ?>

  <div class="listing-heading">
    <h1 class="listing-title"><?php echo(htmlspecialchars($title)); ?></h1>
    <?php if ($is_live): ?>
    <div class="listing-watch">
      <div id="watch_nowatch" <?php if ($watching) echo('style="display: none"');?> >
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addToWatchlist()">+ Add to watchlist</button>
      </div>
      <div id="watch_watching" <?php if (!$watching) echo('style="display: none"');?> >
        <button type="button" class="btn btn-success btn-sm" disabled>Watching</button>
        <button type="button" class="btn btn-danger btn-sm" onclick="removeFromWatchlist()">Remove watch</button>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="listing-layout">
    <div class="listing-main">
      <div class="listing-gallery">
        <?php if (!empty($image_path)): ?>
          <img class="listing-detail-image" src="<?php echo(htmlspecialchars($image_path)); ?>" alt="<?php echo(htmlspecialchars($title)); ?>">
        <?php else: ?>
          <div class="listing-gallery-empty">No photo</div>
        <?php endif ?>
      </div>

      <div class="listing-description">
        <h2 class="listing-section-title">About this item</h2>
        <p class="listing-item-facts">
          <span><?php echo(htmlspecialchars($category_name)); ?></span>
          <span class="listing-item-facts-sep" aria-hidden="true">·</span>
          <span>Condition: <?php echo(htmlspecialchars($item_condition)); ?></span>
        </p>
        <div class="itemDescription">
          <?php echo(nl2br(htmlspecialchars($description))); ?>
        </div>
      </div>
    </div>

    <aside class="listing-buybox">
<?php if ($is_live): ?>
      <div class="listing-countdown">
        <span class="listing-countdown-label">Time left</span>
        <span
          class="listing-countdown-value"
          data-countdown-end="<?php echo(htmlspecialchars($end_time->format('c'))); ?>"
          data-countdown-reload="1"
        ><?php echo(htmlspecialchars($countdown_initial)); ?></span>
        <span class="listing-countdown-ends">Ends <?php echo(date_format($end_time, 'j M H:i')); ?></span>
      </div>
      <p class="listing-buybox-meta">Starting price <strong>£<?php echo(number_format($starting_price, 2)); ?></strong></p>
<?php else: ?>
      <p class="listing-buybox-meta">Ended <?php echo(date_format($end_time, 'j M H:i')); ?></p>

  <?php if ($outcome == 'sold'): ?>
      <p class="listing-buybox-price">Sold for £<?php echo(number_format($auction['WinningAmount'], 2)); ?></p>
    <?php if ($is_winner): ?>
      <div class="alert alert-success mb-2">Congratulations! You won this auction.</div>
    <?php elseif ($is_seller): ?>
      <div class="alert alert-success mb-2">Your item has been sold.</div>
    <?php endif ?>
  <?php elseif ($outcome == 'reserve_not_met'): ?>
      <p class="listing-buybox-price">Not sold</p>
      <p class="text-muted mb-2">The reserve price was not met.</p>
  <?php elseif ($outcome == 'no_bids'): ?>
      <p class="listing-buybox-price">Not sold</p>
      <p class="text-muted mb-2">There were no bids.</p>
  <?php else: ?>
      <p class="text-muted">The result is being processed. Please refresh in a moment.</p>
  <?php endif ?>
<?php endif ?>
<?php if ($relisted_id): ?>
      <div class="alert alert-info mb-2">
        This item has been relisted.
        <a href="listing.php?auction_id=<?php echo($relisted_id); ?>">View the new auction</a>
      </div>
<?php endif ?>
      <div id="bid_history" class="listing-bid-history">
        <?php include("bid_history.php"); ?>
      </div>
<?php if ($is_live): ?>
  <?php if ($can_bid): ?>
      <form method="POST" action="place_bid.php" class="listing-bid-form">
        <input type="hidden" name="auction_id" value="<?php echo($auction_id); ?>">
        <label class="listing-bid-label" for="bid_amount">Your bid</label>
        <div class="input-group">
          <div class="input-group-prepend">
            <span class="input-group-text">£</span>
          </div>
          <input type="number" class="form-control" id="bid_amount" name="bid_amount" step="0.01" min="0.01" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block mt-2">Place bid</button>
      </form>
  <?php if ($can_buy_now): ?>
      <div class="listing-buynow">
        <p class="listing-buynow-price">Buy it now <strong>£<?php echo(number_format($buy_now_price, 2)); ?></strong></p>
        <form method="POST" action="buy_now.php"
              onsubmit="return confirm('Buy this item now for £<?php echo(number_format($buy_now_price, 2)); ?>?');">
          <input type="hidden" name="auction_id" value="<?php echo($auction_id); ?>">
          <button type="submit" class="btn btn-outline-secondary btn-block">Buy it now</button>
        </form>
      </div>
  <?php endif ?>
  <?php elseif ($is_seller): ?>
      <p class="text-muted mb-0">This is your auction, so you cannot bid on it.</p>
  <?php else: ?>
      <p class="text-muted mb-0">Only buyer accounts can place bids.</p>
  <?php endif ?>
<?php endif ?>
    </aside>
  </div>
</div>

<script>
<?php if ($is_live): ?>
setInterval(function () {
  if (!document.hidden) {
    $("#bid_history").load("bid_history.php?auction_id=<?php echo($auction_id); ?>");
  }
}, 5000);
<?php endif ?>

function addToWatchlist(button) {
  $.ajax('watchlist_funcs.php', {
    type: "POST",
    data: {functionname: 'add_to_watchlist', arguments: [<?php echo($auction_id);?>]},
    success: function (obj, textstatus) {
      var objT = obj.trim();
      if (objT == "success") {
        $("#watch_nowatch").hide();
        $("#watch_watching").show();
      } else {
        var mydiv = document.getElementById("watch_nowatch");
        mydiv.appendChild(document.createElement("br"));
        mydiv.appendChild(document.createTextNode("Add to watch failed. Try again later."));
      }
    },
    error: function (obj, textstatus) {}
  });
}

function removeFromWatchlist(button) {
  $.ajax('watchlist_funcs.php', {
    type: "POST",
    data: {functionname: 'remove_from_watchlist', arguments: [<?php echo($auction_id);?>]},
    success: function (obj, textstatus) {
      var objT = obj.trim();
      if (objT == "success") {
        $("#watch_watching").hide();
        $("#watch_nowatch").show();
      } else {
        var mydiv = document.getElementById("watch_watching");
        mydiv.appendChild(document.createElement("br"));
        mydiv.appendChild(document.createTextNode("Watch removal failed. Try again later."));
      }
    },
    error: function (obj, textstatus) {}
  });
}
</script>

<?php include_once("footer.php"); ?>
