# IsdaDiretso – Installation and Configuration Guide

## 1. Requirements

| Software | Version | Notes |
|---|---|---|
| XAMPP **or** WampServer | PHP **8.2+** with MySQL 8 or MariaDB 10.4+ | XAMPP 8.2.x and newer ship PHP 8.2 and MariaDB |
| PHP extensions | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `curl`, `openssl` | All enabled by default in XAMPP. If image upload fails, enable `extension=gd` in `php.ini`. |
| Browser | Current Chrome, Firefox or Edge | |
| Optional | Postman, Git, Python 3 + Playwright (screenshots), Graphviz (ERD regeneration) | |

## 2. Install with XAMPP (Windows)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Copy the project folder to `C:\xampp\htdocs\isdadiretso` (the folder name can differ; the URLs below then change too).
3. Create the database: open `http://localhost/phpmyadmin` → **Import** → `database/schema.sql` → **Import**. Repeat with `database/seed.sql`.
   - Or from a terminal: `C:\xampp\mysql\bin\mysql -u root < database\schema.sql` then `... < database\seed.sql`.
4. Visit `http://localhost/isdadiretso`.
5. Recommended for demonstrations: load demo orders (order history + live orders in every status):
   ```
   cd C:\xampp\htdocs\isdadiretso
   C:\xampp\php\php.exe tests\reset_database.php
   ```
   This **deletes all data** and re-imports schema + seed + demo orders. Use `--no-orders` for a clean catalog.

> Availability dates in `seed.sql` are relative to the day you import it. If the catalog shows "no open dates" weeks later, re-import or run `tests\reset_database.php`.

## 3. Install with WampServer

Same steps; copy the folder to `C:\wamp64\www\isdadiretso`, use `http://localhost/phpmyadmin` (user `root`, empty password by default) and `C:\wamp64\bin\php\php8.x.x\php.exe` for the command-line scripts. Make sure WAMP uses PHP 8.2+ (left-click the tray icon → PHP → Version).

## 4. Configuration (`.env`)

The defaults work for a standard XAMPP/WAMP install. To customise, copy `.env.example` to `.env`:

| Key | Default | Meaning |
|---|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | `127.0.0.1`, `3306`, `isdadiretso`, `root`, *(empty)* | Database connection |
| `APP_DEBUG` | `false` | `true` shows error details (local debugging only) |
| `APP_TIMEZONE` | `Asia/Manila` | |
| `APP_URL` | `http://localhost/isdadiretso` | Needed only for PayMongo return URLs |
| `SESSION_SECURE` | `false` | Set `true` only when served over HTTPS |
| `PAYMONGO_SECRET_KEY` | *(empty)* | Test key `sk_test_...` → enables PayMongo when Settings → Payment gateway = PayMongo |
| `SENDGRID_API_KEY`, `MAIL_FROM` | *(empty)* | Real e-mail |
| `TWILIO_SID`, `TWILIO_TOKEN`, `TWILIO_FROM` | *(empty)* | Real SMS |
| `OPENWEATHER_API_KEY` | *(empty)* | Weather advisory card |
| `GOOGLE_MAPS_KEY` | *(empty)* | Google geocoding (Settings → Maps provider = Google) |
| `NOMINATIM_EMAIL` | *(empty)* | Contact e-mail for OpenStreetMap geocoding |

**Never commit `.env`** (it is in `.gitignore`). Operational settings (delivery fees, time slots, which adapter to use, support contacts) are edited in **Admin → Settings**, not in `.env`.

## 5. URLs

| What | URL |
|---|---|
| Website | `http://localhost/isdadiretso/` |
| API base | `http://localhost/isdadiretso/api/index.php/v1/` (works everywhere) |
| API base (pretty) | `http://localhost/isdadiretso/api/v1/` (needs `mod_rewrite`, enabled in XAMPP) |
| phpMyAdmin | `http://localhost/phpmyadmin` |

## 6. Postman

1. Import `docs/postman/IsdaDiretso.postman_collection.json`.
2. Check the collection variable `base_url`.
3. Run **Authentication & profile → POST v1/auth/token**. The token is saved to `{{token}}` automatically. Change `{{email}}` (e.g. `admin@isdadiretso.test`) to test another role.
4. Call any request. Requests that use `{{id}}` need a real id from a previous response.

## 7. Command-line tools

| Command (from the project folder) | Purpose |
|---|---|
| `php tests/reset_database.php [--no-orders]` | Recreate database (+ demo orders) |
| `php tests/run_tests.php http://localhost/isdadiretso` | Run the 163 automated tests (run after `reset_database.php --no-orders`); writes `docs/TEST_RESULTS.md` |
| `php tests/send_reminders.php` | Send delivery/pickup reminders now (they also run automatically every 15 minutes while the site is used) |
| `php tests/generate_api_docs.php` | Regenerate the endpoint catalog and Postman collection |
| `python tests/screenshots.py http://localhost/isdadiretso` | Capture screenshots of every page (needs `pip install playwright` and `python -m playwright install chromium`) |
| `python database/erd/generate_erd.py` | Regenerate the ERD from the live database (needs Graphviz + `pip install pymysql`) |

On Windows replace `php` with `C:\xampp\php\php.exe`.

## 8. Troubleshooting

| Problem | Fix |
|---|---|
| "Database isdadiretso not found" | Import `database/schema.sql` then `database/seed.sql`. |
| "Cannot connect to MySQL" | Start MySQL in XAMPP. Port conflict? Change `DB_PORT` in `.env`. |
| Blank page / 500 error | Check `storage/logs/php-error.log`; temporarily set `APP_DEBUG=true` in `.env`. |
| "Security token missing or expired" | The page was open too long; refresh and try again. |
| Image upload fails | Enable `extension=gd` and `extension=fileinfo` in `C:\xampp\php\php.ini`, restart Apache. Max 3 MB. Folder `uploads/products` must be writable. |
| Bearer token rejected in Postman under Apache | The included `.htaccess` passes the `Authorization` header; make sure `AllowOverride All` is set for `htdocs` (default in XAMPP). |
| Catalog empty | Availability dates expired; run `tests\reset_database.php` or add dates in Seller → Products → Availability. |
| Map shows "needs an internet connection" | Leaflet tiles load from the internet. Addresses are still located by the offline adapter. |
| Login says "Too many failed attempts" | Wait 15 minutes, or clear the `login_attempts` table in phpMyAdmin. |

## 9. Moving to a real server (beyond the capstone)

Serve over HTTPS and set `SESSION_SECURE=true`; create a dedicated MySQL user with only SELECT/INSERT/UPDATE/DELETE on `isdadiretso`; keep `APP_DEBUG=false`; make only `uploads/` and `storage/` writable; set real API keys in `.env`.
