<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/smtp_mail.php';

$stmt = $pdo->query("
  SELECT e.DeliveryID, e.AttemptCount, n.Message, n.Type, u.Email, i.Title AS ItemTitle
  FROM Email_Delivery e
  JOIN Notification n ON n.NotificationID = e.NotificationID
  JOIN `User` u ON u.UserID = n.UserID
  JOIN Auction a ON a.AuctionID = n.AuctionID
  JOIN Item i ON i.ItemID = a.ItemID
  WHERE e.DeliveryStatus = 'pending'
  ORDER BY e.DeliveryID ASC
  LIMIT 50
");
$rows = $stmt->fetchAll();

$sent = 0;
$failed = 0;
$smtpOn = !empty($smtp_enabled);

foreach ($rows as $row) {
  $to = $row['Email'];
  $title = trim((string)($row['ItemTitle'] ?? ''));
  $subject = $title !== ''
    ? ('Auction update: ' . $row['Type'] . ': ' . $title)
    : ('Auction update: ' . $row['Type']);
  $body = $row['Message'];
  $ok = false;
  $error = null;

  try {
    if ($smtpOn) {
      smtp_send_mail(
        (string)$smtp_host,
        (int)$smtp_port,
        (string)$smtp_username,
        (string)$smtp_password,
        (string)$smtp_from_email,
        (string)$smtp_from_name,
        $to,
        $subject,
        $body
      );
      $ok = true;
    } else {
      $headers = 'From: ' . ($smtp_from_email ?? 'noreply@localhost')
        . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
      $ok = @mail($to, $subject, $body, $headers);
      if (!$ok) {
        $error = 'mail() returned false (set $smtp_enabled=true in config.php for SMTP)';
      }
    }
  } catch (Throwable $e) {
    $ok = false;
    $error = $e->getMessage();
  }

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
      SET DeliveryStatus = 'failed', AttemptCount = AttemptCount + 1, LastError = ?
      WHERE DeliveryID = ?
    ");
    $upd->execute([mb_substr((string)$error, 0, 500), $row['DeliveryID']]);
    $failed++;
  }
}

if (PHP_SAPI === 'cli' || isset($_GET['debug'])) {
  echo "Email queue processed. Sent: {$sent}. Failed: {$failed}. SMTP: " . ($smtpOn ? 'on' : 'off');
}
