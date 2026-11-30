<?php
// Shared database connection. Include with: require_once("database.php");
// Then use $pdo with prepared statements.

require_once(__DIR__ . "/config.php");

// To make sure PHP and MySQL agree on timezone.
date_default_timezone_set('Europe/London');

try {
  $pdo = new PDO(
    "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4",
    $db_user,
    $db_pass,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]
  );
  $pdo->exec("SET time_zone = '" . date('P') . "'");
}
catch (PDOException $e) {
  die("Database connection failed: " . $e->getMessage());
}

?>
