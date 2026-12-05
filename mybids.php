<?php
// Shows auctions this buyer has bid on.
// Login required.

require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to see your bids.');

include_once("header.php");
require("utilities.php");
?>

<div class="container">
  <h2 class="my-3">My bids</h2>
  <div class="alert alert-info">
    This page is not finished yet. Use Browse to find auctions you have bid on.
  </div>
</div>

<?php include_once("footer.php"); ?>
