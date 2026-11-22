<?php
// logout.php
// Ends the user's session and redirects to the home page.

session_start();

unset($_SESSION['logged_in']);
unset($_SESSION['user_id']);
unset($_SESSION['email']);
unset($_SESSION['role']);
setcookie(session_name(), "", time() - 360);
session_destroy();

// Redirect to the home page
header("Location: index.php");
exit();
?>
