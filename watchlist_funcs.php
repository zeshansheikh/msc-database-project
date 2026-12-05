<?php

require_once __DIR__ . '/session_bootstrap.php';
require_once("database.php");

if (!isset($_SESSION['user_id']) || !isset($_POST['functionname']) || !isset($_POST['arguments'])) {
  echo "failed";
  exit();
}

$user_id = (int)$_SESSION['user_id'];
$auction_id = (int)($_POST['arguments'][0] ?? 0);

if ($auction_id <= 0) {
  echo "failed";
  exit();
}

try 
{
  if ($_POST['functionname'] == "add_to_watchlist") {
  // Here INSERT IGNORE is used to match the unique UserID, AuctionID pair
  $stmt = $pdo->prepare("INSERT IGNORE INTO Watchlist (UserID, AuctionID) VALUES (?, ?)");
  $stmt->execute([$user_id, $auction_id]);
  echo "success";
  }
  else if ($_POST['functionname'] == "remove_from_watchlist") {
    $stmt = $pdo->prepare("DELETE FROM Watchlist WHERE UserID = ? AND AuctionID = ?");
    $stmt->execute([$user_id, $auction_id]);
    echo "success";
  }
  else 
  {
    echo "failed";
  }

}

catch (Exception $e)
{
  echo "failed";
}

?>