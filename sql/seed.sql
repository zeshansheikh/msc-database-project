-- Reference data. Run after schema.sql.
-- Test users, items, auctions and bids are added later by the team.

USE auction_system;

INSERT INTO Category (Name) VALUES
  ('Electronics'),
  ('Fashion'),
  ('Home & Garden'),
  ('Books'),
  ('Sports & Outdoors'),
  ('Toys & Games'),
  ('Collectibles & Art'),
  ('Vehicles & Parts');
