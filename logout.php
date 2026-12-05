<?php
// Clear the login session and send the user to browse.

require_once __DIR__ . '/session_bootstrap.php';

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

header('Location: browse.php');
exit();
