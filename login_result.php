<?php
// Checks email/password from the login popup in header.php.

require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/database.php';

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Only allow redirects back to pages inside this site (no external URLs).
$redirect = trim($_POST['redirect'] ?? 'browse.php');
$redirect = str_replace(["\r", "\n"], '', $redirect);
if ($redirect === '' || strpos($redirect, '://') !== false || strpos($redirect, '//') === 0) {
  $redirect = 'browse.php';
}

// Look up this email.
$stmt = $pdo->prepare("SELECT UserID, Email, PasswordHash, RoleName FROM `User` WHERE Email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Same message either way, so people cannot guess which emails exist.
if (!$user || !password_verify($password, $user['PasswordHash'])) {
  $_SESSION['login_error'] = 'Wrong email or password.';
  header('Location: ' . $redirect);
  exit();
}

// Login worked — store who they are and give them a fresh session id.
session_regenerate_id(true);
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = (int)$user['UserID'];
$_SESSION['email']     = $user['Email'];
$_SESSION['role']      = $user['RoleName'];
unset($_SESSION['login_error']);

header('Location: ' . $redirect);
exit();
