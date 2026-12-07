<?php
function auction_item_title($pdo, $auction_id)
{
    $stmt = $pdo->prepare("
      SELECT i.Title
      FROM Auction a
      JOIN Item i ON i.ItemID = a.ItemID
      WHERE a.AuctionID = ?
      LIMIT 1
    ");
    $stmt->execute([(int)$auction_id]);
    $title = $stmt->fetchColumn();
    return is_string($title) && $title !== '' ? $title : ('Auction #' . (int)$auction_id);
}

function notify_user($pdo, $user_id, $auction_id, $type, $message)
{
    $title = auction_item_title($pdo, $auction_id);
    // Include the listing title so in-app + email messages identify the auction.
    if (strpos($message, '"' . $title . '"') === false) {
        $message = '"' . $title . '": ' . $message;
    }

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
