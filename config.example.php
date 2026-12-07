<?php
// Copy this file to config.php and edit for your machine.
// config.php is gitignored, so secrets are never committed.
//
// XAMPP defaults: user 'root', password '', port 3306
// MAMP defaults:  user 'root', password 'root', port 8889

$db_host = 'localhost';
$db_port = 3306;
$db_name = 'auction_system';
$db_user = 'root';
$db_pass = '';

// --- Outbound email (SMTP) ---
// Set $smtp_enabled = true and fill the fields below to send real mail from XAMPP.
// Gmail: smtp.gmail.com, port 587, username = your Gmail, password = 16-char App Password
//        (Google Account → Security → 2-Step Verification → App passwords)
// Brevo free: smtp-relay.brevo.com, port 587, use Brevo SMTP login + key

$smtp_enabled   = false;
$smtp_host      = 'smtp.gmail.com';
$smtp_port      = 587;
$smtp_username  = 'your.email@gmail.com';
$smtp_password  = 'your-app-password';
$smtp_from_email = 'your.email@gmail.com';
$smtp_from_name  = 'Group 22 Auctions';
