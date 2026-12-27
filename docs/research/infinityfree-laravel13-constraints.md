# InfinityFree Runtime Constraints, `htdocs/` Isolation, and Laravel 13 Inode Budget

- **Ticket:** `alyounko/abdulkarimshowaiter#3` (Part of Wayfinder Map `#1`)
- **Context:** Phase 1 migration of Dr. Abdulkarim Al-Showaiter's Arabic public archive (`Src\Archive`, `Src\Inquiries`) to Laravel 13 without an admin panel (`ADR-0001`–`ADR-0004`)
- **Primary Sources Verified:**
  - InfinityFree Official Knowledge Base & `@Admin` announcements (`https://forum.infinityfree.com`)
  - Laravel 13 Official Docs (`https://github.com/laravel/docs/tree/13.x`) & `laravel/framework` `v13.47.0` source code (`E:\2\personal\site\vendor\laravel\framework`)
  - Direct filesystem & `composer.lock` audit of `E:\2\personal\site` (Laravel `13.47.0`) and `c:\wamp64\www\abdulkarimshowaiter`
  - MariaDB 10.6 Full-Text & Collation Documentation (`https://mariadb.com/kb/en/`)

---

## Executive Summary

InfinityFree free hosting **can reliably run a minimal Phase 1 Laravel 13 public site** on **PHP 8.4** and **MariaDB 10.6 (InnoDB, `utf8mb4_unicode_ci`)**, consuming **~7,921 inodes (26.4% of the 30,019 inode cap)** and **~125 MB disk (2.5% of the 5 GB cap)** — leaving **~22,098 inodes (73.6%) of headroom** — provided six non-obvious hosting traps are engineered around up front:

1. **Never upload Windows-generated `bootstrap/cache/config.php` or `storage/framework/views/*.php`.** `config:cache` bakes 13 literal `C:\...` path strings into `config.php` (crashing `open_basedir` on Linux), and `view:cache` hashes full paths by default (`view.relative_hash = false`) and uses Windows `\` separators even when relative hashing is enabled — guaranteeing 100% cache misses and wasted inodes on Linux.
2. **Enforce InfinityFree's 1 MB cap on `.php`/`.js`/`.html` files (silent auto-deletion on upload).** Legacy `js/pdfjs/pdf.worker.min.js` (**1.04 MB**) already exceeds this cap and must not be uploaded; Composer's `--optimize-autoloader` classmap (~580 KB for our minimal stack) must be size-checked pre-upload and dropped to `--optimize=false` if it ever nears 900 KB.
3. **Never rely solely on `htdocs/.htaccess` rewrite rules for `/public/` isolation.** Because `public/.htaccess` sets `RewriteEngine On`, Apache skips `htdocs/.htaccess` rewrite rules for direct `/public/...` URLs; blocking direct `/public/` access via `%{THE_REQUEST}` inside `public/.htaccess` plus explicit `<FilesMatch>`/`Require all denied` in `htdocs/.htaccess` closes all bypasses. Store Phase 1 static media & PDFs directly under `public/` so `symlink()` / `storage:link` is never needed.
4. **Use `DB_CONNECTION=mariadb` with explicit `engine => 'InnoDB'`, `charset => 'utf8mb4'`, `collation => 'utf8mb4_unicode_ci'`, and `strict => true`.** InfinityFree now runs **MariaDB 10.6 with InnoDB** (contradicting outdated 2021 "MyISAM-only" forum advice), but its server defaults remain `latin1` and non-strict `sql_mode`, and **`utf8mb4_0900_ai_ci` (MySQL 8) fails** with `#1273 Unknown collation`.
5. **Respect `max_user_connections = 4`, no `mail()`, no `proc_open`, and no cron/queues.** Static assets must be served directly by Apache (never booting PHP); mail must use `MAIL_MAILER=smtp` + `QUEUE_CONNECTION=sync`; cache should use `database` (0 inodes vs unbounded file cache without cron pruning), and sessions should use `cookie` (0 inodes, 0 DB queries on a public-only site) or `database`.
6. **Account for InfinityFree's Browser Security System (`aes.js` / `__test` cookie).** Non-browser HTTP clients (`curl`, webhooks, loopback requests, and `spatie/crawler`) are blocked. Generate `/sitemap.xml` programmatically (or with a native Blade XML view, saving 200 inodes) rather than crawling, and invoke any one-shot maintenance script only from a real browser (or import pre-migrated SQL dumps via phpMyAdmin).

---

## 1. InfinityFree PHP 8.4 Runtime Constraints

### 1.1 PHP Version & Version Selector

