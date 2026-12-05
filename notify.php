<?php
function notify_user($pdo, $user_id, $auction_id, $type, $message)
{
    $stmt = $pdo->prepare("
    INSERT INTO Notification (UserID, AuctionID, Type, Message, CreatedAt)
    VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$user_id, $auction_id, $type, $message]);
    $notification_id = (int)$pdo->lastInsertId();

    $stmt = $pdo->prepare("
    INSERT INTO Email_Delivery (NotificationID, DeliveryStatus)
    VALUES (?, 'pending')
    ");
    $stmt->execute([$notification_id]);

    return $notification_id;
}
?>