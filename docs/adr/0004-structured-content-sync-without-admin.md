# Structured Content Sync Without an Admin Dashboard

Because Phase 1 has no admin UI, all legacy data from `database.sqlite`, hardcoded PHP templates, and local media folders will be normalized once via an idempotent Artisan import command into structured domain tables, and ongoing pre-admin content additions will flow through versioned structured content files synced via Artisan commands rather than direct SQLite edits or hardcoded Blade arrays.

## Considered Options

- **Keep raw WordPress HTML blobs and hardcoded PHP arrays**: Rejected because runtime `DOMXPath` scraping, chained regexes, and multi-file manual edits for every new item are the primary maintenance bottleneck motivating this refactor.
- **Build an admin panel immediately**: Explicitly ruled out of scope for Phase 1.

## Consequences

- Adding a new `Article`, `Book`, `Diwan`, `Artwork`, `AI Portrait`, or `Interview` is repeatable, version-controlled, and testable before any admin interface exists.
- The legacy importer becomes a testable seam proving 100% data preservation during cutover.
