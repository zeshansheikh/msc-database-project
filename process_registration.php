<?php
require_once __DIR__ . '/session_bootstrap.php';
require_once("database.php");

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['passwordConfirmation'] ?? '';
$role     = $_POST['accountType'] ?? '';

$errors = [];

if ($email === '' || $password === '' || $confirm === '') {
  $errors[] = 'Please fill in every box.';
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $errors[] = 'That email address does not look right.';
}
if ($password !== '' && strlen($password) < 8) {
  $errors[] = 'Your password must be at least 8 characters.';
}
if ($password !== $confirm) {
  $errors[] = 'The two passwords do not match.';
}
// Admin accounts can't be created from the form.
if (!in_array($role, ['buyer', 'seller', 'both'])) {
  $errors[] = 'Please choose buyer, seller, or buyer and seller.';
}

if (empty($errors)) {
  $stmt = $pdo->prepare("SELECT UserID FROM `User` WHERE Email = ?");
  $stmt->execute([$email]);
  if ($stmt->fetch()) {
    $errors[] = 'An account with that email already exists. Try logging in instead.';
  }
}

function render_registration_errors($errors) {
  $is_auth_page = true;
  include_once("header.php");
  echo '<div class="auth-page"><div class="auth-layout auth-layout-single">';
  echo '<div class="auth-main"><div class="auth-panel auth-panel-elevated">';
  echo '<p class="auth-eyebrow">Registration</p>';
  echo '<h1 class="auth-title">Could not register</h1>';
  echo '<div class="alert alert-danger"><ul class="mb-0">';
  foreach ($errors as $error) {
    echo '<li>' . htmlspecialchars($error) . '</li>';
  }
  echo '</ul></div>';
  echo '<a class="btn btn-outline-secondary" href="register.php">Back to registration</a>';
  echo '</div></div></div></div>';
  include_once("footer.php");
  exit();
}

if (!empty($errors)) {
  render_registration_errors($errors);
}

// Hash the password before storing it.
$hash = password_hash($password, PASSWORD_DEFAULT);

try {
  $stmt = $pdo->prepare("INSERT INTO `User` (Email, PasswordHash, RoleName) VALUES (?, ?, ?)");
  $stmt->execute([$email, $hash, $role]);
} catch (PDOException $e) {
  if ((int)($e->errorInfo[1] ?? 0) === 1062) {
    render_registration_errors(['An account with that email already exists. Try logging in instead.']);
  }
  throw $e;
}

// Log them in straight away.
session_regenerate_id(true);
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = (int)$pdo->lastInsertId();
$_SESSION['email']     = $email;
$_SESSION['role']      = $role;

$is_auth_page = true;
include_once("header.php");
echo '<div class="auth-page"><div class="auth-layout auth-layout-single">';
echo '<div class="auth-main"><div class="auth-panel auth-panel-elevated text-center">';
echo '<p class="auth-eyebrow">Success</p>';
echo '<h1 class="auth-title">Account created</h1>';
echo '<div class="alert alert-success mb-3">Your account has been created and you are now logged in.</div>';
echo '<a class="btn btn-primary btn-lg" href="browse.php">Browse auctions</a>';
echo '</div></div></div></div>';
include_once("footer.php");
?>
