# Five Deep Modules, Portable Arabic Search, and Cookie Sessions

Phase 1 is built around five deep modules (`ArchiveCatalog`, `ArchiveSearch`, `LegacyRedirectResolver`, `ArchiveContentSync` in the Archive context, and `SubmitInquiry` in the Inquiries context) with framework-free Domain and Application layers enforced by Pest architecture tests. Arabic search uses a `normalized_search_text` column computed at sync time and portable token matching that behaves identically on SQLite and MariaDB 10.6; production uses `CACHE_STORE=database` and `SESSION_DRIVER=cookie`.

## Considered Options

- **MariaDB InnoDB FULLTEXT for Arabic search**: Rejected because the minimum token size of 3 cannot be changed on InfinityFree and would drop short Arabic words such as `إب` and `أم`; it also differs from SQLite behaviour.
- **Database sessions**: Rejected for Phase 1 because the public site has no authentication, and cookie sessions cost 0 inodes and 0 database writes per page view under the 4-connection cap.
- **One repository class per entity (shallow modules)**: Rejected in favour of a single read interface returning typed view DTOs, so callers and tests cross one seam.

## Consequences

- Search behaviour is identical between local tests (SQLite) and production (MariaDB).
- Inquiries are protected by a honeypot, a rate limit of 5 submissions per 10 minutes per IP, database persistence, and best-effort synchronous SMTP notification that never fails a saved inquiry.
