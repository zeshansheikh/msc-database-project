USE auction_system;

DROP PROCEDURE IF EXISTS close_due_auctions;

DELIMITER $$

CREATE PROCEDURE close_due_auctions()
BEGIN
  DECLARE v_now DATETIME DEFAULT NOW();
  DECLARE v_due INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT COUNT(*) INTO v_due
  FROM Auction
  WHERE Status = 'open' AND EndDateTime <= v_now
  FOR UPDATE;

  INSERT INTO Auction_Outcome (AuctionID, WinningBidID, OutcomeStatus, ClosedAt)
  SELECT due.AuctionID,
         CASE WHEN due.Outcome = 'sold' THEN due.BidID END,
         due.Outcome,
         v_now
  FROM (
    SELECT a.AuctionID, b.BidID,
           CASE
             WHEN b.BidID IS NULL THEN 'no_bids'
             WHEN a.ReservePrice IS NOT NULL AND b.Amount < a.ReservePrice THEN 'reserve_not_met'
             ELSE 'sold'
           END AS Outcome
    FROM Auction a
    LEFT JOIN Bid b ON b.BidID = (
      SELECT b2.BidID
      FROM Bid b2
      WHERE b2.AuctionID = a.AuctionID
      ORDER BY b2.Amount DESC, b2.BidTime ASC
      LIMIT 1
    )
    WHERE a.Status = 'open' AND a.EndDateTime <= v_now
  ) AS due;

  -- Notify the seller of each auction being closed.
    INSERT INTO Notification (UserID, AuctionID, Type, Message, CreatedAt)
    SELECT i.SellerID, a.AuctionID, CONCAT('auction_', o.OutcomeStatus),
        CASE o.OutcomeStatus
            WHEN 'sold' THEN CONCAT('Your item "', i.Title, '" sold for £', b.Amount, '.')
            WHEN 'reserve_not_met' THEN CONCAT('Your auction for "', i.Title, '" ended without a sale: the reserve price was not met.')
            ELSE CONCAT('Your auction for "', i.Title, '" ended with no bids.')
        END,
        v_now
    FROM Auction a
    JOIN Auction_Outcome o ON o.AuctionID = a.AuctionID
    JOIN Item i ON i.ItemID = a.ItemID
    LEFT JOIN Bid b ON b.BidID = o.WinningBidID
    WHERE a.Status = 'open' AND a.EndDateTime <= v_now;

    INSERT INTO Notification (UserID, AuctionID, Type, Message, CreatedAt)
    SELECT b.BuyerID, a.AuctionID, 'auction_won',
        CONCAT('Congratulations! You won "', i.Title, '" for £', b.Amount, '.'),
        v_now
    FROM Auction a
    JOIN Auction_Outcome o ON o.AuctionID = a.AuctionID
    JOIN Bid b ON b.BidID = o.WinningBidID
    JOIN Item i ON i.ItemID = a.ItemID
    WHERE a.Status = 'open' AND a.EndDateTime <= v_now;

   
    INSERT INTO Email_Delivery (NotificationID, DeliveryStatus)
    SELECT n.NotificationID, 'pending'
    FROM Notification n
    JOIN Auction a ON a.AuctionID = n.AuctionID
    WHERE a.Status = 'open' AND a.EndDateTime <= v_now
    AND n.Type IN ('auction_sold', 'auction_reserve_not_met', 'auction_no_bids', 'auction_won');

  UPDATE Auction
  SET Status = 'closed'
  WHERE Status = 'open' AND EndDateTime <= v_now;

  COMMIT;
END$$

DELIMITER ;

DROP EVENT IF EXISTS ev_close_auctions;

CREATE EVENT ev_close_auctions
    ON SCHEDULE EVERY 1 MINUTE
    DO CALL close_due_auctions();

SET GLOBAL event_scheduler = ON;