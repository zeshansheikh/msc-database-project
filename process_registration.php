<?php
// Handles the form from register.php.

require_once __DIR__ . '/session_bootstrap.php';
require_once("database.php");

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['passwordConfirmation'] ?? '';
$role     = $_POST['accountType'] ?? '';

// Check the form values.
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

// Check the email isn't already taken.
if (empty($errors)) {
  $stmt = $pdo->prepare("SELECT UserID FROM `User` WHERE Email = ?");
  $stmt->execute([$email]);
  if ($stmt->fetch()) {
    $errors[] = 'An account with that email already exists. Try logging in instead.';
  }
}

if (!empty($errors)) {
  include_once("header.php");
  echo '<div class="container my-4"><div class="alert alert-danger"><ul class="mb-0">';
  foreach ($errors as $error) {
    echo '<li>' . htmlspecialchars($error) . '</li>';
  }
  echo '</ul></div><a href="register.php">Go back and try again</a></div>';
  include_once("footer.php");
  exit();
}

// Hash the password before storing it.
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO `User` (Email, PasswordHash, RoleName) VALUES (?, ?, ?)");
$stmt->execute([$email, $hash, $role]);

// Log them in straight away.
session_regenerate_id(true);
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = (int)$pdo->lastInsertId();
$_SESSION['email']     = $email;
$_SESSION['role']      = $role;

include_once("header.php");
echo '<div class="container my-4"><div class="alert alert-success">Your account has been created and you are now logged in.</div>';
echo '<a href="browse.php">Start browsing auctions</a></div>';
include_once("footer.php");
?>
