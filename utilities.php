<?php

function display_time_remaining($interval) {

    if ($interval->days == 0 && $interval->h == 0) {
      $time_remaining = $interval->format('%im %Ss');
    }
    else if ($interval->days == 0) {
      $time_remaining = $interval->format('%hh %im');
    }
    else {
      $time_remaining = $interval->format('%ad %hh');
    }

  return $time_remaining;

}

function print_listing_tile($auction_id, $title, $price, $num_bids, $end_time, $image_path = null, $condition = null)
{
  if ($num_bids == 1) {
    $bid = ' bid';
  } else {
    $bid = ' bids';
  }

  $now = new DateTime();
  $ended = ($now > $end_time);
  if ($ended) {
    $time_remaining = 'Ended';
  } else {
    $time_to_end = date_diff($now, $end_time);
    $time_remaining = display_time_remaining($time_to_end) . ' left';
  }

  $auction_id = (int)$auction_id;
  $safe_title = htmlspecialchars((string)$title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
  if ($condition !== null && $condition !== '') {
    echo '<div class="listing-tile-condition">'
      . htmlspecialchars((string)$condition, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
      . '</div>';
  }
  echo '<div class="listing-tile-price">£' . number_format((float)$price, 2) . '</div>';
  echo '<div class="listing-tile-meta">' . (int)$num_bids . $bid . ' · ';
  if ($ended) {
    echo 'Ended';
  } else {
    echo '<span class="countdown-inline" data-countdown-end="'
      . htmlspecialchars($end_time->format('c'), ENT_QUOTES, 'UTF-8')
      . '" data-countdown-suffix=" left">'
      . htmlspecialchars($time_remaining, ENT_QUOTES, 'UTF-8')
      . '</span>';
  }
  echo '</div>';
  echo '</div>';
  echo '</a>';
  echo '</div>';
  echo '</div>';
}

?>
