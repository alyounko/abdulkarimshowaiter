# Linux-Built FTPS Deploys with phpMyAdmin SQL Imports

Production deploys are built on Linux CI (`composer install --no-dev`, Vite build, `optimize:clear`), gated on size and inode limits, and uploaded over Explicit FTPS to InfinityFree. Database changes are produced locally (migrate, import, sync), exported as `utf8mb4_unicode_ci` / InnoDB SQL, and imported through phpMyAdmin without ever overwriting live `inquiries` rows.

## Considered Options

- **Artisan or curl-triggered deploy hooks from CI**: Rejected because InfinityFree's browser challenge blocks non-browser HTTP clients and there is no SSH.
- **Uploading locally built Windows caches**: Rejected because cached config and compiled views embed Windows paths that break on Linux.

## Consequences

- Deploy gate fails the bundle if any `.php`/`.js`/`.html` file exceeds 1,000,000 bytes, any `.htaccess` exceeds 10 kB, any file exceeds 10 MB, or total inodes exceed 15,000.
- Cutover requires a full backup of the live raw-PHP site first, plus a post-cutover browser smoke test and an FTP restore path for rollback.
