<?php
require_once("database.php");

$stmt = $pdo->query("
  SELECT e.DeliveryID, e.AttemptCount, n.Message, n.Type, u.Email
  FROM Email_Delivery e
  JOIN Notification n ON n.NotificationID = e.NotificationID
  JOIN `User` u ON u.UserID = n.UserID
  WHERE e.DeliveryStatus = 'pending'
  ORDER BY e.DeliveryID ASC
  LIMIT 50
");
$rows = $stmt->fetchAll();

$sent = 0;
$failed = 0;

foreach ($rows as $row) {
  $to = $row['Email'];
  $subject = "Auction update: " . $row['Type'];
  $body = $row['Message'];
  $headers = "From: noreply@localhost\r\nContent-Type: text/plain; charset=UTF-8\r\n";
  $ok = @mail($to, $subject, $body, $headers);

  if ($ok) {
    $upd = $pdo->prepare("
      UPDATE Email_Delivery
      SET DeliveryStatus = 'sent', SentAt = NOW(), AttemptCount = AttemptCount + 1, LastError = NULL
      WHERE DeliveryID = ?
    ");
    $upd->execute([$row['DeliveryID']]);
    $sent++;
  } else {
    $upd = $pdo->prepare("
      UPDATE Email_Delivery
      SET DeliveryStatus = 'failed', AttemptCount = AttemptCount + 1,
          LastError = 'mail() returned false (common on local XAMPP)'
      WHERE DeliveryID = ?
    ");
    $upd->execute([$row['DeliveryID']]);
    $failed++;
  }
}

echo "Email queue processed. Sent: $sent. Failed: $failed.";

?>