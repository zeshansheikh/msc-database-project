# COMP0178 Online Auction System

Faculty starter code (PHP + Bootstrap + jQuery) extended with a MySQL/MariaDB database.

- Database: `sql/schema.sql`, then `sql/seed.sql`, then (for development) `sql/test_data.sql`
- Test accounts (from `test_data.sql`) all use the password `password123`

## Local setup (each teammate, once)

1. **Start Apache and MySQL** in XAMPP (or MAMP).

2. **Clone the repo into the web folder** so Apache can serve it:

   | Stack | Web folder | Site URL |
   |-------|-----------|----------|
   | XAMPP (Mac) | `/Applications/XAMPP/xamppfiles/htdocs/` | `http://localhost/auction/` |
   | XAMPP (Windows) | `C:\xampp\htdocs\` | `http://localhost/auction/` |
   | MAMP (Mac) | `/Applications/MAMP/htdocs/` | `http://localhost:8888/auction/` |

   ```bash
   cd <web folder>
   git clone <repo URL> auction
   ```

3. **Create the database.** Open phpMyAdmin (`http://localhost/phpmyadmin`, or via the MAMP start page),
   go to the **Import** tab, and import in this order:
   1. `sql/schema.sql`
   2. `sql/seed.sql`
   3. `sql/test_data.sql`

4. **Create your local config.** Copy `config.example.php` to `config.php` and set your MySQL
   user/password/port (XAMPP: `root` / empty / 3306; MAMP: `root` / `root` / 8889).
   `config.php` is gitignored — never commit it.

5. **Check the connection.** Open `db_test.php` in the browser. You should see 9 tables and
   8 categories. Then open `browse.php` to see the starter site.

## Working on the code

```bash
git checkout main
git pull
git checkout -b feature/r1-auth      # use your own branch name
# ...code, test locally...
git add <files>
git commit -m "Short description of the change"
git push -u origin feature/r1-auth
```

Then open a Pull Request into `main` on GitHub. Do not push directly to `main`.

Every page that needs the database starts with:

```php
require_once("database.php");
```

and uses `$pdo` with prepared statements.
