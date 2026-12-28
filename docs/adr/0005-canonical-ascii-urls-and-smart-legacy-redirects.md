# Canonical English ASCII URLs and Smart Legacy Redirect Resolver

All canonical public routes use lowercase English ASCII paths and semantic transliterated slugs (for example `/books`, `/diwans`, `/publications/{slug}/read`, `/articles/{slug}`, `/essays/{slug}`, and `/poems/{letter}`), while a single deterministic legacy redirect resolver maps every historical WordPress and raw-PHP URL (`index.php`, `page.php?slug=...`, `pdf-reader.php`, `download.php`, and bare legacy paths) to its canonical destination via `301 Moved Permanently` (and returns `404` for unknown slugs).

## Considered Options

- **Arabic UTF-8 canonical URLs (`/الكتب`, `/المقالات/{arabic}`)**: Rejected because shared URLs expand into long percent-encoded strings in messaging and social apps and add rewrite friction on Apache/InfinityFree.
- **Keep legacy WordPress slugs (`articles25-2`, `poems10-2`, `%d8%a8%d8%b0%d8%a9-...`) as canonical**: Rejected because they leak WordPress duplication suffixes, percent-encoding bugs, and a spelling typo (`بذة-عن-الفنان`) into permanent public URLs.

## Consequences

- PDF reading and downloading operate exclusively by registered `Publication` slug, eliminating filesystem path-traversal surface and inferring the reader back-link from `Book` vs. `Diwan`.
- The legacy redirect resolver normalizes up to 2× `rawurldecode`, case differences, `_`/`-` variants, `-2` suffixes, and explicit typo/leaked-attachment aliases in one module.
- `?view=mobile|desktop|natural` is handled by middleware across public GET routes and excluded from `<link rel="canonical">` tags.
