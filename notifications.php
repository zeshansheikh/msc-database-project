<?php
require_once __DIR__ . '/session_bootstrap.php';
require_login('Please log in to see your notifications.');

include_once("header.php");
require_once("database.php");

try {
  $pdo->exec("CALL close_due_auctions()");
} catch (PDOException $e) {
  if ((int)($e->errorInfo[1] ?? 0) !== 1213) {
    throw $e;
  }
}
ob_start();
include("send_emails.php");
ob_end_clean();

$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
  SELECT AuctionID, Message, CreatedAt, ReadAt
  FROM Notification
  WHERE UserID = ?
  ORDER BY CreatedAt DESC, NotificationID DESC
");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

$stmt = $pdo->prepare("UPDATE Notification SET ReadAt = NOW() WHERE UserID = ? AND ReadAt IS NULL");
$stmt->execute([$user_id]);
?>

<div class="container">
  <h2 class="my-3">Notifications</h2>

<?php if (count($notifications) == 0): ?>
  <p>You have no notifications yet.</p>
<?php else: ?>
  <ul class="list-group">
  <?php foreach ($notifications as $n): ?>
    <li class="list-group-item">
      <?php if ($n['ReadAt'] == null): ?>
        <span class="badge badge-primary">New</span>
      <?php endif ?>
      <?php echo(htmlspecialchars($n['Message'])); ?>
      <br>
      <small class="text-muted">
        <?php echo(date('j M H:i', strtotime($n['CreatedAt']))); ?>
        · <a href="listing.php?auction_id=<?php echo($n['AuctionID']); ?>">View auction</a>
      </small>
    </li>
  <?php endforeach ?>
  </ul>
<?php endif ?>
</div>

<?php include_once("footer.php"); ?>
