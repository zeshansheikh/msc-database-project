<?php
// Clear the login session, then return to the page the user was on
// (or browse). That page will show the login gate and preserve redirect.

require_once __DIR__ . '/session_bootstrap.php';

$redirect = safe_app_redirect($_GET['redirect'] ?? 'browse.php', 'browse.php');

$_SESSION = [];

// Remove the session cookie from the browser.
if (ini_get('session.use_cookies')) {
  $params = session_get_cookie_params();
  setcookie(
    session_name(),
    '',
    time() - 42000,
    $params['path'],
    $params['domain'] ?? '',
    $params['secure'],
    $params['httponly']
  );
}

session_destroy();

header('Location: ' . $redirect);
exit();
