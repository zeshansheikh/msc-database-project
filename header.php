<?php
  // Shared top of every page: session, nav bar, and login popup.
  require_once __DIR__ . '/session_bootstrap.php';

  // Used by the nav links below.
  $is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
  $role = $is_logged_in ? ($_SESSION['role'] ?? '') : '';

  // 'both' and admin can use buyer and seller menus.
  $can_buy  = in_array($role, ['buyer', 'both', 'admin'], true);
  $can_sell = in_array($role, ['seller', 'both', 'admin'], true);

  // After a failed login we open the modal again on this page.
  $login_error = $_SESSION['login_error'] ?? null;
  unset($_SESSION['login_error']);

  // Send the user back to the page they were on after login.
  $login_redirect = basename($_SERVER['PHP_SELF'] ?? 'browse.php');
  if (!empty($_SERVER['QUERY_STRING'])) {
    $login_redirect .= '?' . $_SERVER['QUERY_STRING'];
  }
?>


<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link rel="stylesheet" href="css/custom.css">

  <title>Group 22 Auctions</title>
</head>


<body>

<!-- Top bar: brand + login/logout -->
<nav class="navbar navbar-expand-lg navbar-light bg-light mx-2">
  <a class="navbar-brand" href="browse.php">Group 22 Auctions</a>
  <ul class="navbar-nav ml-auto">
    <li class="nav-item">
<?php
  if ($is_logged_in) {
    echo '<span class="navbar-text mr-3">' . htmlspecialchars($_SESSION['email'] ?? '') . ' (' . htmlspecialchars($role) . ')</span>';
    echo '<a class="nav-link d-inline" href="logout.php">Logout</a>';
  } else {
    echo '<button type="button" class="btn nav-link" data-toggle="modal" data-target="#loginModal">Login</button>';
  }
?>
    </li>
  </ul>
</nav>

<!-- Main menu -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <ul class="navbar-nav align-middle">
    <li class="nav-item mx-1">
      <a class="nav-link" href="browse.php">Browse</a>
    </li>
<?php
  if ($is_logged_in) {
    echo '
    <li class="nav-item mx-1">
      <a class="nav-link" href="notifications.php">Notifications</a>
    </li>
    <li class="nav-item mx-1">
      <a class="nav-link" href="mywatchlist.php">Watchlist</a>
    </li>';
  }
  if ($can_buy) {
    echo '
    <li class="nav-item mx-1">
      <a class="nav-link" href="mybids.php">My Bids</a>
    </li>
    <li class="nav-item mx-1">
      <a class="nav-link" href="recommendations.php">Recommended</a>
    </li>';
  }
  if ($can_sell) {
    echo '
    <li class="nav-item mx-1">
      <a class="nav-link" href="mylistings.php">My Listings</a>
    </li>
    <li class="nav-item ml-3">
      <a class="nav-link btn border-light" href="create_auction.php">+ Create auction</a>
    </li>';
  }
  if ($role === 'admin') {
    echo '
    <li class="nav-item ml-3">
      <a class="nav-link" href="admin.php">Admin</a>
    </li>';
  }
?>
  </ul>
</nav>

<!-- Login popup (stays on the same page when the password is wrong) -->
<div class="modal fade" id="loginModal" tabindex="-1" role="dialog" aria-labelledby="loginModalTitle" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title" id="loginModalTitle">Login</h4>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="loginError" class="alert alert-danger<?php echo $login_error ? '' : ' d-none'; ?>" role="alert">
          <?php echo $login_error ? htmlspecialchars($login_error) : ''; ?>
        </div>
        <form method="POST" action="login_result.php">
          <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($login_redirect); ?>">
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
</div>
<?php if ($login_error): ?>
<!-- Open the login popup again after a failed attempt (jQuery loads in footer). -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery) {
      jQuery('#loginModal').modal('show');
    }
  });
</script>
<?php endif; ?>
