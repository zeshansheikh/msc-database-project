<?php
  // Shared top of every page: session, nav bar, and login popup.
  require_once __DIR__ . '/session_bootstrap.php';

  // Used by the nav links below.
  $is_logged_in = is_logged_in();
  $role = $is_logged_in ? ($_SESSION['role'] ?? '') : '';

  // 'both' and admin can use buyer and seller menus.
  $can_buy  = in_array($role, ['buyer', 'both', 'admin'], true);
  $can_sell = in_array($role, ['seller', 'both', 'admin'], true);

  // Failed login flash — shown on login.php (not a popup).
  $login_error = $_SESSION['login_error'] ?? null;
  unset($_SESSION['login_error']);

  // Send the user back to the page they were on after login / logout.
  $login_redirect = safe_app_redirect(current_app_path(), 'browse.php');

  // Slim header on dedicated login/register pages.
  $is_auth_page = !empty($is_auth_page);
?>


<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&family=Source+Sans+3:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="css/custom.css?v=admin-dash6">

  <title>Group 22 Auctions</title>
</head>


<body>

<header class="site-header<?= $is_auth_page ? ' site-header-auth' : '' ?>">
  <div class="container">
    <div class="site-header-top">
      <div>
        <a class="site-brand" href="browse.php">Group 22 Auctions</a>
        <span class="site-brand-tag">Student auction marketplace</span>
      </div>
      <div class="site-user">
<?php
  if ($is_logged_in) {
    echo '<span class="site-user-email">' . htmlspecialchars($_SESSION['email'] ?? '') . ' · ' . htmlspecialchars($role) . '</span>';
    echo '<a class="btn btn-sm btn-outline-secondary" href="logout.php?redirect=' . rawurlencode($login_redirect) . '">Log out</a>';
  } elseif ($is_auth_page) {
    $auth_page_name = basename($_SERVER['PHP_SELF'] ?? '');
    if ($auth_page_name === 'login.php') {
      echo '<a class="btn btn-sm btn-primary" href="register.php">Create account</a>';
    } elseif ($auth_page_name === 'register.php') {
      echo '<a class="btn btn-sm btn-outline-secondary" href="login.php">Log in</a>';
    } else {
      echo '<a class="btn btn-sm btn-outline-secondary" href="login.php?redirect=' . rawurlencode($login_redirect) . '">Log in</a>';
      echo '<a class="btn btn-sm btn-primary" href="register.php">Create account</a>';
    }
  } else {
    echo '<a class="btn btn-sm btn-outline-secondary" href="login.php?redirect=' . rawurlencode($login_redirect) . '">Log in</a>';
    echo '<a class="btn btn-sm btn-primary" href="register.php">Create account</a>';
  }
?>
      </div>
    </div>

<?php if (!$is_auth_page): ?>
    <nav class="site-nav navbar-nav flex-row" aria-label="Main">
      <a class="nav-link" href="browse.php">Browse</a>
<?php
  if ($is_logged_in) {
    echo '<a class="nav-link" href="notifications.php">Notifications</a>';
    echo '<a class="nav-link" href="mywatchlist.php">Watchlist</a>';
  }
  if ($can_buy) {
    echo '<a class="nav-link" href="mybids.php">My bids</a>';
    echo '<a class="nav-link" href="recommendations.php">Recommended</a>';
  }
  if ($can_sell) {
    echo '<a class="nav-link" href="mylistings.php">My listings</a>';
    echo '<a class="nav-link nav-cta" href="create_auction.php">Create auction</a>';
  }
  if ($role === 'admin') {
    echo '<a class="nav-link" href="admin.php">Admin</a>';
  }
?>
    </nav>
<?php endif; ?>
  </div>
</header>
