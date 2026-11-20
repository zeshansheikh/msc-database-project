-- Test data for development. Run after schema.sql and seed.sql.
-- Every test account has the password: password123

USE auction_system;

INSERT INTO `User` (UserID, Email, PasswordHash, RoleName) VALUES
  (1, 'admin@test.com',   '$2y$10$l.7F8zdAzC3LJsBppb9PMuzzmn9KJ0ZhB6fHR64ctfpxwdokggODW', 'admin'),
  (2, 'seller1@test.com', '$2y$10$l.7F8zdAzC3LJsBppb9PMuzzmn9KJ0ZhB6fHR64ctfpxwdokggODW', 'seller'),
  (3, 'seller2@test.com', '$2y$10$l.7F8zdAzC3LJsBppb9PMuzzmn9KJ0ZhB6fHR64ctfpxwdokggODW', 'seller'),
  (4, 'buyer1@test.com',  '$2y$10$l.7F8zdAzC3LJsBppb9PMuzzmn9KJ0ZhB6fHR64ctfpxwdokggODW', 'buyer'),
  (5, 'buyer2@test.com',  '$2y$10$l.7F8zdAzC3LJsBppb9PMuzzmn9KJ0ZhB6fHR64ctfpxwdokggODW', 'buyer'),
  (6, 'both1@test.com',   '$2y$10$l.7F8zdAzC3LJsBppb9PMuzzmn9KJ0ZhB6fHR64ctfpxwdokggODW', 'both');

INSERT INTO Item (ItemID, SellerID, CategoryID, Title, Description, ItemCondition) VALUES
  (1, 2, 1, 'Black mountain bike',    'Aluminium frame, 21 gears, recently serviced.',   'Used - Good'),
  (2, 2, 1, 'Wireless headphones',    'Noise cancelling, 30h battery, with case.',        'Used - Like New'),
  (3, 3, 4, 'Harry Potter box set',   'All seven books, paperback.',                      'Used - Fair'),
  (4, 3, 2, 'Leather jacket',         'Brown, size M, never worn.',                       'Unused - New'),
  (5, 6, 6, 'Lego Star Wars set',     'Complete with instructions and box.',              'Used - Like New'),
  (6, 6, 1, 'Old film camera',        'Shutter sticks, sold for parts or repair.',        'For Parts');

-- Auctions 1-5 are open and end in the future.
-- Auction 6 has already passed its end time but is still 'open',
-- so it can be used to test closing auctions (R4).
INSERT INTO Auction (AuctionID, ItemID, StartingPrice, ReservePrice, StartDateTime, EndDateTime, Status) VALUES
  (1, 1, 100.00, 150.00, NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 3 DAY,  'open'),
  (2, 2,  40.00,   NULL, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 5 HOUR, 'open'),
  (3, 3,  15.00,  20.00, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 7 DAY,  'open'),
  (4, 4,  60.00,   NULL, NOW() - INTERVAL 3 HOUR, NOW() + INTERVAL 2 DAY, 'open'),
  (5, 5,  25.00,  80.00, NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 1 DAY,  'open'),
  (6, 6,  10.00,   NULL, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 1 HOUR, 'open');

INSERT INTO Bid (AuctionID, BuyerID, Amount, BidTime) VALUES
  (1, 4, 110.00, NOW() - INTERVAL 40 HOUR),
  (1, 5, 125.00, NOW() - INTERVAL 30 HOUR),
  (1, 4, 160.00, NOW() - INTERVAL 10 HOUR),
  (2, 5,  45.00, NOW() - INTERVAL 20 HOUR),
  (2, 6,  50.00, NOW() - INTERVAL 5 HOUR),
  (3, 4,  16.00, NOW() - INTERVAL 12 HOUR),
  (5, 4,  30.00, NOW() - INTERVAL 30 HOUR),
  (5, 5,  35.00, NOW() - INTERVAL 2 HOUR),
  (6, 5,  12.00, NOW() - INTERVAL 2 DAY),
  (6, 4,  15.00, NOW() - INTERVAL 1 DAY);
