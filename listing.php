<?php include_once("header.php")?>
<?php require("utilities.php")?>
<?php require_once("database.php")?>

<?php
  // Only logged-in users can view auctions.
  if (!isset($_SESSION['user_id'])) {
    echo '<div class="container my-4">
            <h4>Please log in to view this auction.</h4>
            <button class="btn btn-primary" data-toggle="modal" data-target="#loginModal">Log in</button>
            or <a href="register.php">create an account</a>
          </div>';
    include_once("footer.php");
    exit();
  }
?>

<?php
  // Message from place_bid.php, if any:
  $message = $_SESSION['bid_message'] ?? null;
  unset($_SESSION['bid_message']);
  
  $pdo->exec("CALL close_due_auctions()");
  $auction_id = (int)($_GET['auction_id'] ?? 0);

  $stmt = $pdo->prepare("
    SELECT a.ItemID, a.StartingPrice, a.BuyNowPrice, a.EndDateTime, i.Title, i.Description, i.SellerID, i.ImagePath,
      (a.Status = 'open' AND a.EndDateTime > NOW()) AS IsLive,
      o.OutcomeStatus, wb.Amount AS WinningAmount, wb.BuyerID AS WinnerID
    FROM Auction a
    JOIN Item i ON a.ItemID = i.ItemID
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
  $image_path = $auction['ImagePath'];
  $starting_price = $auction['StartingPrice'];
  $end_time = new DateTime($auction['EndDateTime']);
  $is_live = ($auction['IsLive'] == 1);
  $outcome = $auction['OutcomeStatus'];

  $now = new DateTime();
  
  if ($is_live) {
    $time_to_end = date_diff($now, $end_time);
    $time_remaining = ' (in ' . display_time_remaining($time_to_end) . ')';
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


<div class="container">
  <?php if ($message): ?>
  <div class="alert alert-<?php echo($message['type']); ?> mt-3">
    <?php echo(htmlspecialchars($message['text'])); ?>
  </div>
<?php endif ?>
<div class="row"> <!-- Row #1 with auction title + watch button -->
  <div class="col-sm-8"> <!-- Left col -->
    <h2 class="my-3"><?php echo(htmlspecialchars($title)); ?></h2>
  </div>
  <div class="col-sm-4 align-self-center"> <!-- Right col -->
<?php
  /* The following watchlist functionality uses JavaScript, but could
     just as easily use PHP as in other places in the code */
  if ($is_live):
?>
    <div id="watch_nowatch" <?php if ($has_session && $watching) echo('style="display: none"');?> >
      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addToWatchlist()">+ Add to watchlist</button>
    </div>
    <div id="watch_watching" <?php if (!$has_session || !$watching) echo('style="display: none"');?> >
      <button type="button" class="btn btn-success btn-sm" disabled>Watching</button>
      <button type="button" class="btn btn-danger btn-sm" onclick="removeFromWatchlist()">Remove watch</button>
    </div>
<?php endif /* Print nothing otherwise */ ?>
  </div>
</div>

<div class="row"> <!-- Row #2 with auction description + bidding info -->
  <div class="col-sm-8"> <!-- Left col with item info -->

    <?php if (!empty($image_path)): ?>
      <img class="listing-detail-image" src="<?php echo(htmlspecialchars($image_path)); ?>" alt="<?php echo(htmlspecialchars($title)); ?>">
    <?php endif ?>

    <div class="itemDescription">
    <?php echo(nl2br(htmlspecialchars($description))); ?>
    </div>

  </div>

   <div class="col-sm-4"> <!-- Right col with bidding info -->

<?php if ($is_live): ?>
    <p>Auction ends <?php echo(date_format($end_time, 'j M H:i') . $time_remaining); ?></p>
    <p>Starting price: £<?php echo(number_format($starting_price, 2)); ?></p>
<?php else: ?>
    <p>This auction ended <?php echo(date_format($end_time, 'j M H:i')); ?></p>

  <?php if ($outcome == 'sold'): ?>
    <p class="lead">Sold for £<?php echo(number_format($auction['WinningAmount'], 2)); ?></p>
    <?php if ($is_winner): ?>
      <div class="alert alert-success">Congratulations! You won this auction.</div>
    <?php elseif ($is_seller): ?>
      <div class="alert alert-success">Your item has been sold.</div>
    <?php endif ?>
  <?php elseif ($outcome == 'reserve_not_met'): ?>
    <p class="lead">Not sold: the reserve price was not met.</p>
  <?php elseif ($outcome == 'no_bids'): ?>
    <p class="lead">Not sold: there were no bids.</p>
  <?php else: ?>
    <p>The result is being processed. Please refresh in a moment.</p>
  <?php endif ?>
<?php endif ?>
<?php if ($relisted_id): ?>
  <div class="alert alert-info">
    This item has been relisted.
    <a href="listing.php?auction_id=<?php echo($relisted_id); ?>">View the new auction</a>
  </div>
<?php endif ?>
    <div id="bid_history">
      <?php include("bid_history.php"); ?>
    </div>
<?php if ($is_live): ?>
  <?php if ($can_bid): ?>
    <form method="POST" action="place_bid.php">
      <input type="hidden" name="auction_id" value="<?php echo($auction_id); ?>">
      <div class="input-group">
        <div class="input-group-prepend">
          <span class="input-group-text">£</span>
        </div>
        <input type="number" class="form-control" name="bid_amount" step="0.01" min="0.01" required>
      </div>
      <button type="submit" class="btn btn-primary form-control">Place bid</button>
    </form>
  <?php if ($can_buy_now): ?>
    <p class="mt-3 mb-1">Buy it now: £<?php echo(number_format($buy_now_price, 2)); ?></p>
    <form method="POST" action="buy_now.php"
          onsubmit="return confirm('Buy this item now for £<?php echo(number_format($buy_now_price, 2)); ?>?');">
      <input type="hidden" name="auction_id" value="<?php echo($auction_id); ?>">
      <button type="submit" class="btn btn-success form-control">Buy it now</button>
    </form>
  <?php endif ?>
  <?php elseif ($is_seller): ?>
    <p class="text-muted">This is your auction, so you cannot bid on it.</p>
  <?php else: ?>
    <p class="text-muted">Only buyer accounts can place bids.</p>
  <?php endif ?>
<?php endif ?>

  </div> <!-- End of right col with bidding info -->

</div> <!-- End of row #2 -->



<?php include_once("footer.php")?>


<script> 
<?php if ($is_live): ?>
// Every 5 seconds, reload the bid box so new bids appear without refreshing the page.
setInterval(function () {
  if (!document.hidden) {
    $("#bid_history").load("bid_history.php?auction_id=<?php echo($auction_id); ?>");
  }
}, 5000);
<?php endif ?>
// JavaScript functions: addToWatchlist and removeFromWatchlist.

function addToWatchlist(button) {
  console.log("These print statements are helpful for debugging btw");

  // This performs an asynchronous call to a PHP function using POST method.
  // Sends item ID as an argument to that function.
  $.ajax('watchlist_funcs.php', {
    type: "POST",
    data: {functionname: 'add_to_watchlist', arguments: [<?php echo($auction_id);?>]},

    success: 
      function (obj, textstatus) {
        // Callback function for when call is successful and returns obj
        console.log("Success");
        var objT = obj.trim();
 
        if (objT == "success") {
          $("#watch_nowatch").hide();
          $("#watch_watching").show();
        }
        else {
          var mydiv = document.getElementById("watch_nowatch");
          mydiv.appendChild(document.createElement("br"));
          mydiv.appendChild(document.createTextNode("Add to watch failed. Try again later."));
        }
      },

    error:
      function (obj, textstatus) {
        console.log("Error");
      }
  }); // End of AJAX call

} // End of addToWatchlist func

function removeFromWatchlist(button) {
  // This performs an asynchronous call to a PHP function using POST method.
  // Sends item ID as an argument to that function.
  $.ajax('watchlist_funcs.php', {
    type: "POST",
    data: {functionname: 'remove_from_watchlist', arguments: [<?php echo($auction_id);?>]},

    success: 
      function (obj, textstatus) {
        // Callback function for when call is successful and returns obj
        console.log("Success");
        var objT = obj.trim();
 
        if (objT == "success") {
          $("#watch_watching").hide();
          $("#watch_nowatch").show();
        }
        else {
          var mydiv = document.getElementById("watch_watching");
          mydiv.appendChild(document.createElement("br"));
          mydiv.appendChild(document.createTextNode("Watch removal failed. Try again later."));
        }
      },

    error:
      function (obj, textstatus) {
        console.log("Error");
      }
  }); // End of AJAX call

} // End of addToWatchlist func
</script>