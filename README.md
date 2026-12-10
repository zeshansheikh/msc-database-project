# Online Auction System (COMP0178, Group 22)

A web-based online auction marketplace built as a relational database application. Sellers list items and open timed auctions. Buyers bid in live auctions, buy items instantly with Buy It Now, watch auctions, receive in-app and email notifications, and get recommendations based on bidding history.

**Live deployment:** http://34.13.4.97/auction/browse.php

---

## Technology

- **Backend:** PHP 8 (developed and tested on PHP 8.2) using PDO with prepared statements throughout
- **Database:** MySQL 8.0 (or compatible MariaDB) with InnoDB, transactions and row-level locks, `CHECK` constraints, a stored procedure, and a scheduled event
- **Web server:** Apache (XAMPP, MAMP, or any LAMP stack)
- **Front end:** HTML5, CSS3, Bootstrap 4, jQuery, and vanilla JavaScript

---

## Features

### Core capabilities

**C1: Accounts and authentication** (`register.php`, `process_registration.php`, `login.php`, `login_result.php`, `logout.php`, `session_bootstrap.php`)
- Users register as buyer, seller, or both. Admin accounts cannot be created through the form.
- Passwords must be at least 8 characters. They are hashed with `password_hash()` and checked with `password_verify()`.
- The session ID is regenerated on login and registration. Pages that require login redirect to the login page.

**C2: Creating auctions** (`create_auction.php`, `create_auction_result.php`)
- A seller enters an item's title, description, category, and condition, and uploads a photo (JPEG, PNG, GIF, or WebP, up to 30 MB).
- The seller then sets a starting price, an optional reserve price, an optional Buy It Now price, and an end date.
- Validation runs in PHP and in the database: the reserve price must be at least the starting price, the Buy It Now price must be at least the starting price and the reserve price, and the end date must be after the start date.

**C3: Browsing and search** (`browse.php`)
- Lists live auctions with a countdown, the current price, and the bid count.
- Filters: keyword (matches title or description), category, condition, and minimum and maximum price (based on the current price). A reversed price range shows a warning and is ignored.
- Sorting: ending soonest (default), price low to high, or price high to low. Results are paginated at 10 per page.

**C4: Bidding and auction closure** (`listing.php`, `place_bid.php`, `bid_history.php`, `mybids.php`, `sql/close_auctions.sql`)
- A bid is saved in a transaction that locks the auction row (`SELECT ... FOR UPDATE`). Two simultaneous bids cannot both pass the same highest-bid check.
- A bid must be a positive amount with at most two decimal places. With no bids yet it must meet the starting price. Otherwise it must be higher than the current highest bid. Sellers cannot bid on their own items.
- The bid history refreshes every 5 seconds. Bidders are shown as "You" or "Another bidder".
- **My bids** lists every auction a buyer has bid on, labelled Winning, Outbid, Won, Lost, or Reserve not met. Live auctions appear first, ending soonest.
- `close_due_auctions()` closes expired auctions. It runs every minute through the MySQL event `ev_close_auctions`, and also when a listing is viewed. It records an outcome (sold, reserve not met, or no bids) and notifies the seller and the winner.

### Extra capabilities

**E1: Seller listings and relisting** (`mylistings.php`, `create_auction.php`)
- Sellers see all their auctions with their status and outcome.
- An unsold item whose auction has ended can be relisted. The existing item record is reused and a new auction is created. Relisting is blocked while a live auction exists for the item and after the item has sold.

**E2: Admin dashboard and category management** (`admin.php`)
- Admins can add, rename, and delete categories. A category used by any item cannot be deleted.
- The dashboard shows SQL aggregates: users by role, auctions by status, sales and revenue by category (with a chart), and the auctions with the most bids.

**E3: Buy It Now** (`buy_now.php`, `listing.php`)
- Live auctions with no bids show a fixed-price purchase button. The buyer must confirm before buying.
- The purchase is recorded as the winning bid inside a locked transaction. The auction closes immediately and watchers are notified.
- The button disappears as soon as the first bid is placed, and the server rejects any purchase attempt after bidding has started.

**E4: Anti-sniping (soft close)** (`place_bid.php`)
- A valid bid placed within the last 20 seconds of an auction extends the end time to two minutes after the bid. The extension happens in the same transaction as the bid, so it cannot be applied without a valid bid.

**E5: Watchlist, notifications and email** (`watchlist_funcs.php`, `mywatchlist.php`, `notifications.php`, `notify.php`, `send_emails.php`, `smtp_mail.php`)
- Buyers can watch and unwatch live auctions. **My watchlist** shows live auctions first, ending soonest.
- Outbid, new bid on a watched auction, Buy It Now, and auction result events each create an in-app notification and a `pending` row in `Email_Delivery`.
- `send_emails.php` sends up to 50 pending emails per run, through SMTP or PHP `mail()`. It records each delivery as `sent` or `failed`, along with the attempt count and any error.

**E6: Recommendations** (`recommendations.php`)
- Collaborative filtering: suggests live auctions that other buyers who bid on the same auctions have also bid on.
- Buyers with no bid history see the most-bid live auctions instead.

---

## Project structure

