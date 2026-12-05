-- COMP0178 Online Auction System
-- Relational schema (MySQL / MariaDB)
-- Role stored on User.RoleName (no Role / User_Role tables)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS auction_system
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE auction_system;

DROP TABLE IF EXISTS Email_Delivery;
DROP TABLE IF EXISTS Notification;
DROP TABLE IF EXISTS Auction_Outcome;
DROP TABLE IF EXISTS Watchlist;
DROP TABLE IF EXISTS Bid;
DROP TABLE IF EXISTS Auction;
DROP TABLE IF EXISTS Item;
DROP TABLE IF EXISTS Category;
DROP TABLE IF EXISTS User_Role;
DROP TABLE IF EXISTS Role;
DROP TABLE IF EXISTS `User`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `User` (
  UserID       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Email        VARCHAR(255) NOT NULL,
  PasswordHash VARCHAR(255) NOT NULL,
  RoleName     VARCHAR(20)  NOT NULL,
  PRIMARY KEY (UserID),
  UNIQUE KEY UK_User_Email (Email),
  CONSTRAINT CHK_User_RoleName
    CHECK (RoleName IN ('admin', 'buyer', 'seller', 'both'))
) ENGINE=InnoDB;

CREATE TABLE Category (
  CategoryID INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Name       VARCHAR(100) NOT NULL,
  PRIMARY KEY (CategoryID),
  UNIQUE KEY UK_Category_Name (Name)
) ENGINE=InnoDB;

CREATE TABLE Item (
  ItemID         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  SellerID       INT UNSIGNED NOT NULL,
  CategoryID     INT UNSIGNED NOT NULL,
  Title          VARCHAR(150) NOT NULL,
  Description    TEXT         NOT NULL,
  ItemCondition  VARCHAR(30)  NOT NULL,
  ImagePath      VARCHAR(255) NULL,
  PRIMARY KEY (ItemID),
  KEY IX_Item_SellerID (SellerID),
  KEY IX_Item_CategoryID (CategoryID),
  CONSTRAINT FK_Item_Seller
    FOREIGN KEY (SellerID) REFERENCES `User` (UserID)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT FK_Item_Category
    FOREIGN KEY (CategoryID) REFERENCES Category (CategoryID)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT CHK_Item_ItemCondition
    CHECK (ItemCondition IN (
      'Unused - New',
      'Used - Like New',
      'Used - Good',
      'Used - Fair',
      'For Parts'
    ))
) ENGINE=InnoDB;

CREATE TABLE Auction (
  AuctionID      INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  ItemID         INT UNSIGNED   NOT NULL,
  StartingPrice  DECIMAL(10,2)  NOT NULL,
  ReservePrice   DECIMAL(10,2)  NULL,
  BuyNowPrice    DECIMAL(10,2)  NULL,
  StartDateTime  DATETIME       NOT NULL,
  EndDateTime    DATETIME       NOT NULL,
  Status         VARCHAR(20)    NOT NULL,
  PRIMARY KEY (AuctionID),
  KEY IX_Auction_ItemID (ItemID),
  KEY IX_Auction_Status_End (Status, EndDateTime),
  CONSTRAINT FK_Auction_Item
    FOREIGN KEY (ItemID) REFERENCES Item (ItemID)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT CHK_Auction_StartingPrice
    CHECK (StartingPrice >= 0),
  CONSTRAINT CHK_Auction_ReservePrice
    CHECK (ReservePrice IS NULL OR ReservePrice >= StartingPrice),
  CONSTRAINT CHK_Auction_BuyNowPrice
    CHECK (
      BuyNowPrice IS NULL
      OR (
        BuyNowPrice >= StartingPrice
        AND (ReservePrice IS NULL OR BuyNowPrice >= ReservePrice)
      )
    ),
  CONSTRAINT CHK_Auction_Dates
    CHECK (EndDateTime > StartDateTime),
  CONSTRAINT CHK_Auction_Status
    CHECK (Status IN ('open', 'closed'))
) ENGINE=InnoDB;

CREATE TABLE Bid (
  BidID     INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  AuctionID INT UNSIGNED  NOT NULL,
  BuyerID   INT UNSIGNED  NOT NULL,
  Amount    DECIMAL(10,2) NOT NULL,
  BidTime   DATETIME      NOT NULL,
  PRIMARY KEY (BidID),
  KEY IX_Bid_AuctionID_Amount (AuctionID, Amount),
  KEY IX_Bid_BuyerID (BuyerID),
  CONSTRAINT FK_Bid_Auction
    FOREIGN KEY (AuctionID) REFERENCES Auction (AuctionID)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT FK_Bid_Buyer
    FOREIGN KEY (BuyerID) REFERENCES `User` (UserID)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT CHK_Bid_Amount
    CHECK (Amount > 0)
) ENGINE=InnoDB;

CREATE TABLE Watchlist (
  UserID    INT UNSIGNED NOT NULL,
  AuctionID INT UNSIGNED NOT NULL,
  CreatedAt DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (UserID, AuctionID),
  CONSTRAINT FK_Watchlist_User
    FOREIGN KEY (UserID) REFERENCES `User` (UserID)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT FK_Watchlist_Auction
    FOREIGN KEY (AuctionID) REFERENCES Auction (AuctionID)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Auction_Outcome (
  AuctionID     INT UNSIGNED NOT NULL,
  WinningBidID  INT UNSIGNED NULL,
  OutcomeStatus VARCHAR(30)  NOT NULL,
  ClosedAt      DATETIME     NOT NULL,
  PRIMARY KEY (AuctionID),
  UNIQUE KEY UK_AuctionOutcome_WinningBidID (WinningBidID),
  CONSTRAINT FK_Outcome_Auction
    FOREIGN KEY (AuctionID) REFERENCES Auction (AuctionID)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT FK_Outcome_WinningBid
    FOREIGN KEY (WinningBidID) REFERENCES Bid (BidID)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT CHK_Outcome_Status
    CHECK (OutcomeStatus IN ('sold', 'reserve_not_met', 'no_bids'))
) ENGINE=InnoDB;

CREATE TABLE Notification (
  NotificationID INT UNSIGNED NOT NULL AUTO_INCREMENT,
  UserID         INT UNSIGNED NOT NULL,
  AuctionID      INT UNSIGNED NOT NULL,
  Type           VARCHAR(40)  NOT NULL,
  Message        TEXT         NOT NULL,
  CreatedAt      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ReadAt         DATETIME     NULL,
  PRIMARY KEY (NotificationID),
  KEY IX_Notification_UserID (UserID),
  KEY IX_Notification_AuctionID (AuctionID),
  CONSTRAINT FK_Notification_User
    FOREIGN KEY (UserID) REFERENCES `User` (UserID)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT FK_Notification_Auction
    FOREIGN KEY (AuctionID) REFERENCES Auction (AuctionID)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Email_Delivery (
  DeliveryID      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  NotificationID  INT UNSIGNED NOT NULL,
  DeliveryStatus  VARCHAR(20)  NOT NULL,
  AttemptCount    INT UNSIGNED NOT NULL DEFAULT 0,
  SentAt          DATETIME     NULL,
  LastError       TEXT         NULL,
  PRIMARY KEY (DeliveryID),
  UNIQUE KEY UK_EmailDelivery_NotificationID (NotificationID),
  CONSTRAINT FK_EmailDelivery_Notification
    FOREIGN KEY (NotificationID) REFERENCES Notification (NotificationID)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT CHK_EmailDelivery_Status
    CHECK (DeliveryStatus IN ('pending', 'sent', 'failed'))
) ENGINE=InnoDB;
