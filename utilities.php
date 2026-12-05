<?php

// display_time_remaining:
// Helper function to help figure out what time to display
function display_time_remaining($interval) {

    if ($interval->days == 0 && $interval->h == 0) {
      // Less than one hour remaining: print mins + seconds:
      $time_remaining = $interval->format('%im %Ss');
    }
    else if ($interval->days == 0) {
      // Less than one day remaining: print hrs + mins:
      $time_remaining = $interval->format('%hh %im');
    }
    else {
      // At least one day remaining: print days + hrs:
      $time_remaining = $interval->format('%ad %hh');
    }

  return $time_remaining;

}

// print_listing_li:
// Older list-row layout (kept for any leftover callers).
function print_listing_li($auction_id, $title, $desc, $price, $num_bids, $end_time)
{
  // Truncate long descriptions
  if (strlen($desc) > 250) {
    $desc_shortened = substr($desc, 0, 250) . '...';
  }
  else {
    $desc_shortened = $desc;
  }
  
  // Fix language of bid vs. bids
  if ($num_bids == 1) {
    $bid = ' bid';
  }
  else {
    $bid = ' bids';
  }
  
  // Calculate time to auction end
  $now = new DateTime();
  if ($now > $end_time) {
    $time_remaining = 'This auction has ended';
  }
  else {
    // Get interval:
    $time_to_end = date_diff($now, $end_time);
    $time_remaining = display_time_remaining($time_to_end) . ' remaining';
  }
  
  // Print HTML
  echo('
    <li class="list-group-item d-flex justify-content-between">
    <div class="p-2 mr-5"><h5><a href="listing.php?auction_id=' . $auction_id . '">' . $title . '</a></h5>' . $desc_shortened . '</div>
    <div class="text-center text-nowrap"><span style="font-size: 1.5em">£' . number_format($price, 2) . '</span><br/>' . $num_bids . $bid . '<br/>' . $time_remaining . '</div>
  </li>'
  );
}

// print_listing_tile:
// Product-grid tile for browse and recommendations (image + title + price).
function print_listing_tile($auction_id, $title, $price, $num_bids, $end_time, $image_path = null)
{
  if ($num_bids == 1) {
    $bid = ' bid';
  } else {
    $bid = ' bids';
  }

  $now = new DateTime();
  if ($now > $end_time) {
    $time_remaining = 'Ended';
  } else {
    $time_to_end = date_diff($now, $end_time);
    $time_remaining = display_time_remaining($time_to_end) . ' left';
  }

  $auction_id = (int)$auction_id;
  $safe_title = $title; // caller should already escape HTML when needed
  $href = 'listing.php?auction_id=' . $auction_id;

  echo '<div class="col-6 col-md-4 col-lg-3 mb-4">';
  echo '<div class="listing-tile">';
  echo '<a class="listing-tile-link" href="' . $href . '">';
  echo '<div class="listing-tile-image">';
  if (!empty($image_path)) {
    echo '<img src="' . htmlspecialchars($image_path) . '" alt="">';
  } else {
    echo '<span class="listing-tile-placeholder">No photo</span>';
  }
  echo '</div>';
  echo '<div class="listing-tile-body">';
  echo '<h3 class="listing-tile-title">' . $safe_title . '</h3>';
  echo '<div class="listing-tile-price">£' . number_format((float)$price, 2) . '</div>';
  echo '<div class="listing-tile-meta">' . (int)$num_bids . $bid . ' · ' . $time_remaining . '</div>';
  echo '</div>';
  echo '</a>';
  echo '</div>';
  echo '</div>';
}

?>
