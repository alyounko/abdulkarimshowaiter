# InfinityFree Production Cutover, phpMyAdmin Sync & Rollback Runbook

- **Target Application:** Dr. Abdulkarim Al-Showaiter Public Archive (Laravel 13 — `Src\Archive` + `Src\Inquiries`, Phase 1, no admin panel)
- **Target Hosting:** InfinityFree Free Shared Hosting (`htdocs/` document root, PHP 8.4, MariaDB 10.6 InnoDB, Explicit FTPS, no SSH, no cron)
- **Governing ADRs:** [ADR-0002](../adr/0002-infinityfree-portability-and-database-strategy.md), [ADR-0008](../adr/0008-ftps-deploy-with-phpmyadmin-sql-import.md)

---

## Pre-Cutover Checklist & Manual Decisions

Confirm these owner decisions before starting the cutover window:

1. **Live YouTube interview titles:** Spot-check the 8 YouTube video IDs in `content/interviews.yaml` against their live YouTube titles and descriptions (fixing any legacy shifted titles if needed before exporting SQL).
2. **Author Profile Facebook link decision:** Confirm whether the broken legacy Facebook link remains intentionally omitted on `/about` (current default) or should be replaced with a verified active URL in `content/profile.yaml`.
3. **External SMTP credentials & recipient:** Confirm working external SMTP credentials (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`) — PHP `mail()` and `sendmail` (`proc_open`) are blocked on InfinityFree — and confirm the owner destination address for `INQUIRY_NOTIFY_EMAIL`.
4. **PHP Version Selector:** In InfinityFree Client Area → Account → PHP Version, verify the account is pinned to **PHP 8.4** (allow ~10 minutes for propagation if changed).

---

## Phase 1: Full Backup of the Live Raw-PHP Site

**Never upload or delete any production file before completing and verifying a full local backup.**

1. Connect to InfinityFree with **FileZilla** using the exact settings in Phase 3 below (**Server → Force showing hidden files** enabled).
2. Download the entire live `htdocs/` directory into a dated local archive folder (for example `backups/raw-php-YYYY-MM-DD/htdocs/`).
3. Explicitly confirm every critical legacy artifact is present and non-empty in the local backup:
   - `database.sqlite` (legacy SQLite content database, ~2.36 MB)
   - `data/contact-messages.txt` (existing visitor correspondence log)
   - `2025/` (all legacy images, all 15 PDFs, and offline-only audio recordings under `2025/06/` plus any `.doc` files excluded from Phase 1)
   - `AI-Refind Arts/` (all 21 original AI portrait PNGs)
   - `.htaccess` (legacy Apache rules)
   - All legacy PHP entrypoints and templates (`index.php`, `page.php`, `api.php`, `search.php`, `pdf-reader.php`, `download.php`, `templates/`, `css/`, `js/`)
4. Record SHA-256 checksums of `database.sqlite` and `data/contact-messages.txt` and store a compressed offline copy of the full backup folder so instant rollback is guaranteed.

---

## Phase 2: One-Shot InfinityFree Runtime Diagnostic Probe (Delete Immediately!)

Because `phpinfo()` is disabled on InfinityFree and extensions have occasionally shifted during volume maintenance, run a one-shot browser probe against the target `htdocs/` volume before cutover.

1. Create a randomly named temporary file locally (e.g., `diag-8f3c91a2.php`) and upload it to `htdocs/` via FileZilla:

   ```php
   <?php
   declare(strict_types=1);
   header('Content-Type: text/plain; charset=UTF-8');

   $required = ['pdo', 'pdo_mysql', 'mbstring', 'fileinfo', 'openssl', 'tokenizer', 'ctype', 'filter', 'hash', 'pcre', 'session', 'xml', 'dom', 'curl', 'intl'];
   $loaded = get_loaded_extensions();
   $missing = array_values(array_diff($required, $loaded));

   echo 'PHP: ' . PHP_VERSION . "\n";
   echo 'Missing required extensions: ' . ($missing === [] ? 'NONE' : implode(', ', $missing)) . "\n";
   echo 'PDO drivers: ' . implode(', ', PDO::getAvailableDrivers()) . "\n";
   echo 'memory_limit: ' . ini_get('memory_limit') . "\n";
   echo 'max_execution_time: ' . ini_get('max_execution_time') . "\n";
   echo 'open_basedir: ' . ini_get('open_basedir') . "\n";
   echo 'disable_functions: ' . ini_get('disable_functions') . "\n";

   // Fill in your InfinityFree MariaDB credentials temporarily, then delete this file immediately.
   $pdo = new PDO(
       'mysql:host=sqlXXX.infinityfree.com;dbname=if0_XXXXXXXX_archive;charset=utf8mb4',
       'if0_XXXXXXXX',
       'REPLACE_WITH_DB_PASSWORD',
       [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
   );
   echo 'DB VERSION: ' . (string) $pdo->query('SELECT VERSION()')->fetchColumn() . "\n";
   foreach ($pdo->query('SHOW ENGINES')->fetchAll(PDO::FETCH_ASSOC) as $engine) {
       if (strcasecmp((string) $engine['Engine'], 'InnoDB') === 0) {
           echo 'InnoDB: ' . $engine['Support'] . "\n";
       }
   }
   ```

2. Open `https://abdulkarimshowaiter.me/diag-8f3c91a2.php` in a **real web browser** (never `curl` — InfinityFree's `aes.js` Browser Security System blocks non-browser clients).
3. Verify the output shows:
   - `PHP: 8.4.x`
   - `Missing required extensions: NONE`
   - `memory_limit: 158M` (or higher), `max_execution_time: 60`
   - `open_basedir` locked to `/home/vol.../htdocs`
   - `DB VERSION: 10.6.x-MariaDB`
   - `InnoDB: YES` or `DEFAULT`
4. **MANDATORY IMMEDIATE DELETION:** Delete `diag-8f3c91a2.php` from `htdocs/` immediately via FileZilla, then reload its URL in the browser and verify it returns HTTP `404`. Delete the local copy with database credentials as well.

---

## Phase 3: Initial `.env` Bootstrap via FileZilla (Explicit FTPS)

Because `.github/workflows/deploy-infinityfree.yml` intentionally excludes `.env` so CI never clobbers secrets, bootstrap `htdocs/.env` once via FileZilla.

### FileZilla Connection Settings

| Setting | Required Value | Notes |
|---|---|---|
| Protocol | **FTP - File Transfer Protocol** | SFTP is not supported on InfinityFree |
| Encryption | **Require explicit FTP over TLS** (`AUTH TLS`) | Never Implicit TLS; do not pin static Let's Encrypt cert fingerprints (rotates every 90 days) |
| Host | `ftpupload.net` | Port **21** |
| Transfer Mode | **Passive (`PASV`)** | Limit max simultaneous transfers to **2–4** |
| IP Family | **IPv4 only** | IPv6 triggers `EPSV 500` / `522 Only IPv4 is supported` |
| Hidden Files | **Server → Force showing hidden files** | Mandatory so `.env` and `.htaccess` appear in remote listings |

### Production `htdocs/.env` Template

Generate a fresh `APP_KEY` locally with `php artisan key:generate --show`, then upload `htdocs/.env` with these exact production keys:

```dotenv
APP_NAME="د. عبد الكريم الشويطر"
APP_ENV=production
APP_KEY=base64:REPLACE_WITH_GENERATED_KEY
APP_DEBUG=false
APP_URL=https://abdulkarimshowaiter.me

TRUSTED_PROXIES=

APP_LOCALE=ar
APP_FALLBACK_LOCALE=ar
APP_FAKER_LOCALE=ar_SA

APP_MAINTENANCE_DRIVER=file

LOG_CHANNEL=daily
LOG_DAILY_DAYS=7
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

DB_CONNECTION=mariadb
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_XXXXXXXX_archive
DB_USERNAME=if0_XXXXXXXX
DB_PASSWORD=REPLACE_WITH_DB_PASSWORD
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

CACHE_STORE=database

SESSION_DRIVER=cookie
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=null
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.REPLACE_ME.com
MAIL_PORT=587
MAIL_USERNAME=REPLACE_WITH_SMTP_USER
MAIL_PASSWORD=REPLACE_WITH_SMTP_PASSWORD
MAIL_FROM_ADDRESS="noreply@abdulkarimshowaiter.me"
MAIL_FROM_NAME="${APP_NAME}"

INQUIRY_NOTIFY_EMAIL=owner@REPLACE_ME.com
INQUIRIES_RATE_LIMIT=5
INQUIRIES_RATE_DECAY=600

HONEYPOT_ENABLED=true
VITE_APP_NAME="${APP_NAME}"
```

> **Key hosting invariants:**
> - `DB_CONNECTION=mariadb` ensures Laravel uses `MariaDbGrammar` with `'engine' => 'InnoDB'`, `'charset' => 'utf8mb4'`, `'collation' => 'utf8mb4_unicode_ci'`, and `'strict' => true` from `config/database.php`. Never use `DB_HOST=localhost`.
> - `CACHE_STORE=database` uses **0 inodes** (avoiding unbounded file cache growth without cron).
> - `SESSION_DRIVER=cookie` uses **0 inodes** and **0 DB queries** per page view under InfinityFree's `max_user_connections = 4` limit.
> - `QUEUE_CONNECTION=sync` + `MAIL_MAILER=smtp` sends owner inquiry notifications via `stream_socket_client()` without `proc_open`, `mail()`, or queue workers.
> - `LOG_CHANNEL=daily` + `LOG_DAILY_DAYS=7` keeps logs bounded well below the 10 MB file cap and 30,019 inode cap.

---

## Phase 4: Local/CI Build, Verification Gate & FTPS Deployment

### 4.1 Local Preflight Verification

Run the complete local verification suite before tagging or triggering a deploy:

```bash
npm run build
composer check
CACHE_STORE=array php artisan optimize:clear
composer deploy:verify
```

**Never upload Windows-generated caches!**
- `bootstrap/cache/config.php` bakes Windows `C:\...` absolute paths and crashes `open_basedir` on Linux.
- `storage/framework/views/*.php` hashes Windows backslash paths and causes 100% cache misses and wasted inodes on Linux.
- `composer deploy:verify` (`scripts/verify-infinityfree-bundle.php`) fails immediately if `bootstrap/cache/config.php` or any `storage/framework/views/*.php` exists, if any `.php`/`.js`/`.html` file exceeds **1,000,000 bytes**, if any `.htaccess` exceeds **10,000 bytes**, if any file exceeds **10,000,000 bytes**, if staged inodes exceed **15,000**, or if forbidden artifacts (`*.sqlite*`, `contact-messages.txt`, `*.m4a`, `*.wav`, `*.doc`, `js/pdfjs`) are present.

### 4.2 GitHub Actions Explicit FTPS Deployment (`.github/workflows/deploy-infinityfree.yml`)

1. Confirm these four repository secrets are configured in GitHub Settings → Secrets and variables → Actions:
   - `INFINITYFREE_FTP_SERVER` (`ftpupload.net`)
   - `INFINITYFREE_FTP_USERNAME` (`if0_XXXXXXXX`)
   - `INFINITYFREE_FTP_PASSWORD`
   - `INFINITYFREE_SERVER_DIR` (`/htdocs/` or `/abdulkarimshowaiter.me/htdocs/`)
2. Before the very first Laravel cutover upload, remove obsolete raw-PHP files from `htdocs/` via FileZilla (after confirming your Phase 1 backup is intact!), keeping `htdocs/.env`.
3. Trigger `.github/workflows/deploy-infinityfree.yml` via **Actions → Deploy to InfinityFree (Explicit FTPS) → Run workflow** (or by pushing a release tag `v*`).
4. The workflow builds cleanly on `ubuntu-latest` (PHP 8.4 + Node 22), runs `composer install --no-dev --optimize-autoloader` with an automatic 900 KB classmap fallback to unoptimized autoloader, runs `CACHE_STORE=array php artisan optimize:clear`, runs `php scripts/verify-infinityfree-bundle.php .`, and uploads over Explicit FTPS (`ftpupload.net:21`) while preserving `.env` and runtime `storage/`.

---

## Phase 5: Database Cutover & Post-Launch Archive Sync via phpMyAdmin

All SQL dumps are generated in pure PHP by `php artisan archive:export-sql` (zero `mysqldump` or `proc_open` dependency) and strictly enforce MariaDB 10.6 compatibility:
- `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;`
- `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`
- **Zero** `utf8mb4_0900_ai_ci` (MySQL 8 collation that errors with `#1273` on MariaDB 10.6)
- **Zero** `DEFINER` clauses
- **Zero** SQLite-only syntax (`AUTOINCREMENT`, `PRAGMA`, double-quoted identifiers)
- **Zero** `CHECK (json_valid(...))` constraints (avoids InfinityFree phpMyAdmin's `CHECK` constraint export bug `#121971`)

### 5.1 Initial Production Cutover (`--mode=full`)

Use `--mode=full` **only for the initial cutover** into an empty MariaDB database:

```bash
php artisan migrate --force
php artisan archive:sync
php artisan archive:export-sql --mode=full --output=storage/app/exports/cutover-full.sql
```

1. Open InfinityFree Control Panel → **MySQL Databases** → **phpMyAdmin** for `if0_XXXXXXXX_archive`.
2. Select the database, click **Import**, choose `storage/app/exports/cutover-full.sql`, ensure Character Set is **`utf-8`**, and click **Go**.
3. Confirm phpMyAdmin reports zero errors and all 12 tables exist with **InnoDB** engine and **`utf8mb4_unicode_ci`** collation (`migrations`, `cache`, `cache_locks`, `inquiries`, and all 8 `archive_*` tables), with all 177 archive rows loaded across all 10 content categories and 8 rows recorded in `migrations`.

### 5.2 Ongoing Safe Post-Launch Archive Updates (`--mode=archive-only`, Default)

After launch, the production `inquiries` table holds live visitor correspondence that does **not** exist in your local database. **NEVER run `--mode=full`, `DROP TABLE`, or `TRUNCATE` on `inquiries` after launch.**

Whenever you edit structured content under `content/` (Articles, Editorial Essays, Poetry Letters, Publications, Artworks, AI Portraits, Interviews, Author Profile, or Privacy Policy):

```bash
php artisan archive:sync
php artisan archive:export-sql --mode=archive-only --output=storage/app/exports/archive-update.sql
```

Import `storage/app/exports/archive-update.sql` in InfinityFree phpMyAdmin:
- Executes atomically inside `START TRANSACTION;` ... `COMMIT;`.
- Refreshes **only** the 8 `archive_*` tables (`DELETE FROM archive_*` + `INSERT INTO archive_*`).
- Invalidates only Archive read-model cache entries (`DELETE FROM \`cache\` WHERE \`key\` LIKE '%archive.s%' OR \`key\` LIKE '%archive.cache_version%';`) so updated content appears immediately without touching Inquiries rate-limiter keys.
- **Never creates, drops, truncates, alters, deletes, or overwrites `inquiries`, `cache_locks`, or `migrations`.**

> **WARNING — InfinityFree phpMyAdmin `CHECK` Constraint Export Bug (`#121971`):**
> InfinityFree's phpMyAdmin has a confirmed bug when exporting tables that contain schema-level `CHECK` constraints (such as MariaDB's `CHECK (json_valid(...))` created by `JSON` columns): exported `CREATE TABLE` statements can silently omit columns and fail on restore with MySQL Error `#1054`. Our `archive:export-sql` schema uses `longtext` without `CHECK` constraints to prevent this, and whenever you take a manual phpMyAdmin backup of production (`inquiries` or full DB), inspect the downloaded `.sql` file's `CREATE TABLE` definitions (or verify with `SHOW CREATE TABLE` / temporary single-file Adminer) before trusting it as a restore point.

---

## Phase 6: Post-Cutover Browser Smoke Checklist

Execute every check below from a **real web browser** (required to pass InfinityFree's `aes.js` Browser Security System):

### 6.1 Isolation Checks (Expect `403` or `404` — NEVER `200` or file contents)

- [ ] `https://abdulkarimshowaiter.me/.env` → `403`/`404`
- [ ] `https://abdulkarimshowaiter.me/composer.json` → `403`/`404`
- [ ] `https://abdulkarimshowaiter.me/artisan` → `403`/`404`
- [ ] `https://abdulkarimshowaiter.me/vendor/autoload.php` → `403`/`404`
- [ ] `https://abdulkarimshowaiter.me/storage/logs/laravel.log` → `403`/`404`
- [ ] `https://abdulkarimshowaiter.me/public/index.php` → `404` (blocked by `%{THE_REQUEST}` guard in `public/.htaccess`)
- [ ] `https://abdulkarimshowaiter.me/public/robots.txt` → `404`
- [ ] `https://abdulkarimshowaiter.me/data/contact-messages.txt` → `403`/`404`

### 6.2 Canonical Routes & Core Interactions (Expect `200`)

- [ ] `/` — Arabic RTL layout, live `77` artwork counter, 3 quotes carousel, 3 hubs, writings feed loads cleanly (`/api/articles` shows 35 writings, zero Poetry Letters)
- [ ] `/about` — Author Profile portrait (`<picture>` WebP + fallback) and biography
- [ ] `/literature` — Literature hub with contextual Editorial Essays
- [ ] `/books` — 3 Books render with covers, Read, and Download links
- [ ] `/diwans` — 5 Diwans render with covers, Read, and Download links
- [ ] `/publications/mahrajan-al-huruf/read` — In-browser PDF iframe loads cleanly (`X-Frame-Options: SAMEORIGIN`), plus spot-check `/publications/mahrajan-al-huruf/download` streams valid PDF with Arabic filename
- [ ] `/articles` — All 30 Articles listed and open cleanly
- [ ] `/poems` — Exactly 26 Poetry Letters (`poems` anthology without hijacked `articles16`)
- [ ] `/artworks` — All 77 Artworks render with WebP images and lightbox opens
- [ ] `/ai-portraits` — All 21 AI Portraits render with WebP images and lightbox opens
- [ ] `/interviews` — All 8 YouTube interviews open in video overlay
- [ ] `/contact` — Arabic contact form with CSRF + honeypot
- [ ] `/privacy` — Privacy Policy page
- [ ] `/sitemap.xml` — Valid UTF-8 XML with 81 canonical `https://abdulkarimshowaiter.me/...` URLs
- [ ] `/robots.txt` — `Allow: /`, `Disallow: /api/`, `Sitemap: https://abdulkarimshowaiter.me/sitemap.xml`
- [ ] Navbar live search (`/api/search?q=إب`) returns ranked Arabic hits; searching `لوحة` leaks zero blank attachments
- [ ] View switcher (`/?view=mobile`, `/?view=desktop`, `/?view=natural`) switches layout while `<link rel="canonical">` stays free of `?view=`

### 6.3 Legacy `301` Redirect Checks

- [ ] `/index.php` → `301` → `/`
- [ ] `/page.php?slug=Books` → `301` → `/books`
- [ ] `/page.php?slug=%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa` → `301` → `/essays/taqdimat`
- [ ] `/pdf-reader.php?file=2025%2F02%2Fd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf` → `301` → `/publications/mahrajan-al-huruf/read`
- [ ] `/download.php?file=2025%2F02%2Fd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf` → `301` → `/publications/mahrajan-al-huruf/download`

### 6.4 Live Contact Form & SMTP Notification Verification

1. Open `https://abdulkarimshowaiter.me/contact` in a real browser, wait at least 2 seconds (honeypot time threshold), and submit a test inquiry.
2. Confirm redirect back to `/contact` showing the Arabic confirmation banner (`تم الإرسال بنجاح`).
3. Open phpMyAdmin → `inquiries` table and confirm the new UUID row is stored with UTF-8 Arabic text intact.
4. Confirm the SMTP notification email arrived at `INQUIRY_NOTIFY_EMAIL` (and check `storage/logs/laravel-YYYY-MM-DD.log` via FileZilla if SMTP failed — remember inquiries are still persisted even if SMTP fails).
5. Confirm **no** `data/contact-messages.txt` file was created on disk.

---

## Phase 7: Instant Rollback Procedure

If any blocking defect occurs during or after cutover, restore the pre-cutover raw-PHP site immediately without losing live visitor inquiries:

1. **Preserve live `inquiries` rows first:** Open InfinityFree phpMyAdmin → select `inquiries` → **Export** (both SQL and CSV) to a local folder (`backups/inquiries-rollback-YYYY-MM-DD/`) and verify the downloaded rows are readable.
2. **Connect via FileZilla** (Explicit FTPS, `ftpupload.net:21`, IPv4, Passive mode, hidden files visible).
3. **Clear Laravel files from `htdocs/`:** Delete the Laravel root files and directories (`app/`, `bootstrap/`, `config/`, `content/`, `database/`, `public/`, `resources/`, `routes/`, `scripts/`, `src/`, `storage/`, `vendor/`, `.htaccess`, `artisan`, `composer.json`, `composer.lock`, etc.). Keep `.env` backed up locally before removing it if desired.
4. **Upload the Phase 1 raw-PHP backup bundle** (`backups/raw-php-YYYY-MM-DD/htdocs/`) back into `htdocs/`, ensuring `.htaccess`, `index.php`, `page.php`, `database.sqlite`, `data/contact-messages.txt`, `2025/`, and `AI-Refind Arts/` are restored completely.
5. **Verify rollback in a real browser:**
   - `https://abdulkarimshowaiter.me/` returns `200` with artwork counter `77`
   - `https://abdulkarimshowaiter.me/page.php?slug=books` returns `200`
   - `https://abdulkarimshowaiter.me/page.php?slug=art-works` returns `200`
   - `https://abdulkarimshowaiter.me/pdf-reader.php?file=2025%2F02%2Fd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf` returns `200`
6. Keep the MariaDB database intact (or archive its dump) so any `inquiries` captured during the cutover window remain preserved for the owner.
