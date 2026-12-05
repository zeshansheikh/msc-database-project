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

// Stop the page and ask the visitor to log in.
// $message is a short plain-English reason.
function require_login($message = 'Please log in to continue.') {
  if (is_logged_in()) {
    return;
  }

  include_once __DIR__ . '/header.php';
  echo '<div class="container my-4">';
  echo '<h4>' . htmlspecialchars($message) . '</h4>';
  echo '<button type="button" class="btn btn-primary" data-toggle="modal" data-target="#loginModal">Log in</button>';
  echo ' or <a href="register.php">create an account</a>';
  echo '</div>';
  include_once __DIR__ . '/footer.php';
  exit();
}
