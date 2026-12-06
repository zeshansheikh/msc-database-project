<?php
// Start the login session once, with safer cookie settings.
// Include this before using $_SESSION anywhere.

if (session_status() === PHP_SESSION_NONE) {
  // Cookie lasts until the browser closes.
  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $secure,  // HTTPS only when the site is on HTTPS
    'httponly' => true,      // Stop JavaScript from reading the session cookie
    'samesite' => 'Lax',     // Basic CSRF protection for cross-site posts
  ]);

  session_start();
}

// True when someone is logged in.
function is_logged_in() {
  return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
}

// Current script + query, e.g. listing.php?auction_id=2
function current_app_path() {
  $here = basename($_SERVER['PHP_SELF'] ?? 'browse.php');
  if (!empty($_SERVER['QUERY_STRING'])) {
    $here .= '?' . $_SERVER['QUERY_STRING'];
  }
  return $here;
}

// Only allow redirects to relative in-app PHP pages (blocks external / javascript: URLs).
function safe_app_redirect($redirect, $fallback = 'browse.php') {
  $redirect = str_replace(["\r", "\n"], '', trim((string)$redirect));
  $path = parse_url($redirect, PHP_URL_PATH);
  $query = parse_url($redirect, PHP_URL_QUERY);
  $base = is_string($path) ? basename($path) : '';
  $safe = is_string($path)
    && $path !== ''
    && strpos($redirect, '://') === false
    && strpos($redirect, '//') !== 0
    && strpos($base, '..') === false
    && preg_match('/^[A-Za-z0-9_]+\.php$/', $base)
    && !in_array($base, ['login.php', 'login_result.php', 'logout.php', 'process_registration.php'], true);
  if (!$safe) {
    return $fallback;
  }
  return $base . (is_string($query) && $query !== '' ? '?' . $query : '');
}

// Stop the page and ask the visitor to log in.
// $message is a short plain-English reason.
function require_login($message = 'Please log in to continue.') {
  if (is_logged_in()) {
    return;
  }

  $login_url = 'login.php?redirect=' . rawurlencode(current_app_path());

  // Pull a few live lots so the gate feels like the auction floor, not an empty wall.
  $previews = [];
  try {
    require_once __DIR__ . '/database.php';
    $previewStmt = $pdo->query("
      SELECT
        i.Title,
        i.ImagePath,
        COALESCE(
          (SELECT MAX(b.Amount) FROM Bid b WHERE b.AuctionID = a.AuctionID),
          a.StartingPrice
        ) AS DisplayPrice
      FROM Auction a
      JOIN Item i ON i.ItemID = a.ItemID
      WHERE a.Status = 'open'
        AND a.StartDateTime <= NOW()
        AND a.EndDateTime > NOW()
      ORDER BY
        (i.ImagePath IS NOT NULL AND i.ImagePath <> '') DESC,
        a.EndDateTime ASC
      LIMIT 3
    ");
    $previews = $previewStmt->fetchAll() ?: [];
  } catch (Throwable $e) {
    $previews = [];
  }

  $is_auth_page = true;
  include_once __DIR__ . '/header.php';
  ?>
<div class="auth-page">
  <div class="auth-layout auth-layout-gate">
    <aside class="auth-aside auth-aside-gate" aria-hidden="true">
      <div class="auth-aside-inner">
        <p class="auth-aside-kicker">Group 22 Auctions</p>
        <h2 class="auth-aside-title">The floor is open — sign in to step in</h2>
        <p class="auth-aside-copy">
          Live lots, watchlists, and bids are waiting behind the door.
          Create a free account in a minute.
        </p>
      </div>
      <?php if ($previews): ?>
      <div class="auth-gate-mosaic">
        <?php foreach ($previews as $i => $lot):
          $title = htmlspecialchars((string)($lot['Title'] ?? 'Lot'), ENT_QUOTES, 'UTF-8');
          $price = number_format((float)($lot['DisplayPrice'] ?? 0), 2);
          $img = trim((string)($lot['ImagePath'] ?? ''));
          $has_img = $img !== '' && is_file(__DIR__ . '/' . $img);
        ?>
        <figure class="auth-gate-tile auth-gate-tile-<?= (int)$i ?>">
          <?php if ($has_img): ?>
            <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy">
          <?php else: ?>
            <div class="auth-gate-tile-blank" aria-hidden="true"></div>
          <?php endif; ?>
          <figcaption>
            <span class="auth-gate-tile-title"><?= $title ?></span>
            <span class="auth-gate-tile-price">£<?= htmlspecialchars($price, ENT_QUOTES, 'UTF-8') ?></span>
          </figcaption>
        </figure>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <ul class="auth-aside-points">
        <li>Browse every live lot</li>
        <li>Bid, watch, and get recommendations</li>
        <li>List items if you sell</li>
      </ul>
      <?php endif; ?>
    </aside>

    <div class="auth-main">
      <div class="auth-panel auth-panel-elevated auth-panel-gate">
        <p class="auth-eyebrow">Account required</p>
        <h1 class="auth-title"><?= htmlspecialchars($message) ?></h1>
        <p class="auth-lead">Sign in to continue, or create a free account.</p>
        <div class="auth-gate-actions">
          <a class="btn btn-primary btn-lg btn-block" href="<?= htmlspecialchars($login_url) ?>">Log in</a>
          <a class="btn btn-outline-secondary btn-lg btn-block" href="register.php">Create account</a>
        </div>
      </div>
    </div>
  </div>
</div>
  <?php
  include_once __DIR__ . '/footer.php';
  exit();
}
