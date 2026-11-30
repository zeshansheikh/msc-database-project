<?php

session_start();

unset($_SESSION['logged_in']);
unset($_SESSION['user_id']);
unset($_SESSION['email']);
unset($_SESSION['role']);
setcookie(session_name(), "", time() - 360);
session_destroy();

// Redirect to index.
header("Location: index.php");
exit();
?>
