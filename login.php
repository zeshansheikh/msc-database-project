<?php
// Full login page (Patina-style auth layout).
require_once __DIR__ . '/session_bootstrap.php';

// Where to go after a successful login (relative in-app PHP pages only).
$redirect = safe_app_redirect(
  $_GET['redirect'] ?? ($_SESSION['login_redirect'] ?? 'browse.php'),
  'browse.php'
);
unset($_SESSION['login_redirect']);

// Already signed in — skip the form and go straight back.
if (is_logged_in()) {
  header('Location: ' . $redirect);
  exit();
}

$is_auth_page = true;
include_once("header.php");

$login_error_page = $login_error; // set in header.php from the session
?>

<div class="auth-page">
  <div class="auth-layout">
    <aside class="auth-aside" aria-hidden="true">
      <div class="auth-aside-inner">
        <p class="auth-aside-kicker">Group 22 Auctions</p>
        <h2 class="auth-aside-title">A quieter way to find what matters</h2>
        <p class="auth-aside-copy">
          Browse live lots, place bids with confidence, and list items for sale —
          built for our COMP0178 coursework auction system.
        </p>
        <ul class="auth-aside-points">
          <li>Secure sign-in with hashed passwords</li>
          <li>Buyers, sellers, or both</li>
          <li>Watchlists, bids, and recommendations</li>
        </ul>
      </div>
    </aside>

    <div class="auth-main">
      <div class="auth-panel auth-panel-elevated">
        <p class="auth-eyebrow">Welcome back</p>
        <h1 class="auth-title">Log in</h1>
        <p class="auth-lead">Sign in to browse auctions, bid, and manage your listings.</p>

        <?php if ($login_error_page): ?>
          <div class="alert alert-danger" role="alert"><?= htmlspecialchars($login_error_page) ?></div>
        <?php endif; ?>

        <form method="POST" action="login_result.php" class="auth-form">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
          <div class="form-group">
            <label for="loginEmail">Email</label>
            <input type="email" class="form-control form-control-lg" id="loginEmail" name="email" placeholder="you@example.com" required autocomplete="username">
          </div>
          <div class="form-group">
            <label for="loginPassword">Password</label>
            <input type="password" class="form-control form-control-lg" id="loginPassword" name="password" placeholder="Your password" required autocomplete="current-password">
          </div>
          <button type="submit" class="btn btn-primary btn-lg btn-block">Sign in</button>
        </form>

        <div class="auth-switch">
          No account yet? <a href="register.php">Create one</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include_once("footer.php"); ?>