```text
auction/
├── sql/
│   ├── schema.sql              # Creates the auction_system database and all tables
│   ├── seed.sql                # Item categories
│   ├── close_auctions.sql      # close_due_auctions() procedure and ev_close_auctions event
│   └── test_data.sql           # Test users, items, auctions, and bids
├── config.example.php          # Template for config.php (database and SMTP settings)
├── database.php                # PDO connection and timezone setup
├── session_bootstrap.php       # Session handling and access helpers
├── header.php, footer.php, utilities.php
├── browse.php, listing.php, place_bid.php, buy_now.php, bid_history.php
├── create_auction.php, create_auction_result.php, mylistings.php
├── mybids.php, mywatchlist.php, watchlist_funcs.php
├── notifications.php, notify.php
├── recommendations.php, admin.php
├── send_emails.php, smtp_mail.php, email_template.php
├── login.php, login_result.php, logout.php, register.php, process_registration.php
├── css/, js/                   # Stylesheets and the countdown script
└── uploads/                    # Uploaded item photos (must be writable)
```

---

## Setup and running locally

### Prerequisites
- XAMPP (macOS or Windows), MAMP, or another stack with Apache, PHP 8, and MySQL or MariaDB
- PHP extensions `pdo_mysql` and `fileinfo` (both enabled by default in XAMPP)

### 1. Place the project in the web folder
Copy or clone the project so that it is served at `.../auction/`:
- **XAMPP (macOS):** `/Applications/XAMPP/xamppfiles/htdocs/auction`
- **XAMPP (Windows):** `C:\xampp\htdocs\auction`
- **MAMP (macOS):** `/Applications/MAMP/htdocs/auction`

Make the uploads folder writable:
```bash
chmod 777 uploads
```

### 2. Start the servers
Start **Apache** and **MySQL** from the XAMPP or MAMP control panel.

### 3. Create the database
Run the SQL files in this order, using phpMyAdmin (`http://localhost/phpmyadmin`, Import tab) or the MySQL command line:

1. `sql/schema.sql`: creates the `auction_system` database and its tables. **This drops any existing `auction_system` tables first.**
2. `sql/seed.sql`: item categories
3. `sql/close_auctions.sql`: the auto-close procedure and event (required, because listing pages call it)
4. `sql/test_data.sql`: sample users, items, auctions, and bids (recommended for testing)

Command-line example for XAMPP on macOS (XAMPP does not put `mysql` on the PATH):
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/auction
MYSQL=/Applications/XAMPP/xamppfiles/bin/mysql
$MYSQL -u root < sql/schema.sql
$MYSQL -u root < sql/seed.sql
$MYSQL -u root < sql/close_auctions.sql
$MYSQL -u root < sql/test_data.sql
```
On Windows or Linux, use `mysql -u root -p < sql/schema.sql` and so on.

### 4. Turn on the event scheduler
The auto-close event only runs if the MySQL event scheduler is on. `close_auctions.sql` turns it on for the running server. To keep it on after a restart, add `event_scheduler = ON` under `[mysqld]` in `my.cnf` or `my.ini`. Check it with:
```sql
SHOW VARIABLES LIKE 'event_scheduler';   -- should return ON
```

### 5. Create `config.php`
```bash
cp config.example.php config.php
```
Edit `config.php` to match your local MySQL:
- XAMPP: user `root`, password empty, port `3306`
- MAMP: user `root`, password `root`, port `8889`

Email is off by default (`$smtp_enabled = false`), so the queue uses PHP `mail()`, which usually does not deliver on a local machine.

To send real email, log in to SMTP with **your own Google account**, not a shared one:
1. Turn on 2-Step Verification for your Google account.
2. Create an App Password at Google Account > Security > App passwords.
3. In `config.php`, set `$smtp_enabled = true`, set `$smtp_username` and `$smtp_from_email` to your own Gmail address, and set `$smtp_password` to the App Password.

Emails are sent from the Google account you configure. `config.php` is git-ignored and must never be committed.

### 6. Open the app
- XAMPP: http://localhost/auction/browse.php
- MAMP: http://localhost:8888/auction/browse.php

Log in with a test account (below), or register a new one.

### 7. Send queued emails (optional)
```bash
/Applications/XAMPP/xamppfiles/bin/php send_emails.php   # XAMPP on macOS
php send_emails.php                                       # if PHP is on your PATH
```
On a live server, run this every minute with cron.

---

## Test accounts

Created by `sql/test_data.sql`. All accounts use the password **`password123`**.

| Role | Email |
| :--- | :--- |
| Admin | `admin@test.com` |
| Seller | `seller1@test.com` |
| Seller | `seller2@test.com` |
| Buyer | `buyer1@test.com` |
| Buyer | `buyer2@test.com` |
| Buyer and seller | `both1@test.com` |

---

## Troubleshooting

- **"Photo could not be saved: the uploads folder is not writable"**: run `chmod 777 uploads` in the project folder.
- **Auctions do not close on their own**: check that `event_scheduler` is `ON` (step 4).
- **Emails stay `pending` or show `failed`**: run `send_emails.php`. For failures, check the SMTP settings in `config.php` or the `LastError` column in `Email_Delivery`.
- **"Database connection failed"**: check that the port, user, and password in `config.php` match your local MySQL.

---

## Known limitations

- Bid updates are polled every 5 seconds. They are not pushed in real time.
- Bids, Buy It Now, and page visits that close due auctions trigger `send_emails.php` automatically; on a live server, scheduling `send_emails.php` via cron ensures emails for expired auctions are also sent when no one is visiting the site.
- Payment and delivery are out of scope. A completed sale records the winner and the final price.

---

## Acknowledgements

Built on the COMP0178 faculty starter code (PHP, Bootstrap, and jQuery).
