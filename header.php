<?php
  // Only start the session if it hasn't been started already.
  if (session_status() === PHP_SESSION_NONE) {
    session_start();
  }

  // Login status and role, used for the nav bar.
  $is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
  $role = $is_logged_in ? $_SESSION['role'] : '';

  // 'both' and admin accounts get the buyer and seller menus.
  $can_buy  = in_array($role, ['buyer', 'both', 'admin']);
  $can_sell = in_array($role, ['seller', 'both', 'admin']);
?>


<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  
  <!-- Bootstrap and FontAwesome CSS -->
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

  <!-- Custom CSS file -->
  <link rel="stylesheet" href="css/custom.css">

  <title>Group 22 Auctions</title>
</head>


<body>

<!-- Navbars -->
<nav class="navbar navbar-expand-lg navbar-light bg-light mx-2">
  <a class="navbar-brand" href="browse.php">Group 22 Auctions</a>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item">
    
<?php
  // Show Logout if logged in, otherwise the Login button.
  if ($is_logged_in) {
    echo '<span class="navbar-text mr-3">' . htmlspecialchars($_SESSION['email']) . ' (' . htmlspecialchars($role) . ')</span>';
    echo '<a class="nav-link d-inline" href="logout.php">Logout</a>';
  }
  else {
    echo '<button type="button" class="btn nav-link" data-toggle="modal" data-target="#loginModal">Login</button>';
  }
?>

    </li>
  </ul>
</nav>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <ul class="navbar-nav align-middle">
		<li class="nav-item mx-1">
      <a class="nav-link" href="browse.php">Browse</a>
    </li>
<?php
  if ($is_logged_in) {
    echo('
	<li class="nav-item mx-1">
      <a class="nav-link" href="notifications.php">Notifications</a>
    </li>
	<li class="nav-item mx-1">
      <a class="nav-link" href="mywatchlist.php">Watchlist</a>
    </li>');
  }
  if ($can_buy) {
  echo('
	<li class="nav-item mx-1">
      <a class="nav-link" href="mybids.php">My Bids</a>
    </li>
	<li class="nav-item mx-1">
      <a class="nav-link" href="recommendations.php">Recommended</a>
    </li>');
  }
  if ($can_sell) {
  echo('
	<li class="nav-item mx-1">
      <a class="nav-link" href="mylistings.php">My Listings</a>
    </li>
	<li class="nav-item ml-3">
      <a class="nav-link btn border-light" href="create_auction.php">+ Create auction</a>
    </li>');
  }
  if ($role === 'admin') {
  echo('
	<li class="nav-item ml-3">
      <a class="nav-link" href="admin.php">Admin</a>
    </li>');
  }
?>
  </ul>
</nav>

<!-- Login modal -->
<div class="modal fade" id="loginModal">
  <div class="modal-dialog">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title">Login</h4>
      </div>

      <!-- Modal body -->
      <div class="modal-body">
        <form method="POST" action="login_result.php">
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
          </div>
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
          </div>
          <button type="submit" class="btn btn-primary form-control">Sign in</button>
        </form>
        <div class="text-center">or <a href="register.php">create an account</a></div>
      </div>

    </div>
  </div>
</div> <!-- End modal -->