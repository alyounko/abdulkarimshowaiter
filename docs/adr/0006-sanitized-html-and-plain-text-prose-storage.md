# Sanitized Semantic HTML and Extracted Plain Text for Archive Prose

`Article`, `Editorial Essay`, `Poetry Letter`, and `Privacy Policy` bodies are stored in the database as one-time DOM-sanitized semantic HTML alongside an extracted `plain_text` column for Arabic search, while future hand-authored files in `content/` may be written in Markdown with YAML frontmatter and compiled into sanitized HTML and `plain_text` during `php artisan archive:sync`.

## Considered Options

- **Store raw Markdown only (matching `E:\2\personal\site`)**: Rejected for legacy migration because the 26 `Poetry Letters` contain 1,487 `<pre class="wp-block-verse">` Arabic hemistich blocks (`**` separators) and centered poem titles/signatures whose exact RTL layout would be fragile to round-trip through Markdown.
- **Keep raw WordPress HTML and clean with regexes at runtime**: Rejected because legacy pages contain 36,848 `<strong>` tags nested up to 85 levels deep and runtime regexes in `includes/functions.php` are slow and buggy.

## Consequences

- Public pages render pre-cleaned semantic HTML directly with zero runtime DOM/regex transformations.
- Search indexes and queries clean `plain_text` rather than raw HTML markup.
- New authored essays and articles still enjoy ergonomic Markdown authoring inside versioned `content/` files.
