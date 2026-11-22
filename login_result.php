<?php
// login_result.php
// Handles the login form in header.php.
// Verifies the email and password against the User table and starts the session.

session_start();
require_once("database.php");   // provides $pdo, the database connection

// Step 1: read the submitted form values.
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Step 2: look up the account for this email address.
$stmt = $pdo->prepare("SELECT UserID, Email, PasswordHash, RoleName FROM `User` WHERE Email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);   // the matching row, or false if no account exists

// Step 3: verify the password.
// password_verify() checks the submitted password against the stored hash.
// The same error message is shown for an unknown email and a wrong password,
// so the form cannot be used to find out which emails are registered.
if (!$user || !password_verify($password, $user['PasswordHash'])) {
  include_once("header.php");
  echo '<div class="container my-4"><div class="alert alert-danger">Wrong email or password.</div>';
  echo '<a href="#" data-toggle="modal" data-target="#loginModal">Try again</a></div>';
  include_once("footer.php");
  exit();
}

// Step 4: the password is correct, so store the user's details in the session.
session_regenerate_id(true);   // issue a new session ID to prevent session fixation
$_SESSION['logged_in'] = true;
$_SESSION['user_id']   = (int)$user['UserID'];
$_SESSION['email']     = $user['Email'];
$_SESSION['role']      = $user['RoleName'];   // buyer, seller, both or admin

// Step 5: redirect to the home page.
header("Location: index.php");
exit();
?>
