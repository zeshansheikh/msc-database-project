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

  -- (Step 6c: notifications go here)

  UPDATE Auction
  SET Status = 'closed'
  WHERE Status = 'open' AND EndDateTime <= v_now;

  COMMIT;
END$$

DELIMITER ;