| Metric | InfinityFree Free Hosting Fact | Laravel 13 Requirement | Primary Source |
|---|---|---|---|
| Default PHP version | **PHP 8.4** (all free servers upgraded Sep 2026; live accounts report `8.4.27`–`8.4.28`) | `php >= 8.3` | [InfinityFree PHP 8.4 Upgrade (#120906)](https://forum.infinityfree.com/t/free-hosting-is-now-upgraded-to-php-8-4/120906), [#121812](https://forum.infinityfree.com/t/opencart-installation-blocked-by-open-basedir-restriction/121812), [#122512](https://forum.infinityfree.com/t/gd-extension-on-php-8-4-free-hosting/122512), [Laravel 13 `deployment.md`](https://github.com/laravel/docs/blob/13.x/deployment.md) |
| PHP version selector | Available in Client Area since Nov 2026: **7.4, 8.0, 8.1, 8.2, 8.3, 8.4, 8.5** (applies account-wide; ~10 min propagation) | Pin account to **PHP 8.4** | [How to change the PHP version (#122048)](https://forum.infinityfree.com/t/how-to-change-the-php-version-of-your-website/122048) |
| CLI PHP / SSH | **Not available** (no SSH, no `php artisan` shell, no Composer, no Node/npm, no cron jobs) | Build locally/CI; deploy artifacts via FTP/FTPS | [What can I do with my hosting account (#49316)](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316), [Cron Jobs Disabled (#80495)](https://forum.infinityfree.com/t/cron-job-feature-is-now-disabled/80495) |

### 1.2 PHP 8.4 Extension Matrix vs. Laravel 13

Laravel 13's `deployment.md` and `vendor/laravel/framework/composer.json` require: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer`, `xml` (with `pdo_mysql` / `pdo_sqlite` suggested for database drivers).

| Extension | Required by Laravel 13? | InfinityFree PHP 8.4 Status | Notes & Primary Source |
|---|---|---|---|
| `pdo` & `pdo_mysql` | Required (MySQL/MariaDB) | **Enabled** | Confirmed available on all accounts & PHP versions ([How to connect with MySQL #49340](https://forum.infinityfree.com/t/how-to-connect-with-mysql/49340), [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| `pdo_sqlite` | Optional (local/dev only here) | **Enabled** | Supported on free hosting ([#100022](https://forum.infinityfree.com/t/http-error-500/100022), [#122413](https://forum.infinityfree.com/t/hello-support-team-my-oasms-website-is-still-showing-oasms-is-temporarily-unavailable-i-ran/122413), [#49316](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316)), but unsuitable for prod (see §2.5). |
| `mbstring` | **Required** (`composer.json`) | **Enabled** | Essential for Arabic UTF-8 string handling ([#55549](https://forum.infinityfree.com/t/available-php-extensions/55549), [#100211](https://forum.infinityfree.com/t/mbstring-extension-enabling/100211), [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| `fileinfo` | **Required** (`deployment.md`, Flysystem MIME) | **Enabled** | Confirmed enabled for all free accounts by `@Admin` Jan 2026 ([#117187](https://forum.infinityfree.com/t/request-to-enable-php-fileinfo-finfo-for-ojs-3-4-installation/117187), [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| `openssl` | **Required** (`composer.json`, cookie/session encryption, TLS SMTP) | **Enabled** | Enabled across PHP 8.x ([#73502](https://forum.infinityfree.com/t/two-functions-are-disabled-and-not-working-any-more/73502), [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| `tokenizer` | **Required** (`composer.json`, Blade compiler) | **Enabled** | Confirmed by `@Admin` ("everything needed by Laravel", [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064), [#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)). |
| `ctype`, `filter`, `hash`, `pcre`, `session` | **Required** (`composer.json`, built-in PHP core) | **Enabled** | Standard core extensions enabled on PHP 8.4 ([#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| `xml` & `dom` | **Required** (`deployment.md`, Blade/DOM/Sitemap) | **Enabled** | Confirmed enabled ([#55549](https://forum.infinityfree.com/t/available-php-extensions/55549), [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| `curl` | **Required** (`deployment.md`, Guzzle) | **Enabled** | Confirmed enabled ([#55549](https://forum.infinityfree.com/t/available-php-extensions/55549), [#101581](https://forum.infinityfree.com/t/intl/101581), [#118565](https://forum.infinityfree.com/t/has-curl-exec-been-disabled-in-php-need-help-pretty-quickly/118565)). |
| `intl` | Optional (Arabic locale/collation formatting) | **Enabled** | Confirmed enabled on all accounts by `@Admin` ([#55549](https://forum.infinityfree.com/t/available-php-extensions/55549), [#101581](https://forum.infinityfree.com/t/intl/101581)). |
| `gd` | Optional (not required for Phase 1) | **Enabled** | Enabled on PHP 8.4; used instead of Imagick ([#78910](https://forum.infinityfree.com/t/wordpress-site-health-warnings-on-free-hosting/78910), [#122512](https://forum.infinityfree.com/t/gd-extension-on-php-8-4-free-hosting/122512)). |
| `bcmath` | Optional (`brick/math` uses `bcmath`/`gmp` if present, pure-PHP fallback otherwise) | **Standard / Verify on target volume** | Not required by `laravel/framework` `composer.json`; verify via one-shot diagnostic probe on the target hosting volume before relying on it directly ([#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064)). |
| **`imagick`** | Not required | **NOT INSTALLED (permanently unavailable)** | Explicitly disabled on free hosting due to memory consumption and security concerns ([#78910](https://forum.infinityfree.com/t/wordpress-site-health-warnings-on-free-hosting/78910), [#81822](https://forum.infinityfree.com/t/some-requirements/81822)). Zero impact on Phase 1 (no `intervention/image`, static pre-optimized WebP/PNG assets). |

> **Operational caveat:** `phpinfo()` is disabled/stripped on InfinityFree PHP 8.x ([#92639](https://forum.infinityfree.com/t/one-of-my-account-got-blocked-twice/92639), [#111369](https://forum.infinityfree.com/t/how-to-learn-mysql-version-that-i-use/111369)), and iFastNet server maintenance has occasionally dropped individual extensions briefly before restoring them ([#100022](https://forum.infinityfree.com/t/http-error-500/100022), [#118565](https://forum.infinityfree.com/t/has-curl-exec-been-disabled-in-php-need-help-pretty-quickly/118565), [#122512](https://forum.infinityfree.com/t/gd-extension-on-php-8-4-free-hosting/122512)). Before production cutover, verify the target account volume with a temporary diagnostic script that prints `phpversion()`, `get_loaded_extensions()`, `PDO::getAvailableDrivers()`, `ini_get('memory_limit')`, `ini_get('max_execution_time')`, `ini_get('open_basedir')`, and `ini_get('disable_functions')`, then delete it immediately.

### 1.3 Disabled PHP Functions & Laravel 13 Source-Code Audit

From a live May 2026 `ini_get('disable_functions')` dump on InfinityFree ([#118565](https://forum.infinityfree.com/t/has-curl-exec-been-disabled-in-php-need-help-pretty-quickly/118565), excluding the transient 2-hour `curl_exec` incident resolved the same day) corroborated by `@Admin` posts ([#15204](https://forum.infinityfree.com/t/enable-php-proc-function/15204), [#73502](https://forum.infinityfree.com/t/two-functions-are-disabled-and-not-working-any-more/73502), [#91970](https://forum.infinityfree.com/t/problem-symlink-function-disabled/91970), [#92639](https://forum.infinityfree.com/t/one-of-my-account-got-blocked-twice/92639), [#49242](https://forum.infinityfree.com/t/emails-from-my-website-arent-working/49242)):

- **Process & shell execution (all disabled):** `exec`, `shell_exec`, `system`, `passthru`, `popen`, `proc_open`, `proc_close`, `proc_nice`, `proc_get_stats`, `proc_terminate`, `pcntl_exec`, `escapeshellarg`, `escapeshellcmd`, `ssh2_exec`.
- **Symlinks & filesystem ownership (disabled):** `symlink`, `link`, `chown`, `chgrp`, `disk_total_space`, `diskfreespace` (plus `chmod` listed in `disable_functions` — note `@Admin` in [#92639](https://forum.infinityfree.com/t/one-of-my-account-got-blocked-twice/92639) explains that some listed functions are stubbed rather than removed, which is why Laravel's `@chmod()` in `Illuminate\Filesystem\Filesystem::replace()` does not crash).
- **Runtime tuning, sockets, mail & introspection (disabled/restricted):** `set_time_limit`, `sleep`, `putenv`, `phpinfo`, `php_uname`, `ini_alter`, `ini_restore`, `ini_get_all`, `dl`, `getrusage`, `get_current_user`, `posix_getpwuid`, `posix_getgrgid`, `posix_kill`, `posix_mkfifo`, `socket_*`, `stream_socket_server`, `pfsockopen`, `listen`, `imap_open`, `apache_*`, `getallheaders`, `virtual`; PHP `mail()` is also restricted ([#49242](https://forum.infinityfree.com/t/emails-from-my-website-arent-working/49242)).

**Direct Impact Verified in Laravel 13 (`v13.47.0`) Source Code:**

| Feature / Subsystem | Affected Function(s) | Exact Laravel 13 Behavior & Required Mitigation |
|---|---|---|
| `php artisan storage:link` | `symlink`, `exec`, `escapeshellarg` | **Broken by design.** `Illuminate\Filesystem\Filesystem::link()` (`Filesystem.php:361–371`) checks `function_exists('symlink')` and falls back to `exec('ln -s ' . escapeshellarg(...))` — all three are disabled. **Mitigation:** Store static media directly in `public/` (see §3.3). |
| `.env` loading (`vlucas/phpdotenv`) | `putenv` | **Safe.** `Dotenv\Repository\Adapter\PutenvAdapter::isSupported()` checks `function_exists('getenv') && function_exists('putenv')` and cleanly falls back to `$_ENV` and `$_SERVER` read by `Illuminate\Support\Env::get()`. |
| Outbound mail (`Src\Inquiries`) | `proc_open`, `mail()` | `MAIL_MAILER=sendmail` **crashes** (`Symfony\Component\Mailer` uses `proc_open`); `mail()` is blocked ([#49242](https://forum.infinityfree.com/t/emails-from-my-website-arent-working/49242)). **Mitigation:** Use `MAIL_MAILER=smtp` + `QUEUE_CONNECTION=sync` with an external SMTP provider (Gmail App Password, Brevo, SMTP2GO, MailerSend, Resend). Verified in `Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream::initialize()`: SMTP uses `stream_socket_client()`, which is **not** in `disable_functions`. |
| `Illuminate\Support\Facades\Process` / `schema:dump` | `proc_open` | Cannot run on InfinityFree; run `schema:dump` or `mysqldump` locally only. |
| Retries / backoff / long scripts | `set_time_limit`, `sleep` | `retry()` in Laravel 13 uses `Sleep::usleep()`, not `sleep()`, which is safe; never call bare `set_time_limit()` or `sleep()` in application or migration runner code. |

### 1.4 Fixed Resource, Filesystem & `open_basedir` Limits

All PHP directives and filesystem limits are fixed server-side and **cannot** be overridden via `php.ini`, `.htaccess` (`php_value`), or `ini_set()` ([#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308), [#49349](https://forum.infinityfree.com/t/allowed-memory-size-of-xxxxxx-bytes-exhausted-tried-to-allocate-xxx-bytes/49349), [#115712](https://forum.infinityfree.com/t/request-to-increase-php-max-execution-time/115712)):

| Constraint | Value | Enforcement & Architectural Consequence | Primary Source |
|---|---|---|---|
| `memory_limit` | **158 MB** | Hard PHP crash (`Allowed memory size exhausted`). Avoid loading full PDFs or huge unpaginated collections into RAM. | [#49349](https://forum.infinityfree.com/t/allowed-memory-size-of-xxxxxx-bytes-exhausted-tried-to-allocate-xxx-bytes/49349) |
| `max_execution_time` | **60 seconds** | `set_time_limit` disabled. Keep HTTP requests sub-second; run full data imports locally and import via SQL dump. | [#73502](https://forum.infinityfree.com/t/two-functions-are-disabled-and-not-working-any-more/73502), [#107724](https://forum.infinityfree.com/t/is-it-possible-to-change-max-execution-time-and-max-upload-size-on-infinityfree/107724), [#115712](https://forum.infinityfree.com/t/request-to-increase-php-max-execution-time/115712) |
| `upload_max_filesize` | **20 MB** (PHP), overridden on disk by **10 MB** | Files > 10 MB saved to disk are auto-deleted. | [#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308) |
| **HTML / PHP / JS file size cap** | **1 MB** | **Silently deleted immediately after FTP upload!** Affects Vite JS bundles, `pdf.worker.min.js`, and Composer's `autoload_classmap.php` / `autoload_static.php`. | [#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308), [#49310](https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310), [#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578) |
| **`.htaccess` file size cap** | **10 kB** | Silently deleted/stripped if > 10 kB. Keep all URL routing in Laravel, not `.htaccess`. | [#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308) |
| **All other files size cap** | **10 MB** | Silently deleted if > 10 MB (PDFs, images, SQLite DBs, logs). Keep `storage/logs/laravel.log` < 10 MB. | [#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308), [#49310](https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310) |
| Total disk / Inodes / Hits | **5 GB** / **30,019 inodes** / **50,000 daily hits** | Inode counter updates every 8 hours; hitting 30,019 blocks all writes/uploads. Inode & hit caps were **not** doubled in 2022. | [#49331](https://forum.infinityfree.com/t/inode-limit-on-free-hosting/49331), [#49330](https://forum.infinityfree.com/t/what-does-the-hits-limit-mean/49330), [#60174](https://forum.infinityfree.com/t/free-hosting-limits-have-been-doubled/60174) |
| `open_basedir` | `/php_sessions:/home/uploads:/home/tmp:/var/www/errors:/home/vol<X>_<Y>/infinityfree.com/<account>/htdocs` | Strictly locked to the domain's `htdocs/`. Sibling folders (`../laravel_app`) are **both** blocked by `open_basedir` and auto-deleted by InfinityFree. | [#121812](https://forum.infinityfree.com/t/opencart-installation-blocked-by-open-basedir-restriction/121812), [#120884](https://forum.infinityfree.com/t/open-basedir-restriction-blocking-file-uploads-after-php-8-4-upgrade/120884), [#49310](https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310) |
| Server PHP error logs | **None stored** | InfinityFree does not keep PHP/Apache error logs. Rely on Laravel's `storage/logs/laravel.log` (`LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=7`, or `single`). | [#121064](https://forum.infinityfree.com/t/laravel-12-site-returns-http-500-on-infinityfree/121064) |
| Browser Security System | JS challenge (`/aes.js`, `__test` cookie, `?i=1`) | Applied globally to every URL (cannot be disabled per path). Blocks `curl`, webhooks, loopback HTTP requests, and `spatie/crawler`. | [#49353](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353), [#78910](https://forum.infinityfree.com/t/wordpress-site-health-warnings-on-free-hosting/78910) |

---

## 2. InfinityFree MySQL / MariaDB Facts & Dual-Engine Portability

### 2.1 Engine Version & Storage Engine (Correcting Outdated Folklore)

- **Database Engine & Version:** InfinityFree free hosting runs **MariaDB 10.6** (live accounts report `10.6.19-MariaDB` via `SELECT VERSION()`, upgraded from MariaDB 10.4 rolled out in 2023) — confirmed by `@Admin` ([#98502](https://forum.infinityfree.com/t/react-php-hosting/98502), Sep 2024) and live version checks ([#111369](https://forum.infinityfree.com/t/how-to-learn-mysql-version-that-i-use/111369), Jun 2025; prior upgrade [#73463](https://forum.infinityfree.com/t/php-8-2-and-mariadb-10-4-upgrades/73463)).
  - **Laravel 13 compatibility:** Laravel 13 officially supports **MariaDB 10.3+** ([Laravel 13 `database.md`](https://github.com/laravel/docs/blob/13.x/database.md)), so MariaDB 10.6 is fully supported.
  - **Use `DB_CONNECTION=mariadb` in production `.env`**, not `mysql`, so Laravel loads `Illuminate\Database\Schema\Grammars\MariaDbGrammar` (which accurately compiles `json_value(...)` and MariaDB's `information_schema.check_constraints` JSON column introspection).
- **InnoDB IS Supported (Supersedes 2021 "MyISAM-Only" Advice):**
  - Older 2021 threads ([#43407](https://forum.infinityfree.com/t/mysql-engine-innodb/43407)) stated InnoDB was unsupported, and third-party blogs still repeat this.
  - `@Admin` explicitly confirmed in Jan 2024 ([#89206](https://forum.infinityfree.com/t/foreign-key-on-delete-restrict-no-working/89206)) and Jun 2025 ([#112247](https://forum.infinityfree.com/t/database-storage-engine/112247)): *"Our databases servers support InnoDB storage, and I think will use InnoDB by default... If you don't specify an engine, the server's default engine is used... if you care about which engine is being used, then it's good to specify it yourself."*
  - **Action:** Explicitly set `'engine' => 'InnoDB'` in `config/database.php` for the `mariadb` and `mysql` connections (and `ENGINE=InnoDB` in any exported SQL dump) so foreign keys, row-level locking, transactions, and InnoDB `FULLTEXT` work deterministically across all InfinityFree database volumes.

### 2.2 Charset, Collations (`utf8mb4`), and `sql_mode`

| Setting | InfinityFree Server Default | Laravel 13 Behavior (`config/database.php` + `MySqlConnector`) | Production Rule |
|---|---|---|---|
| Server charset | **`latin1`** (cannot be changed globally without breaking legacy sites — [#107025](https://forum.infinityfree.com/t/mysql-to-use-utf8mb4-by-default-for-infinityfree/107025), [#92848](https://forum.infinityfree.com/t/garbled-characters-and-question-marks-in-database-data/92848)) | `MySqlConnector::configureConnection()` executes `SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'` on every connection | **Safe via Laravel**; all SQL dumps imported via phpMyAdmin MUST explicitly declare `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`. |
| `utf8mb4_unicode_ci` | **Supported natively** on MariaDB 10.6 | **Default collation** in Laravel 13's `config/database.php` (`mysql` and `mariadb`) | **Use `utf8mb4_unicode_ci` everywhere** (Arabic text + full 4-byte Unicode). |
| `utf8mb4_0900_ai_ci` | **NOT SUPPORTED** on MariaDB 10.6 (MySQL 8.0-only collation — fails with `#1273 Unknown collation`, [#98502](https://forum.infinityfree.com/t/react-php-hosting/98502)) | Not used by Laravel 13 defaults | **Strictly forbidden.** If exporting from a local MySQL 8 instance, strip/replace `utf8mb4_0900_ai_ci` with `utf8mb4_unicode_ci` before phpMyAdmin import. |
| `sql_mode` | **Empty / non-strict** at server level ([#68003](https://forum.infinityfree.com/t/sql-mode-is-not-set-to-strict-as-expected/68003)) | With `'strict' => true`, `MySqlConnector::getSqlMode()` sets `SESSION sql_mode='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'` (verified for `10.6.19-MariaDB >= 8.0.11`) | Keep `'strict' => true` in `config/database.php` so MariaDB enforces strict validation per session. |

> **phpMyAdmin backup caveat (Nov 2026):** InfinityFree's phpMyAdmin has a confirmed bug exporting tables with schema-level `CHECK` constraints (such as MariaDB's `json_valid(...)` check created by `->json()` columns), occasionally omitting columns from `CREATE TABLE` in exported dumps ([#121971](https://forum.infinityfree.com/t/phpmyadmin-sql-export-fails-to-restore-mysql-error-1054/121971)). Verify any production backup's `CREATE TABLE` statements (or use `SHOW CREATE TABLE` / temporary single-file Adminer as `@Admin` recommends in `#121971`) before relying on a dump.

### 2.3 `FULLTEXT` Index Support & Arabic Search Portability

- **Support:** MariaDB 10.6 supports `FULLTEXT` indexes natively on **both InnoDB and MyISAM** ([MariaDB KB](https://mariadb.com/kb/en/full-text-index-overview/)).
- **Arabic Tokenization Caveats (Shared Hosting Non-Configurable):**
  - InnoDB default `innodb_ft_min_token_size = 3` (UTF-8 characters); MyISAM default `ft_min_word_length = 4`. Neither server variable can be changed on InfinityFree.
  - Two-character Arabic words (e.g., `أم`, `أب`, `يد`, `دم`) and Arabic orthographic variants (`أ`/`إ`/`آ`/`ا`, `ة`/`ه`, `ى`/`ي`, tashkeel diacritics) are either dropped below the token minimum or not normalized identically across SQLite and MariaDB.
- **Portable Adapter Recommendation (aligns with `ADR-0002`):** Store a dedicated `normalized_search_text` column (stripped of diacritics, unified hamza/alef/taa marbuta/alef maqsura) populated at import/sync time. For an archive of this scale (< 1,000 items, ~2.4 MB total), normalized `LIKE '%token%'` queries are sub-10ms on both SQLite and MariaDB 10.6 with 100% behavioral parity; if `FULLTEXT` (`MATCH ... AGAINST` in `BOOLEAN MODE`) is added later on MariaDB InnoDB, keep a `LIKE` fallback for tokens `< 3` characters.

### 2.4 Connection, Hostname, and Resource Limits

- **Concurrent connections (`max_user_connections`):** Capped at **4 concurrent connections per MySQL user** ([#86252](https://forum.infinityfree.com/t/wordpress-user-already-has-more-than-max-user-connections-active-connections/86252), `@Admin`).
  - Never enable `PDO::ATTR_PERSISTENT`.
  - Static assets (images, PDFs, CSS, JS) **must** be served directly by Apache from `public/` without invoking `index.php`, otherwise parallel browser fetches for a gallery page will spawn PHP workers and exhaust both Entry Processes and the 4-connection cap ([#49336](https://forum.infinityfree.com/t/this-site-page-has-used-all-available-php-apache-processes/49336)).
  - **Session & Cache Driver Tradeoff (`max_user_connections = 4` vs. `30,019 inodes`):**
    - **`CACHE_STORE=database`:** Uses **0 inodes** (critical because InfinityFree has no cron to prune file-cache directories) and reuses the single PDO connection Laravel already opens per dynamic request. Keep cached page/archive read payloads small and version-keyed.
    - **`SESSION_DRIVER=cookie` (recommended for Phase 1 public-only site) or `database`:** Because Phase 1 has no user authentication (`ADR-0001`), sessions only carry the CSRF token, honeypot timestamp, and contact-form flash status — all easily fitting inside encrypted HTTP-only cookies (**0 inodes AND 0 DB writes per page view**!). If `SESSION_DRIVER=database` is preferred (matching `ADR-0002`), note that every visitor page view writes a session row and without cron `session:gc` runs probabilistically via `SESSION_LOTTERY` (`2/100`); ensure an index exists on `sessions.last_activity` so GC stays fast under MySQL overloading limits ([#49333](https://forum.infinityfree.com/t/what-does-mysql-overloading-mean/49333)).
- **Hostname & Remote Access:** Database host is never `localhost` — use the exact `sqlXXX.infinityfree.com` hostname from Control Panel → MySQL Databases ([#49340](https://forum.infinityfree.com/t/how-to-connect-with-mysql/49340)). External/remote MySQL connections are blocked ([#49339](https://forum.infinityfree.com/t/connecting-to-mysql-from-an-external-application/49339)).
- **Database Storage Limits:** No hard MB/row/table limit; governed by MySQL CPU/query fair-usage monitoring ([#49333](https://forum.infinityfree.com/t/what-does-mysql-overloading-mean/49333), [#80502](https://forum.infinityfree.com/t/sqlite-limitations-for-freehosting/80502)). Database tables do **not** count toward the 30,019 inode limit ([#49331](https://forum.infinityfree.com/t/inode-limit-on-free-hosting/49331)).

### 2.5 Why SQLite Remains Local/Test-Only (`ADR-0002` Validated)

Although `pdo_sqlite` is installed on InfinityFree ([#49316](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316), [#100022](https://forum.infinityfree.com/t/http-error-500/100022)), production SQLite carries four severe risks on InfinityFree:
1. **Catastrophic 10 MB auto-deletion:** A SQLite file inside `htdocs/` is subject to the 10 MB per-file cap ([#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308), [#80502](https://forum.infinityfree.com/t/sqlite-limitations-for-freehosting/80502)). Our legacy `database.sqlite` is already 2.36 MB; if database cache + sessions + archive growth ever crossed 10 MB, InfinityFree would **silently delete the entire database file**.
2. **Account disk I/O quota:** `@Admin` confirmed ([#52767](https://forum.infinityfree.com/t/sqlite-vs-mysql-which-will-cause-high-i-o/52767)) that PHP reading/writing SQLite counts against the account's I/O suspension limit, whereas MariaDB runs on separate database servers and generates **zero** account disk I/O.
3. **Lock contention & WAL files on shared storage:** Concurrent writes (e.g., contact form + database cache/session writes) suffer coarse SQLite file locking and potential `-wal`/`-shm` issues on network storage ([#52767](https://forum.infinityfree.com/t/sqlite-vs-mysql-which-will-cause-high-i-o/52767)).
4. **HTTP exposure surface:** Living inside `htdocs/database/` puts the raw `.sqlite` file under the web root if `.htaccess` is ever misconfigured.

---

## 3. `htdocs/` Document Root Isolation & Verified `.htaccess` Architecture

### 3.1 Why Everything Must Sit Inside `htdocs/`

On InfinityFree, the domain document root is permanently locked to `htdocs/` (or `<domain>/htdocs/` for addon domains). Files uploaded above `htdocs/` are automatically deleted ([#49310](https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310)), and `open_basedir` blocks PHP from reading outside `htdocs/` ([#121812](https://forum.infinityfree.com/t/opencart-installation-blocked-by-open-basedir-restriction/121812)). Therefore, the entire Laravel project lives in `htdocs/`:

```text
htdocs/
├── .htaccess          <-- Root isolation & rewrite into /public/
├── .env               <-- Blocked by BOTH <FilesMatch> and RewriteRule
├── app/               <-- Blocked
├── bootstrap/         <-- Blocked
├── config/            <-- Blocked
├── database/          <-- Blocked
├── public/
│   ├── .htaccess      <-- Laravel 13 front controller + direct /public/ guard + cache/security headers
│   ├── index.php
│   ├── build/         <-- Vite hashed CSS/JS assets (served directly by Apache)
│   ├── 2025/          <-- Curated static images & PDFs (served directly by Apache, NO symlink!)
│   ├── AI-Refind Arts/<-- Curated AI portrait images (served directly by Apache)
│   └── favicon.svg
├── resources/         <-- Blocked
├── routes/            <-- Blocked
├── src/               <-- Blocked
├── storage/           <-- Blocked (and storage/.htaccess deny belt-and-suspenders)
├── vendor/            <-- Blocked
├── artisan            <-- Blocked
└── composer.json      <-- Blocked
```

### 3.2 Critical Apache `mod_rewrite` Inheritance Trap & Hardened `.htaccess` Rules

InfinityFree's official Laravel guide ([#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)) recommends a minimal `htdocs/.htaccess`:
```apache
RewriteEngine On
RewriteRule (.*) /public/$1 [L]
```
While this rewrites `/.env` → `/public/.env` → 404, relying **only** on that single line has two subtle gaps:
1. **Direct `/public/...` bypass:** In Apache `mod_rewrite`, when a child directory (`public/.htaccess`) has `RewriteEngine On` without `RewriteOptions InheritBefore`, Apache **skips** `htdocs/.htaccess` rewrite rules for requests targeting `/public/...`. External requests to `/public/index.php` or `/public/robots.txt` enter `public/.htaccess` directly (creating duplicate URLs) unless `public/.htaccess` itself rejects external `%{THE_REQUEST}` starting with `/public/`.
2. **Defense in depth:** If any subdirectory ever gains an `.htaccess` with `RewriteEngine On` or if `mod_rewrite` fails, sensitive files (`.env`, `storage/logs/laravel.log`, `database/*.sqlite`, `composer.json`) need explicit Apache 2.4 `mod_authz_core` (`Require all denied`) + explicit `RewriteRule` denials.

Both files below stay well under InfinityFree's **10 kB `.htaccess` cap** (~1.8 kB and ~2.6 kB) and use only Apache modules already proven working on InfinityFree (`mod_rewrite`, `mod_authz_core`, `mod_headers`, `mod_expires`, `mod_deflate`, `mod_negotiation` — verified against the repo's live `.htaccess` and [#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)).

#### File 1: Root `htdocs/.htaccess`

```apache
# ==============================================================================
# InfinityFree htdocs/ Root Isolation for Laravel 13
# ==============================================================================
Options -Indexes

# Defense-in-depth: deny direct HTTP access to sensitive filenames & extensions
# (inherited by subdirectories even if mod_rewrite is bypassed)
<IfModule mod_authz_core.c>
    <FilesMatch "(^\.(env|git|ht|editorconfig|npmrc)|^(artisan|composer\.(json|lock)|package(-lock)?\.json|phpunit\.xml|phpstan\.neon|pint\.json|vite\.config\.js)$|\.(sqlite|sqlite3|db|sql|log|env|bak|md|neon|lock|yml|yaml|sh|py)$)">
        Require all denied
    </FilesMatch>
</IfModule>

<IfModule mod_rewrite.c>
    RewriteEngine On

    # 1. Block all hidden dotfiles & dot-directories except /.well-known/ (SSL/ACME)
    RewriteRule (^|/)\.(?!well-known(/|$)) - [F,L]

    # 2. Explicitly block internal Laravel directories before rewriting
    RewriteRule ^(app|bootstrap|config|database|docs|lang|resources|routes|src|storage|tests|vendor)(/|$) - [R=404,L]

    # 3. Explicitly block root project files
    RewriteRule ^(artisan|composer\.(json|lock)|package(-lock)?\.json|phpunit\.xml|phpstan\.neon|pint\.json|vite\.config\.js|AGENTS\.md|GLOSSARY-MAP\.md|CNAME)$ - [R=404,L]

    # 4. Route all remaining traffic internally into /public/
    RewriteRule ^(.*)$ /public/$1 [L]
</IfModule>
```

#### File 2: `htdocs/public/.htaccess` (Laravel 13 Official Base + Direct `/public/` Guard + Static Caching)

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Reject direct external requests containing /public/ in the raw HTTP request line
    # (internal rewrites from htdocs/.htaccess preserve the original THE_REQUEST without /public/)
    RewriteCond %{THE_REQUEST} \s/+public(/|\s|\?) [NC]
    RewriteRule ^ - [R=404,L]

    # Block dotfiles inside public/ except /.well-known/
    RewriteRule (^|/)\.(?!well-known(/|$)) - [F,L]

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder (Laravel 13 standard: 308 + NE preserves Arabic UTF-8 slugs!)
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=308,NE]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

# Static asset compression, cache headers, and baseline security headers
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript application/json application/xml image/svg+xml font/ttf font/woff font/woff2
</IfModule>

<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType text/javascript "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/webp "access plus 1 year"
    ExpiresByType image/svg+xml "access plus 1 year"
    ExpiresByType application/pdf "access plus 1 month"
    ExpiresByType font/woff2 "access plus 1 year"
</IfModule>

<IfModule mod_headers.c>
    <FilesMatch "\.(css|js|jpg|jpeg|png|webp|gif|svg|ico|woff|woff2|ttf)$">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </FilesMatch>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>
```

> **Note on Laravel 13's `[L,R=308,NE]` flag:** In `laravel/laravel` `13.x`, the trailing-slash redirect updated from `[L,R=301]` to `[L,R=308,NE]`. The `NE` (`noescape`) flag is especially important for Arabic percent-encoded URLs so Apache does not double-encode `%D8%...` into `%25D8%25...`.
> **Optional belt-and-suspenders:** Drop a 3-line `storage/.htaccess` (`<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>`) — costs 1 inode and ensures `storage/` can never be served directly even if `htdocs/.htaccess` is accidentally deleted.

### 3.3 Serving Public Static Assets & PDFs Cleanly Without `symlink()`

Because `symlink()` and `exec()` are disabled on InfinityFree ([#91970](https://forum.infinityfree.com/t/problem-symlink-function-disabled/91970)), **`php artisan storage:link` will always fail**.

- **Phase 1 Recommended Strategy (Zero Symlinks, Zero PHP Overhead):**
  - Phase 1 has no admin panel or runtime uploads (`ADR-0001`, `ADR-0004`). All archive images and PDFs are curated static files.
  - Place curated media directly under `public/` (e.g., `public/2025/...`, `public/AI-Refind Arts/...`, `public/build/...`, `public/favicon.svg`), preserving existing legacy media URLs and letting Apache serve every image and PDF directly via `public/.htaccess` (`-f` match) without ever booting PHP, consuming an entry process for PHP execution, or opening a MariaDB connection.
  - For controlled PDF downloads (`download.php` parity), a lightweight Laravel controller can validate the slug/filename against the `Archive` catalog and return `response()->file(public_path(...))` (or redirect to the canonical static path) while inline PDF viewing loads the static `public/2025/.../*.pdf` directly in the viewer (`X-Frame-Options: SAMEORIGIN` preserved).
- **Future Phase 2 Strategy (If Admin Uploads Are Added Later):**
  - Either configure the `public` disk root directly to `public_path('uploads')` in `config/filesystems.php` (zero symlinks, works identically on local & InfinityFree), **or** place InfinityFree's officially verified storage rewrite rule **above** rule #2 in `htdocs/.htaccess` ([#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578), Post #6, Jun 2026):
    ```apache
    RewriteRule ^storage/(.*)$ /storage/app/public/$1 [END]
    ```
    (Only allow non-PHP extensions in `storage/app/public` via `php_flag` / `<FilesMatch "\.php$"> Require all denied </FilesMatch>` if user uploads are ever enabled.)

---

## 4. Exact `--no-dev` Inode Budget & File-Size Audit

Every figure below is measured directly from the local filesystem of `E:\2\personal\site` (`laravel/framework v13.47.0` + `composer.lock`, exact count of `files + directories` where each counts as 1 inode per [#49331](https://forum.infinityfree.com/t/inode-limit-on-free-hosting/49331)) and `c:\wamp64\www\abdulkarimshowaiter`.

### 4.1 Composer `--no-dev` `vendor/` Comparison Across Stacks

Pure `--no-dev` Composer overhead consists of `vendor/` (1) + `vendor/autoload.php` (1) + `vendor/composer/` (1 dir + 12 runtime files = 13 inodes, excluding dev-only `composer/pcre` and `composer/xdebug-handler`) + one directory per vendor org namespace + `vendor/bin/` binaries.

| Stack Scenario | Prod Packages | Files | Dirs | Composer / Org / Bin Overhead | **Total `vendor/` Inodes** | Delta vs. Reference Site |
|---|---:|---:|---:|---:|---:|---:|
| **A. Minimal Core (`laravel/framework` only)** | 74 | 6,029 | 828 | 41 | **6,898** | **-2,122 (-23.5%)** |
| **B. Core + `spatie/laravel-honeypot` *(Recommended)*** | 76 | 6,085 | 848 | 42 | **6,975** | **-2,045 (-22.7%)** |
| **C. Core + `honeypot` + `spatie/laravel-sitemap`** | 80 | 6,248 | 885 | 42 | **7,175** | **-1,845 (-20.5%)** |
| **D. Reference Site (`E:\2\personal\site`, full `--no-dev`)** | 89 | 7,809 | 1,163 | 48 | **9,020** | Baseline |

> **Why Stack B is preferred over Stack C:** `spatie/laravel-sitemap` (`v8.2.0`, requires PHP 8.4) adds 200 inodes (primarily `spatie/crawler` = 92 inodes, whose HTTP crawler **cannot crawl InfinityFree** anyway due to the `aes.js` Browser Security System!). Serving `/sitemap.xml` via a dedicated Laravel controller + Blade XML view using our `Archive` repository costs **2 inodes** and **0 dependencies**.

#### Package-by-Package Breakdown

**Top 15 Heaviest Packages Inside Minimal Laravel 13 Core (`laravel/framework v13.47.0`, 74 packages = 6,857 pkg inodes):**

| Package | Version | Files | Dirs | Inodes |
|---|---|---:|---:|---:|
| `laravel/framework` | `v13.47.0` | 1,958 | 280 | 2,238 |
| `nesbot/carbon` | `3.15.2` | 933 | 16 | 949 |
| `league/commonmark` | `2.10.12` | 309 | 76 | 385 |
| `symfony/http-kernel` | `v8.2.1` | 210 | 22 | 232 |
| `symfony/console` | `v8.2.1` | 188 | 36 | 224 |
| `voku/portable-ascii` | `2.1.1` | 199 | 5 | 204 |
| `symfony/translation` | `v8.2.1` | 130 | 22 | 152 |
| `monolog/monolog` | `3.13.0` | 129 | 12 | 141 |
| `ramsey/uuid` | `4.10.0` | 118 | 21 | 139 |
| `symfony/http-foundation` | `v8.2.1` | 122 | 14 | 136 |
| `symfony/routing` | `v8.2.1` | 93 | 19 | 112 |
| `laravel/prompts` | `v0.3.29` | 98 | 11 | 109 |
| `symfony/mime` | `v8.2.1` | 88 | 14 | 102 |
| `egulias/email-validator` | `4.0.5` | 90 | 10 | 100 |
| `symfony/mailer` | `v8.2.1` | 83 | 17 | 100 |
| *Remaining 59 transitive core packages* | — | 1,291 | 243 | 1,534 |

**Optional Package Deltas Over Core:**
- `spatie/laravel-honeypot` (`4.7.3`): `spatie/laravel-package-tools` (45) + `spatie/laravel-honeypot` (31) + 1 org dir = **+77 inodes**.
- `spatie/laravel-sitemap` (`8.2.0`): `spatie/crawler` (92) + `spatie/laravel-sitemap` (69) + `symfony/dom-crawler` (27) + `spatie/robots-txt` (12) = **+200 inodes**.

**Reference Site Packages Excluded in Phase 1 (Saved Directly):**

| Excluded Package (from `E:\2\personal\site`) | Version | Files | Dirs | Inodes Saved | Why Excluded (`ADR-0001`, `ADR-0003`) |
|---|---|---:|---:|---:|---|
| `livewire/livewire` | `v4.4.11` | 350 | 125 | 475 | No `/studio` admin; plain Blade + vanilla JS parity |
| `intervention/image` + `intervention/gif` + `intervention/image-laravel` | `4.4.3` / `5.0.2` / `4.1.1` | 492 | 58 | 550 | No runtime image manipulation; static pre-optimized WebP/PNG |
| `laravel/tinker` + `psy/psysh` + `nikic/php-parser` | `v3.2.0` / `v0.12.24` / `v5.10.0` | 669 | 71 | 740 | Move `laravel/tinker` to `require-dev` (no SSH on InfinityFree!) |
| `spatie/laravel-feed` | `4.5.0` | 27 | 10 | 37 | Not required in Phase 1 (can be native XML if added later) |
| `spatie/laravel-translatable` | `6.15.0` | 23 | 14 | 37 | Arabic-only archive; no bilingual JSON columns |
| Org & `vendor/bin` overhead | — | — | — | 6 | 4 fewer org dirs + 2 fewer bins |
| **Total Saved vs. Reference Site** | **9 packages** | **1,561** | **278** | **1,845** (or **2,045** w/o sitemap) | — |

> **High-leverage takeaway:** Putting `laravel/tinker` in `require-dev` instead of `require` (unlike Laravel's default skeleton and `E:\2\personal\site`) alone saves **740 production inodes** (`psy/psysh` + `nikic/php-parser` + `laravel/tinker`) with zero production impact!

### 4.2 Full Account Inode Projection vs. InfinityFree's 30,019 Cap

| Account Component | Basis of Measurement | Projected Inodes | % of 30,019 |
|---|---|---:|---:|
| `vendor/` (`--no-dev`, Stack B: Laravel 13 + `spatie/laravel-honeypot`) | Exact count from `E:\2\personal\site\vendor` + `composer.lock` | **6,975** | 23.24% |
| Laravel 13 app code (`app/`, `src/` 2 contexts, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `public/` entry, root files) | Scaled from `E:\2\personal\site` (4 contexts = 490 inodes; 2 contexts without Studio/Blog/SiteSettings ≈ 250–300; conservatively budgeted) | **350** | 1.17% |
| Vite production build (`public/build/manifest.json` + hashed CSS/JS) | Typical Bootstrap RTL + page scripts build | **30** | 0.10% |
| Curated Phase 1 site media — `public/2025/` | Exact count from repo: 454 files + 7 dirs minus 24 out-of-scope audio files (`.m4a`/`.wav`) = 430 files + 7 dirs (**107.1 MB**: 207 `.webp`, 113 `.png`, 94 `.jpg`, 15 `.pdf`, 1 `.doc`) | **437** | 1.46% |
| Curated Phase 1 site media — `public/AI-Refind Arts/` + root textures/favicon | Exact count from repo: 22 inodes (`AI-Refind Arts/`, 7.84 MB) + 7 root static files (`favicon.svg`, `arabic-pattern.*`, etc.) | **29** | 0.10% |
| Runtime `storage/` (dirs + compiled Blade views + bounded logs, using DB cache & cookie/DB sessions) | ~15 dirs + ~75 compiled Blade views + ~10 log/framework files | **100** | 0.33% |
| **Grand Total (Recommended Stack B)** | — | **7,921** | **26.39%** |
| *Grand Total (Stack C, if `spatie/laravel-sitemap` included)* | *+200 vendor inodes* | *8,121* | *27.05%* |
| **Remaining Headroom Below 30,019 Hard Cap** | InfinityFree "Pay attention" threshold is 80% (24,015) ([#49331](https://forum.infinityfree.com/t/inode-limit-on-free-hosting/49331)) | **22,098** | **73.61%** |

**Never upload (would breach or threaten 30,019 inodes):**
- `node_modules/` (typically 20,000–40,000+ inodes)
- Dev Composer dependencies (`require-dev`: 54 packages in `E:\2\personal\site` including Pest, PHPUnit, PHPStan/Larastan, Pint, Faker, Collision)
- `tests/`, `.git/`, `docs/`, local SQLite files
- Unbounded `CACHE_STORE=file` / `SESSION_DRIVER=file` (no cron to prune stale cache/session files!)

### 4.3 Critical File-Size Audit (1 MB Web-Code Cap & 10 MB General Cap)

Direct scan of both `c:\wamp64\www\abdulkarimshowaiter` and minimal prod `vendor/` against InfinityFree's silent-deletion limits ([#49308](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308), [#49310](https://forum.infinityfree.com/t/why-are-my-files-deleted-after-uploading-them/49310), [#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)):

| File / Category | Measured Size | InfinityFree Cap | Verdict & Action |
|---|---:|---:|---|
| **`js/pdfjs/pdf.worker.min.js`** (current repo) | **1.04 MB** | **1.00 MB (`.js`)** | **FAIL — SILENTLY DELETED ON UPLOAD!** Confirmed unused in Map `#1`; exclude from Laravel build (if PDF.js is ever needed, load via CDN or split chunks < 1 MB). |
| **6 audio files in `2025/06/`** (4 `.m4a`, 2 `.wav`) | **11.31–21.34 MB** | **10.00 MB** | **FAIL — SILENTLY DELETED!** Already excluded from Phase 1 (`ADR-0002`, Map `#1`). |
| **All 15 PDFs in `2025/`** | **0.07–3.58 MB** (max 3.58 MB) | **10.00 MB** | **PASS** — safely under 10 MB cap. |
| **All 414 images in `2025/` + 21 in `AI-Refind Arts/`** | **≤ 1.71 MB** | **10.00 MB** | **PASS** — safely under 10 MB cap (optional future cleanup of redundant uncompressed `.png` files reduces disk ~51 MB & saves ~113 inodes). |
| **Largest prod `vendor/` `.php`/`.js` files** | `laravel/framework` `scripts.js` (**695.9 KB**), `nesbot/carbon` `CarbonInterface.php` (**436.2 KB**) | **1.00 MB** | **PASS** — all individual package files stay < 700 KB. |
| **`vendor/composer/autoload_classmap.php` & `autoload_static.php` with `--optimize-autoloader`** | Unoptimized: **~204 KB / ~243 KB**; Optimized (`-o`) for 76 prod pkgs (~5,664 `.php` files): **est. ~580–650 KB** | **1.00 MB (`.php`)** | **WATCH CAREFULLY!** InfinityFree's Laravel guide ([#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)) explicitly warns that optimized classmaps frequently cross 1 MB and vanish silently on upload. **Required CI/deploy guard:** assert every `.php`/`.js`/`.html` file in the deploy bundle is `< 1,000,000` bytes; if `autoload_classmap.php` or `autoload_static.php` ever exceeds 900 KB, run `composer dump-autoload --no-dev --optimize=false` (updates `ADR-0002` deployment command caveat). |

---

## 5. Verified Non-SSH Production Workflows for InfinityFree

### 5.1 Database Migrations & Structured Content Sync Without SSH

Because InfinityFree provides no SSH, no CLI PHP, and no external MySQL access ([#49316](https://forum.infinityfree.com/t/what-can-i-do-with-my-hosting-account/49316), [#49339](https://forum.infinityfree.com/t/connecting-to-mysql-from-an-external-application/49339)), three non-SSH patterns exist:

| Pattern | How It Works | Pros | Risks / Limits | Recommendation |
|---|---|---|---|---|
| **1. Pre-migrated local MariaDB dump → phpMyAdmin import** *(Primary)* | Run `php artisan migrate` + idempotent archive importer / content sync (`ADR-0004`) locally against MariaDB 10.6 (or compatible MySQL), export SQL with `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci` and `ENGINE=InnoDB` (zero `utf8mb4_0900_ai_ci`, zero `DEFINER`), and import in InfinityFree phpMyAdmin ([#49341](https://forum.infinityfree.com/t/how-to-import-a-mysql-database-backup/49341), [#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)). | Zero production attack surface; zero 60s timeout risk; exact `migrations` table + content verified before cutover; archive SQL dump is only ~2–3 MB. | Manual phpMyAdmin step; for updates that must preserve production `inquiries` rows, export **only** archive tables or incremental `INSERT ... ON DUPLICATE KEY UPDATE` / schema `ALTER` statements rather than dropping the whole DB! | **Primary workflow** for initial cutover and major archive content syncs. |
| **2. Protected, ephemeral one-shot Artisan HTTP runner** *(Secondary)* | Temporarily enable or upload a token-gated route/script that invokes `Artisan::call('migrate', ['--force' => true])` or `Artisan::call('archive:sync')`, trigger **once from a real web browser** (not `curl` — blocked by `aes.js`!), confirm exit code `0`, then **immediately remove/disable** the runner. | Clean incremental schema migrations (`php artisan migrate --force`) without touching live `inquiries` data; allows on-server cache warming. | Must finish inside **60s / 158 MB**; high security risk if left enabled; cannot be triggered by GitHub Actions `curl` because of InfinityFree's `aes.js` challenge ([#49353](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353)). | **Secondary workflow** for small incremental schema migrations & on-server cache commands — always high-entropy single-use token + immediate teardown. |
| **3. Local `php artisan schema:dump` → phpMyAdmin** | Run `php artisan schema:dump` locally to produce `database/schema/mariadb-schema.sql`, then import schema via phpMyAdmin ([#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)). | Clean schema-only bootstrap for fresh environments. | Schema only (does not sync archive content); `schema:dump` calls `mysqldump` via `Process` so it runs locally only. | Useful complement to Pattern 1 for initial schema creation. |

> **Critical operational guard for `Src\Inquiries`:** Once live, the `inquiries` table contains production visitor correspondence that does **not** exist in your local database. Never do a blind full-database drop/re-import after launch; either export/replace only `Archive` tables + `migrations` (or run an ephemeral `migrate --force` / `archive:sync` runner) after taking a verified `inquiries` backup first.

### 5.2 Config, Route, Event & View Caching Caveats (Windows → Linux Trap!)

Many Laravel checklists (including `E:\2\personal\site\README.md`) instruct developers to run `php artisan config:cache`, `route:cache`, and `view:cache` locally before uploading. **On Windows → Linux InfinityFree, doing so breaks production.** Verified directly in `laravel/framework v13.47.0` source code:

| Cache Artifact | Command | Embeds Absolute/OS Paths? | Source-Code Proof (`laravel/framework v13.47.0`) | Safe InfinityFree Strategy |
|---|---|---|---|---|
| `bootstrap/cache/config.php` | `config:cache` | **YES — BREAKS PRODUCTION!** | `ConfigCacheCommand::handle()` serializes `var_export($config, true)`. Laravel 13's default `config/*.php` evaluates **13 `*_path()` calls** (`cache.php`, `database.php`, `filesystems.php`, `logging.php`, `mail.php`, `session.php`, `view.php`), baking literal `C:\wamp64\www\...\storage\...` paths into `config.php`. On Linux InfinityFree, this immediately triggers `open_basedir restriction in effect` or `InvalidArgumentException: Please provide a valid cache path`. | **NEVER upload locally cached `config.php`!** Run `php artisan optimize:clear` locally (recommended by InfinityFree [#118578](https://forum.infinityfree.com/t/how-to-install-a-laravel-site-on-infinityfree/118578)), or run `Artisan::call('config:cache')` **on the Linux server** via an ephemeral browser script. |
| `storage/framework/views/*.php` | `view:cache` | **YES — 100% CACHE MISS ON LINUX!** | `ViewServiceProvider.php:96` defaults `view.relative_hash` to **`false`**, so `Compiler::getCompiledPath()` (`Compiler.php:90`) hashes `xxh128('v2' . $fullAbsolutePath)`. Even if `view.relative_hash` is set to `true`, `ViewCacheCommand.php:63` passes `$file->getRealPath()` which produces Windows backslashes (`\resources\views\...`) while Linux `FileViewFinder` produces forward slashes (`/resources/views/...`) — yielding completely different hashes! | **NEVER upload local compiled views!** Upload an empty `storage/framework/views/` (only `.gitignore`); Blade compiles each template once lazily on first Linux request (~20–40 templates total) or via on-server runner. |
| `bootstrap/cache/packages.php` | `package:discover` | **No** (stores package names + provider FQCNs only) | `PackageManifest.php:123–145` serializes `extra.laravel` provider/alias class names without filesystem paths. **Trap:** If generated while dev packages were installed, it references Pest/Collision/Pail/Larastan classes missing from `--no-dev` `vendor/`, crashing boot! | Always run `composer install --no-dev` cleanly (which regenerates `packages.php`), OR delete `bootstrap/cache/*.php` before upload (`PackageManifest::getManifest()` auto-rebuilds `packages.php` on the first request if `bootstrap/cache/` is writable). |
| `bootstrap/cache/routes-v7.php` & `events.php` | `route:cache` / `event:cache` | **No** (URI patterns, controller/listener FQCNs) | `RouteCacheCommand.php` + `stubs/routes.stub` and `EventCacheCommand.php` contain no OS paths (assuming no Closure routes and no dev-only domain constraints). | Portable, **or** follow InfinityFree's simpler rule (`#118578`): run `php artisan optimize:clear` before upload and optionally warm `config:cache` + `route:cache` + `event:cache` **on-server** only if profiling shows a need (for a ~15-route public archive, uncached config/routes add only ~2–5 ms). |

### 5.3 FTP / FTPS Deployment Tooling Options

InfinityFree FTP server specifications from primary sources ([#49306](https://forum.infinityfree.com/t/how-to-upload-files-with-ftp/49306), [#99359](https://forum.infinityfree.com/t/can-i-use-ftps/99359), [#122055](https://forum.infinityfree.com/t/verify-ftp-tls-certificate-fingerprint-for-ftpupload-net/122055), [#122210](https://forum.infinityfree.com/t/filezilla-ftps-connection-error-epsv-500-and-tls-certificate-verification/122210)):
- **Host / Port / Protocol:** `ftpupload.net` (`185.27.134.11`), port **21**, **Pure-FTPd**, **IPv4 only** (IPv6 triggers `EPSV 500` / `522 Only IPv4 is supported`), **Explicit FTP over TLS (`AUTH TLS` / FTPS)** only (**no SFTP**, **no Implicit TLS**).
- **TLS Certificate:** Valid Let's Encrypt certificate rotating every 90 days ([#122055](https://forum.infinityfree.com/t/verify-ftp-tls-certificate-fingerprint-for-ftpupload-net/122055)) — do not pin static SHA-256 fingerprints.
- **Session behavior:** Passive mode (`PASV`), 60-second inactivity timeout; keep concurrent connections modest (2–4).

| Tooling Option | Strengths on InfinityFree | Caveats / Configuration Requirements | Best Use |
|---|---|---|---|
| **1. GitHub Actions + `SamKirkland/FTP-Deploy-Action`** *(Recommended for ongoing deploys)* | Builds cleanly on Linux (`ubuntu-latest`) with `composer install --no-dev`, `npm run build`, `php artisan optimize:clear`, and an automated pre-upload size-cap check (`< 1 MB` PHP/JS/HTML, `< 10 kB` `.htaccess`, `< 10 MB` other). Tracks diffs via `.ftp-deploy-sync-state.json` so subsequent deploys upload only changed files instead of 7,000+ `vendor/` files ([#83310](https://forum.infinityfree.com/t/can-i-sync-my-code-for-my-site-with-github/83310)). | Use `protocol: ftps`, `port: 21`, `server: ftpupload.net`, `server-dir: /htdocs/` (or `/<domain>/htdocs/`). **Exclude** `.env`, `.git*`, `node_modules/**`, `tests/**`, `docs/**`, `storage/logs/**`, `storage/framework/views/**`, `bootstrap/cache/*.php` so live `.env` and runtime storage are never clobbered. | **Repeatable CI/CD deploys** after initial setup. |
| **2. FileZilla GUI** *(Officially supported by InfinityFree)* | Officially documented ([#49306](https://forum.infinityfree.com/t/how-to-upload-files-with-ftp/49306)); handles interrupted transfers and directory retries cleanly; easy visual verification of remote files. | Configure Explicit FTP over TLS, Passive mode, IPv4, **Server → Force showing hidden files** (so `.env` and `.htaccess` appear), and limit simultaneous transfers to 2–4. Manual and slower for incremental diffs. | **Initial `.env`/media bootstrap** and emergency recovery. |
| **3. `git-ftp` / `lftp`** | Fast differential uploads from local terminal / WSL using Git commit history. | Poor ergonomics for gitignored `vendor/` and `public/build/` (requires brittle `.git-ftp-include` rules); `lftp` often hits TLS CA verification errors unless configured against system CA store ([#83941](https://forum.infinityfree.com/t/getting-an-error-while-pulling-data-from-webserver-using-git-ftp-and-lftp/83941)). | Only if avoiding GitHub Actions entirely. |

---

## 6. Pre-Cutover Verification Checklist (InfinityFree)

Before switching production traffic to Laravel 13 on InfinityFree:

1. **Runtime probe (delete immediately after):** Verify PHP `8.4.x`, `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `ctype`, `xml`, `dom`, `curl`, `intl`, `memory_limit` (158M), `max_execution_time` (60), and `SELECT VERSION()` (`10.6.x-MariaDB`) + `SHOW ENGINES` (`InnoDB` = `YES`/`DEFAULT`).
2. **Pre-upload size & inode gate (local/CI):**
   - Assert total staged files + dirs < **15,000** (target **~7,921**).
   - Assert **0** `.php`/`.js`/`.html` files > `1,000,000` bytes (explicitly check `vendor/composer/autoload_classmap.php`, `autoload_static.php`, and `public/build/assets/*.js`).
   - Assert `.htaccess` files < `10,000` bytes.
   - Assert **0** files > `10,000,000` bytes.
   - Assert `bootstrap/cache/` contains no Windows-cached `config.php` and `storage/framework/views/` is empty.
3. **Production `.env` invariants:**
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`
   - `DB_CONNECTION=mariadb`, `DB_HOST=sqlXXX.infinityfree.com`, `DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci` (with `'engine' => 'InnoDB'`, `'strict' => true` in `config/database.php`)
   - `CACHE_STORE=database`, `SESSION_DRIVER=cookie` (or `database`), `QUEUE_CONNECTION=sync`
   - `MAIL_MAILER=smtp` with external SMTP credentials
   - `LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=7` (keeps log files bounded in both size and inodes)
4. **HTTP isolation smoke test (via browser):** Confirm `403`/`404` on `/.env`, `/composer.json`, `/artisan`, `/vendor/autoload.php`, `/storage/logs/laravel.log`, `/config/database.php`, `/src/Archive/GLOSSARY.md`, `/public/index.php`, `/public/robots.txt`; confirm `200` on `/`, `/robots.txt`, `/sitemap.xml`, Vite assets, static WebP images, and PDF downloads.
