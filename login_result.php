<?php
// Checks the login details from the modal in header.php.

session_start();
require_once("database.php");

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Get the user with this email.
$stmt = $pdo->prepare("SELECT UserID, Email, PasswordHash, RoleName FROM `User` WHERE Email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Same message for both cases, so you can't tell which emails exist.
if (!$user || !password_verify($password, $user['PasswordHash'])) {
  include_once("header.php");
  echo '<div class="container my-4"><div class="alert alert-danger">Wrong email or password.</div>';
  echo '<a href="#" data-toggle="modal" data-target="#loginModal">Try again</a></div>';
  include_once("footer.php");
  exit();
}

// Login OK, so save the user's details in the session.
session_regenerate_id(true);   // Stops session fixation.
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = (int)$user['UserID'];
$_SESSION['email']     = $user['Email'];
$_SESSION['role']      = $user['RoleName'];

header("Location: index.php");
exit();
?>
