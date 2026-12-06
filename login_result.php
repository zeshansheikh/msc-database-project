<?php
// Checks email/password from login.php or the login modal.

require_once __DIR__ . '/session_bootstrap.php';
require_once __DIR__ . '/database.php';

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$redirect = safe_app_redirect($_POST['redirect'] ?? 'browse.php', 'browse.php');

// Look up this email.
$stmt = $pdo->prepare("SELECT UserID, Email, PasswordHash, RoleName FROM `User` WHERE Email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Same message either way, so people cannot guess which emails exist.
if (!$user || !password_verify($password, $user['PasswordHash'])) {
  $_SESSION['login_error'] = 'Wrong email or password.';
  $_SESSION['login_redirect'] = $redirect;
  header('Location: login.php?redirect=' . rawurlencode($redirect));
  exit();
}

// Login worked — store who they are and give them a fresh session id.
session_regenerate_id(true);
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = (int)$user['UserID'];
$_SESSION['email']     = $user['Email'];
$_SESSION['role']      = $user['RoleName'];
unset($_SESSION['login_error'], $_SESSION['login_redirect']);

header('Location: ' . $redirect);
exit();
