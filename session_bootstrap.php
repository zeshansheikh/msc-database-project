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
