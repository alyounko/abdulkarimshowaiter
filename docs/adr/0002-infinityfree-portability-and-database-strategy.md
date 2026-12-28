# InfinityFree-Compatible Hosting and Dual-Engine Database Portability

Phase 1 explicitly targets compatibility with InfinityFree shared hosting (PHP 8.4, locked `htdocs/` document root with `open_basedir`, 30,019 inode cap, 10 MB per-file limit, FTP-only deployment without SSH or persistent queue workers) by keeping Composer production dependencies lean, using database-backed cache and sessions, avoiding background queue daemons, and keeping schema migrations portable between SQLite (local development and tests) and MySQL (production on InfinityFree).

## Considered Options

- **Require a VPS or Laravel PaaS before migrating**: Rejected for Phase 1 so the architectural refactoring is not blocked on paid hosting migration, while Clean Architecture adapters preserve zero-code-change portability to a VPS later.
- **Use SQLite in production on InfinityFree**: Rejected as the default production recommendation because InfinityFree advises MySQL over SQLite to avoid WAL/lock issues, file-size limits, and inode overhead on shared storage.

## Consequences

- Production deployments must run `composer install --no-dev --optimize-autoloader` and `npm run build` locally before upload and keep total account inodes well under 30,019.
- All queries, migrations, and Arabic search adapters must avoid engine-specific features that cannot be cleanly adapted across SQLite and MySQL.
- Audio recordings exceeding 10 MB (`قصائد مسجلة`) remain excluded from Phase 1 production hosting.
