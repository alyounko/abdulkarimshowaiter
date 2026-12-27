# Legacy `database.sqlite`, HTML, Slugs, Internal Links, and Media Inventory Audit

- **Ticket**: Issue #2 (`alyounko/abdulkarimshowaiter`)
- **Audit Scope**: `database.sqlite`, `2025/`, `AI-Refind Arts/`, root media assets, `includes/functions.php`, `index.php`, `page.php`, `api.php`, `search.php`, `download.php`, `pdf-reader.php`, `templates/**/*.php`, `css/*.css`, `js/*.js`, `.htaccess`
- **Primary Sources**: Direct inspection of `database.sqlite` (289 rows), filesystem metadata/MD5/image dimensions (`483` media/stray files + unused static assets), and legacy PHP/CSS/JS source at `HEAD` (`7f75b0e`)
- **Domain Language**: Mapped to [`src/Archive/GLOSSARY.md`](../../src/Archive/GLOSSARY.md) and [`src/Inquiries/GLOSSARY.md`](../../src/Inquiries/GLOSSARY.md), constrained by ADRs [`0001`](../adr/0001-two-context-laravel-architecture-without-admin.md)–[`0004`](../adr/0004-structured-content-sync-without-admin.md)

---

## Executive Summary

1. **Row Taxonomy (`database.sqlite`)**: All **289 rows** live in a single unindexed table `content` — **72** `page`/`publish` rows, **1** `page`/`draft` row (`post_id=1210`, `قصائد مسجلة`, `slug=NULL`), **214** `attachment`/`inherit` rows, and **2** manually inserted `attachment`/`publish` rows (`post_id=1276..1277`, `artwork-76`/`artwork-77`, which leak into `search.php` as blank pages).
2. **Critical Data & Routing Bugs Uncovered**:
   - **Article hijacked as Poetry Letter #27**: `templates/hubs/poems.php` filters `title LIKE '%حرف%'`, accidentally pulling **Article** `articles16` (`post_id=432`, `الحرف_الجديد`) into the **Poetry Anthology** grid as letter #27 (`الجديد`), while **2 real Arabic letters are missing** (`ث` and `ي` — only 26 letters exist) and **7 letter groups sort out of alphabetical order** under `ORDER BY post_id ASC`.
   - **4 of 5 Editorial Essays have zero inbound links** and **one has a slug typo**: `post_id=1194` (`title=نبذة-عن-الفنان`) stores slug `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86` (`بذة-عن-الفنان`, missing leading `ن`). All 5 store lowercase percent-encoded ASCII in `slug`, requiring double-encoding (`%25d8%25...`) on `page.php?slug=...`. Only `مقدمة-المختارات` (`post_id=1200`) is linked in DB — inside `poems` (`post_id=222`) via typo domain `http://abdulkarymalshowaiter.com/مقدمة-المختارات/` — and `templates/hubs/poems.php` ignores that HTML completely.
   - **Interview titles shifted off-by-one in `templates/hubs/interviews.php`**: Compared against DB `interviews` (`post_id=199`), Video #4 (`R4omI4bdb0U`, stored in DB with trailing Arabic `ر` typo) dropped its DB heading `مقابلة الأديب الطبيب الشاعر عبد الكريم الشويطر(3)` and inherited Video #5's title (`مقابلة عن الغبار للطبيب عبد الكريم الشويطر`), while Video #5 (`PwmfcpRjaa0`) received a mismatched title.
   - **`art-works` HTML vs `post_parent=25` split**: `templates/hubs/art_works.php` displays 77 `post_parent=25` attachments (including 2 `440×585` WebP rows matching the `AI-Refind Arts/3..23.png` portrait series) while ignoring **31 edited/cropped paintings** embedded in `art-works` HTML (`post_id=25`, 47 total images; only 16 overlap with `post_parent=25`).
   - **Media & Hosting Gaps**: All `207` images in `2025/` and `3` in root have 100% WebP pairing, while **`AI-Refind Arts/` has 21 PNGs and 0 WebPs** (causing `picture()` to emit 21 broken `.webp` `<source>` URLs). **6 audio files** exceed 10 MiB (**7** exceed 10,000,000 decimal bytes), confirming ADR 0002 exclusion. **49 disk files (11.46 MB)** are completely orphaned (48 duplicate/unused images in `2025/01/` + stray 104-byte root file `وذو`), alongside **1.35 MB** of unreferenced `js/pdfjs/` and `css/pdf-reader*`.
   - **Legacy HTML cleaner bugs (`includes/functions.php`)**: `fix_images_to_picture()` omits the closing `</picture>` tag; `fix_content_buttons()` fails to strip `.wp-block-buttons` on all 26 `Poetry Letters` (because of `style="..."` after `class="..."`) and its `.article-author` regex (`[^<]*`) matches **0 of 30 Articles**; 51 pages suffer severe WordPress nested `<strong>` bloat (**36,848** total `<strong>` tags, peaking at **85 levels deep** in `poems5`).

---

## 1. Full Classification of `database.sqlite` (289 Rows)

### 1.1 Schema & Row-Type Summary

`database.sqlite` (`2,469,888` bytes) contains a single table `content` with **no secondary indexes**:

```sql
CREATE TABLE content (
    id INTEGER PRIMARY KEY,
    post_id INTEGER,
    title TEXT,
    slug TEXT,
    author TEXT,
    content TEXT,
    excerpt TEXT,
    published_date TEXT,
    post_type TEXT,
    status TEXT,
    attachment_url TEXT,
    post_parent INTEGER,
    menu_order INTEGER
)
```

| `post_type` | `status` | Row Count | Notes |
|---|---|---:|---|
| `page` | `publish` | **72** | 71 imported from WordPress (`author='kuramamohamed80'`, `menu_order=0`) + 1 manually inserted (`id=324, post_id=1278, slug='ai-portraits'`, `author=NULL, menu_order=NULL, published_date=NULL, content=''`) |
| `page` | `draft` | **1** | `id=255, post_id=1210, slug=NULL, title='قصائد مسجلة'` (unpublished audio recordings page) |
| `attachment` | `inherit` | **214** | WordPress media library exports; all 214 have `https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/...` URLs; all 214 exist locally on disk |
| `attachment` | `publish` | **2** | Manually inserted in commit `b619511` (`id=322..323, post_id=1276..1277, slug='artwork-76'/'artwork-77'`, `author=NULL, menu_order=NULL, post_parent=25`, local relative `attachment_url='2025/01/1.webp'` & `'2025/01/2.webp'`) |
| **Total** | | **289** | Every row has `excerpt = NULL` or `''` (`LENGTH(excerpt) = 0` for all 289 rows) |

### 1.2 Classification of All 72 Published + 1 Draft `page` Rows Mapped to Glossary Terms

| Glossary Term / Role | Count | `post_id`s & Slugs | Importer Destination |
|---|---:|---|---|
| **Author Profile** | 1 | `post_id=1` (`about`) | Single `Author Profile` record (merge bio text from `templates/hubs/about.php` + DB `post_id=1`, plus curated quotes from `index.php`) |
| **Privacy Policy** | 1 | `post_id=195` (`privacy-policy`) | Single `Privacy Policy` record (clean HTML from `post_id=195`) |
| **Book** (embedded in `books` hub) | 1 row → **3 Books** | `post_id=186` (`books`) | Extract 3 structured `Book` records (`Publication` type = `book`) from `.wp-block-column` nodes |
| **Diwan** (embedded in `dawawin` hub) | 1 row → **5 Diwans** | `post_id=172` (`dawawin`) | Extract 5 structured `Diwan` records (`Publication` type = `diwan`) from `.wp-block-column` nodes |
| **Article** | 30 | `post_id=396..465, 579` (`articles1`–`articles30`, incl. `articles24-2`, `articles25-2`) | 30 structured `Article` records; cross-reference richer display titles from `articles` (`post_id=468`) |
| **Editorial Essay** | 5 | `post_id=1060, 1185, 1194, 1200, 1275` (all 5 percent-encoded Arabic slugs) | 5 structured `Editorial Essay` records (preserve legacy encoded + decoded slugs + `بذة`/`نبذة` alias) |
| **Poetry Anthology** (hub) | 1 | `post_id=222` (`poems`) | Hub route + link to `مقدمة-المختارات` (`Editorial Essay` `post_id=1200`) |
| **Poetry Letter** | 26 | `post_id=263..373` (`poems1`–`poems26`, incl. 6 `-2` suffixed slugs) | 26 structured `Poetry Letter` records ordered by canonical Arabic alphabet (NOT `post_id`), preserving legacy slugs |
| **Gallery — Artworks** (hub) | 1 | `post_id=25` (`art-works`) | Hub route; reconcile 77 `post_parent=25` attachments vs 47 curated HTML images (see §6.7) |
| **Gallery — AI Portraits** (hub) | 1 | `post_id=1278` (`ai-portraits`, empty body) | Hub route; 21 **AI Portrait** records sourced from `AI-Refind Arts/3.png..23.png` (and verify `1.png`/`2.png` currently in `art-works`) |
| **Interview** (embedded in `interviews` hub) | 1 row → **8 Interviews** | `post_id=199` (`interviews`) | Extract 8 structured `Interview` records; resolve title shift bug between DB and `templates/hubs/interviews.php` (see §6.6) |
| **Non-domain shell / container pages** | 3 | `post_id=156` (`literature-works`), `post_id=468` (`articles`), `post_id=197` (`contact-us`) | Route hubs / `Inquiries` form page (not imported as `Article` rows; `post_id=468` supplies canonical Article display titles & ordering) |
| **Draft (Excluded from Phase 1)** | 1 | `post_id=1210` (`slug=NULL`, `title=قصائد مسجلة`, `status=draft`) | Excluded from Phase 1 production hosting per ADR 0002 (contains 23 `<audio>` embeds; 6–7 audio files >10 MB) |
| **Total `page` rows** | **73** | 72 `publish` + 1 `draft` | |

#### Complete Inventory of All 73 `page` Rows

<details>
<summary>Expand full 73-row table (id, post_id, status, published_date, bytes, slug, decoded slug, title, Glossary classification)</summary>

| `id` | `post_id` | `status` | `published_date` | `clen` | `slug` | Decoded Slug (if `%`) | `title` | Glossary Classification |
|---:|---:|---|---|---:|---|---|---|---|
| 246 | 1 | publish | 2025-01-26 21:05:12 | 19,276 | `about` | — | `نبذة` | Author Profile |
| 247 | 25 | publish | 2025-01-30 00:14:50 | 47,836 | `art-works` | — | `الأعمال_الفنية` | Gallery (Artworks Hub) |
| 248 | 156 | publish | 2025-02-02 20:25:23 | 9,391 | `literature-works` | — | `الأعمال_الأدبية` | Shell Hub (Literature) |
| 249 | 172 | publish | 2025-02-02 22:49:45 | 12,454 | `dawawin` | — | `الدواوين` | Diwans Hub (5 Diwans) |
| 250 | 186 | publish | 2025-02-03 00:45:50 | 7,735 | `books` | — | `الكتب` | Books Hub (3 Books) |
| 251 | 195 | publish | 2025-02-03 01:14:00 | 6,598 | `privacy-policy` | — | `سياسة_الخصوصية` | Privacy Policy |
| 252 | 197 | publish | 2025-02-03 01:24:20 | 2,188 | `contact-us` | — | `تواصل_معنا` | Inquiries Form Page |
| 253 | 199 | publish | 2025-02-03 01:54:00 | 17,008 | `interviews` | — | `المقابلات` | Interviews Hub (8 Interviews) |
| 254 | 222 | publish | 2025-02-03 21:49:22 | 6,406 | `poems` | — | `مختارات` | Poetry Anthology Hub |
| 256 | 263 | publish | 2025-02-03 23:03:12 | 15,512 | `poems1` | — | `حرف_الألف` | Poetry Letter (#1 أ) |
| 257 | 288 | publish | 2025-02-06 20:18:06 | 85,147 | `poems2` | — | `حرف_الباء` | Poetry Letter (#2 ب) |
| 258 | 290 | publish | 2025-02-06 20:51:55 | 2,463 | `poems3` | — | `حرف_التاء` | Poetry Letter (#3 ت) |
| 259 | 296 | publish | 2025-02-06 21:31:28 | 49,986 | `poems4` | — | `حرف_الجيم` | Poetry Letter (#5 ج) |
| 260 | 298 | publish | 2025-02-06 23:07:34 | 202,950 | `poems5` | — | `حرف_الحاء` | Poetry Letter (#6 ح) |
| 261 | 302 | publish | 2025-02-07 20:14:49 | 63,002 | `poems6` | — | `حرف_الخاء` | Poetry Letter (#7 خ) |
| 262 | 306 | publish | 2025-02-07 22:59:16 | 9,896 | `poems8` | — | `حرف_الذال` | Poetry Letter (#9 ذ) |
| 263 | 309 | publish | 2025-02-07 21:20:39 | 87,073 | `poems7` | — | `حرف_الدال` | Poetry Letter (#8 د) |
| 264 | 313 | publish | 2025-02-07 23:25:10 | 15,519 | `poems10-2` | — | `حرف_الزاي` | Poetry Letter (#11 ز) |
| 265 | 315 | publish | 2025-02-08 00:53:22 | 69,065 | `poems11` | — | `حرف_السين` | Poetry Letter (#12 س) |
| 266 | 318 | publish | 2025-02-08 01:09:07 | 86,114 | `poems9-2` | — | `حرف_الراء` | Poetry Letter (#10 ر) |
| 267 | 323 | publish | 2025-02-08 21:54:53 | 87,702 | `poems12` | — | `حرف_الشين` | Poetry Letter (#13 ش) |
| 268 | 327 | publish | 2025-02-08 22:29:52 | 5,500 | `poems14` | — | `حرف_الضاد` | Poetry Letter (#15 ض) |
| 269 | 330 | publish | 2025-02-08 22:41:08 | 46,050 | `poems13-2` | — | `حرف_الصاد` | Poetry Letter (#14 ص) |
| 270 | 336 | publish | 2025-02-08 22:54:37 | 12,670 | `poems16` | — | `حرف_الظاء` | Poetry Letter (#17 ظ) |
| 271 | 338 | publish | 2025-02-08 23:14:46 | 29,751 | `poems15` | — | `حرف_الطاء` | Poetry Letter (#16 ط) |
| 272 | 340 | publish | 2025-02-10 00:15:32 | 50,857 | `poems17` | — | `حرف_العين` | Poetry Letter (#18 ع) |
| 273 | 342 | publish | 2025-02-10 00:43:35 | 22,022 | `poems19` | — | `حرف_الفاء` | Poetry Letter (#20 ف) |
| 296 | 344 | publish | 2025-02-20 21:21:26 | 14,955 | `poems18-2` | — | `حرف_الغين` | Poetry Letter (#19 غ) |
| 274 | 346 | publish | 2025-02-10 01:53:30 | 46,711 | `poems22` | — | `حرف_اللام` | Poetry Letter (#23 ل) |
| 275 | 348 | publish | 2025-02-10 01:57:30 | 4,554 | `poems21` | — | `حرف_الكاف` | Poetry Letter (#22 ك) |
| 297 | 351 | publish | 2025-02-20 21:43:46 | 77,524 | `poems20-2` | — | `حرف_القاف` | Poetry Letter (#21 ق) |
| 276 | 357 | publish | 2025-02-10 19:52:02 | 117,965 | `poems23` | — | `حرف_الميم` | Poetry Letter (#24 م) |
| 277 | 359 | publish | 2025-02-10 23:35:36 | 148,882 | `poems24` | — | `حرف_النون` | Poetry Letter (#25 ن) |
| 278 | 371 | publish | 2025-02-11 00:32:44 | 25,498 | `poems26` | — | `حرف_الواو` | Poetry Letter (#27 و) |
| 279 | 373 | publish | 2025-02-11 00:48:34 | 26,464 | `poems25-2` | — | `حرف_الهاء` | Poetry Letter (#26 هـ) |
| 280 | 396 | publish | 2025-02-13 19:27:42 | 4,667 | `articles1` | — | `يحيى_الشعيبي` | Article (#01) |
| 281 | 399 | publish | 2025-02-13 19:44:40 | 6,141 | `articles2` | — | `محمد_الربادي` | Article (#02) |
| 282 | 401 | publish | 2025-02-13 20:05:32 | 3,573 | `articles3` | — | `فترة_المراهقة` | Article (#03) |
| 283 | 403 | publish | 2025-02-13 20:20:53 | 3,050 | `articles4` | — | `الفتنة` | Article (#04) |
| 284 | 405 | publish | 2025-02-13 20:24:13 | 2,942 | `articles5` | — | `المسميات` | Article (#05) |
| 285 | 407 | publish | 2025-02-13 20:33:50 | 3,429 | `articles6` | — | `الغنائية_في_الشعر` | Article (#06) |
| 286 | 409 | publish | 2025-02-13 20:44:50 | 3,741 | `articles7` | — | `عقدة_الاختيار` | Article (#07) |
| 287 | 413 | publish | 2025-02-13 20:52:58 | 3,275 | `articles8` | — | `الحلول_والاتحاد` | Article (#08) |
| 288 | 415 | publish | 2025-02-13 21:04:03 | 4,830 | `articles9` | — | `الأصول_الوراثية` | Article (#09) |
| 289 | 418 | publish | 2025-02-13 21:08:04 | 4,127 | `articles10` | — | `حسن_الخلق` | Article (#10) |
| 290 | 420 | publish | 2025-02-13 21:28:29 | 3,715 | `articles11` | — | `أحداث_غزة` | Article (#11) |
| 291 | 423 | publish | 2025-02-13 21:32:10 | 6,054 | `articles12` | — | `الصوفية` | Article (#12) |
| 292 | 426 | publish | 2025-02-13 21:36:23 | 6,839 | `articles13` | — | `ثقافة_الوصول` | Article (#13) |
| 293 | 428 | publish | 2025-02-13 21:42:19 | 6,603 | `articles14` | — | `الأنس_ينفجر` | Article (#14) |
| 294 | 430 | publish | 2025-02-13 21:44:35 | 3,015 | `articles15` | — | `الفيس_بوك` | Article (#15) |
| 295 | 432 | publish | 2025-02-13 21:47:02 | 2,996 | `articles16` | — | `الحرف_الجديد` | Article (#16) |
| 298 | 434 | publish | 2025-02-13 21:50:53 | 3,356 | `articles17` | — | `حرب_شعواء` | Article (#17) |
| 299 | 436 | publish | 2025-02-13 22:01:55 | 2,843 | `articles18` | — | `السلطة_والمال` | Article (#18) |
| 300 | 439 | publish | 2025-02-13 22:11:01 | 6,112 | `articles19` | — | `الغباء_السياسي` | Article (#19) |
| 301 | 441 | publish | 2025-02-13 22:52:43 | 3,346 | `articles20` | — | `الأفكار_الإلحادية` | Article (#20) |
| 302 | 444 | publish | 2025-02-13 23:44:17 | 3,491 | `articles21` | — | `الشعراء_والمبدعين` | Article (#21) |
| 303 | 446 | publish | 2025-02-13 23:48:10 | 6,368 | `articles22` | — | `منهجية_القرآن` | Article (#22) |
| 304 | 448 | publish | 2025-02-13 23:52:26 | 3,584 | `articles23` | — | `العسكر` | Article (#23) |
| 305 | 450 | publish | 2025-02-14 00:17:22 | 4,005 | `articles25-2` | — | `محمية_إب` | Article (#25) |
| 306 | 452 | publish | 2025-02-14 00:23:12 | 3,404 | `articles24-2` | — | `الديماغوجية` | Article (#24) |
| 307 | 454 | publish | 2025-02-14 00:26:45 | 2,368 | `articles26` | — | `الضمير` | Article (#26) |
| 308 | 457 | publish | 2025-02-14 00:49:51 | 3,708 | `articles27` | — | `باسلامة` | Article (#27) |
| 309 | 462 | publish | 2025-02-14 00:56:30 | 10,798 | `articles28` | — | `يحيى_الشويطر` | Article (#28) |
| 310 | 465 | publish | 2025-02-14 01:17:26 | 2,919 | `articles29` | — | `استعمار_المستقبل` | Article (#29) |
| 311 | 468 | publish | 2025-02-15 00:13:11 | 7,417 | `articles` | — | `المقالات` | Shell Hub (Articles Grid) |
| 312 | 579 | publish | 2025-02-20 20:15:32 | 38,564 | `articles30` | — | `محافظة_إب` | Article (#30) |
| 313 | 1060 | publish | 2025-02-22 05:59:01 | 15,336 | `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa` | `تقديمات` | `تقديمات` | Editorial Essay |
| 314 | 1185 | publish | 2025-03-17 23:29:40 | 5,288 | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9` | `مقدمة-تعريفية` | `مقدمة-تعريفية` | Editorial Essay |
| 315 | 1194 | publish | 2025-03-17 23:54:11 | 7,253 | `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86` | **`بذة-عن-الفنان`** | `نبذة-عن-الفنان` | Editorial Essay |
| 320 | 1200 | publish | 2025-03-31 22:57:58 | 6,785 | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa` | `مقدمة-المختارات` | `مقدمة-المختارات` | Editorial Essay |
| 321 | 1275 | publish | 2025-08-22 22:17:56 | 8,613 | `%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9` | `دراسة_نقدية` | `دراسة_نقدية` | Editorial Essay |
| 324 | 1278 | publish | `NULL` | 0 | `ai-portraits` | — | `تحوّلات فنية بالذكاء الاصطناعي` | Gallery (AI Portraits Hub) |
| 255 | 1210 | **draft** | 2025-07-14 03:14:35 | 9,983 | `NULL` | — | `قصائد مسجلة` | Draft (Recorded Poems — excluded) |

</details>

### 1.3 Classification of All 216 `attachment` Rows

All 216 attachment files exist locally in `2025/` (`0` missing). Extensions across all 216 rows: `92 jpg`, `82 png`, `20 m4a`, `15 pdf`, `4 wav`, `2 webp`, `1 doc`.

| `post_parent` | Parent Row / Meaning | Count | Extensions | Glossary Mapping / Live Status |
|---:|---|---:|---|---|
| `25` | `art-works` (`الأعمال_الفنية`) | **77** | `40 png`, `35 jpg`, `2 webp` | **75 `inherit` + 2 `publish` (`artwork-76`/`77`)** — rendered as **Artworks** by `templates/hubs/art_works.php` |
| `0` | Unattached (`post_parent=0`) | **58** | `42 jpg`, `8 png`, `4 m4a`, `4 pdf` | Includes **24 edited artwork JPEGs** used in `art-works` HTML (unrendered by `art_works.php`!), 4 unlinked `2025/08/` PDFs, 4 `2025/07/` audio recordings, plus unused Facebook/WhatsApp/design uploads |
| `1210` | Draft `قصائد مسجلة` | **20** | `16 m4a`, `4 wav` | Unpublished audio recordings (`content` holds `"<title>."` for all 24 audio attachments including `post_parent=0` `1258..1261`); excluded from Phase 1 |
| `172` | `dawawin` (`الدواوين`) | **17** | `10 png`, `1 jpg`, `6 pdf` | 5 live **Diwan** covers + 5 live **Diwan** PDFs + 1 duplicate PDF (`post_id=546`) + 6 superseded cover PNGs (`2.png`, `2-1.png`, `2-2.png`, `3.png`, `4.png`, `5.png`) |
| `36` | Missing WP parent `36` (former WP homepage) | **17** | `12 png`, `4 jpg`, `1 pdf` | Unrendered; includes `untitled-design87.png` (same bytes as root hero `untitled-design87-1.png`), `post_id=1263` unlinked showcase PDF, and old WP homepage banners |
| `186` | `books` (`الكتب`) | **10** | `6 png`, `3 pdf`, `1 doc` | 3 live **Book** covers + 3 live **Book** PDFs + 3 superseded cover PNGs + 1 unlinked `.doc` draft (`post_id=555`, 2.89 MB) |
| `156` | `literature-works` (`الأعمال_الأدبية`) | **6** | `6 jpg` | 4 used as WebP cards in `templates/hubs/literature.php` (`-1` variants + `14-56` + `15-22`), 2 unreferenced originals (`photo_...15-15.jpg`, `15-19.jpg`) |
| `1` | `about` (`نبذة`) | **4** | `2 png`, `2 jpg` | `post_id=127` (`untitled-320-x-480-px-640-x-960-px.png`) is the live **Author Profile** photo; `post_id=125`, `126`, `557` are unrendered |
| `199` | `interviews` (`المقابلات`) | **2** | `2 jpg` | Unrendered (`2025/02/hqdefault.jpg`, `2025/02/243777681_...jpg`; live page loads `img.youtube.com`) |
| `263` | `poems1` (`حرف_الألف`) | **1** | `1 pdf` | Unlinked PDF `2025/02/d8a7d984d8a8d8add8b1.pdf` (`البحر`, 77 KB) |
| `11, 12, 13, 17` | Missing WP parents (starter posts) | **4** | `4 png` | Unrendered WordPress starter placeholder images (`ron_1.png`, `ron_2-1.png`, `ron_post_image.png`, `د.عبدالكريم الشويطر(1).png`) |
| **Total** | | **216** | | |

---

## 2. WordPress Gutenberg Blocks, HTML Tags, Classes, Inline Styles & Markup Quality

### 2.1 Global Inventory Across All 73 `page` Rows

- **WordPress Shortcodes (`[shortcode]`)**: **0** across all 289 rows.
- **Non-WordPress HTML Comments**: **0** across all 289 rows.
- **Broken HTML Syntax (`libxml2` parse errors, excluding HTML5 element warnings)**: **0** syntax errors across all 73 `page` rows.
- **Special Tag Verification**:
  - `<iframe>`: **0** in `database.sqlite` (YouTube interviews use `wp:embed` plain URLs inside `<figure>`).
  - `<script>`: **0** in `database.sqlite`.
  - `<table>`: **0** in `database.sqlite`.
  - `<audio>`: **23** occurrences — **100% confined to draft `post_id=1210` (`قصائد مسجلة`)**; **0** in published rows.
  - `<img>`: **60** occurrences — **100% confined to 5 hub rows**: `about` (`1`), `art-works` (`47`), `literature-works` (`4`), `dawawin` (`5`), `books` (`3`). **Zero inline images** exist in any `Article`, `Editorial Essay`, `Poetry Letter`, or `Privacy Policy` row.
  - Lists (`<ul>`, `<ol>`, `<li>`): `articles19` (`1 <ol>` + `1 <ul>`, 12 `<li>`), `articles22` (`1 <ol>`, 8 `<li>`), `poems` (`1 <ul>`, 26 `<li>`), `about` (`1 <ul>` social links).
  - Reusable WordPress Block Refs (`<!-- wp:block {"ref":...} /-->`): **96** total occurrences (`ref:511` = site header ref on 64 pages; `ref:512` = site footer ref on 32 pages — notably present on `poems14` but absent on the other 25 `Poetry Letters`, and present on 15 of 30 `Articles` and 4 of 5 `Editorial Essays`).

### 2.2 Per-Category Construct Matrix (Target Cleaner Categories)

| Category (Rows) | Gutenberg Block Types | HTML Tags Present | Notable Inline `style` & Classes | Cleaner Notes |
|---|---|---|---|---|
| **Article** (30) | `paragraph` (192), `block` ref (45), `buttons`/`button` (30 each), `spacer` (30), `list-item` (20), `list` (3) | `strong` (363), `br` (206), `p` (202), `div` (90), `em` (30), `a` (29), `mark` (29), `li` (20), `ol` (2), `ul` (1) | Back-button boilerplate (`border-width:3px;border-radius:13px`, `background-color:rgba(0, 0, 0, 0)`, `has-inline-color`, `wp-block-button__width-50`); `height:100px` spacer; 2 custom padding/line-height `p` styles in `articles1` | Strip `wp-block-buttons` (incl. `articles16` empty button div!), `wp-block-spacer`, `wp:block` refs; preserve `ol`/`ul`/`li` in `articles19` & `articles22`; flatten nested `<strong>` (up to 19 levels in `articles19`, 16 in `articles16`); extract trailing centered author/date signature into structured metadata or `.article-author` |
| **Editorial Essay** (5) | `paragraph` (105), `block` ref (8), `group` (3) | `p` (135), `strong` (43), `br` (30), `div` (3) | **Zero inline `style` attributes**; classes limited to `has-x-large-font-size` (86), `has-text-align-center` (51), `has-text-align-right` (32), `wp-block-group` (3) | Pure prose; `post_id=1060` (`تقديمات`) has raw `<p>` HTML with zero Gutenberg comments (`ref:511/512` absent); `post_id=1185, 1194, 1275` end with a trailing bare `<br>` before `ref:512`; `post_id=1200` has fragmented empty `<strong> </strong>` around date `2009 / 5 / 28` |
| **Poetry Letter** (26) | `paragraph` (1,640), `verse` (1,487), `spacer` (28), `block` ref (27), `buttons`/`button` (26 each) | `strong` (**36,385**!), `br` (4,419), `p` (1,616), `pre` (1,487), `div` (80), `b` (12 across 9 rows) | All 26 have `.wp-block-buttons` with `style="border-style:none;border-width:0px;border-radius:0px"` (empty button, 0 `<a>` tags); 26 letter-title `<p style="text-align: center">`; 2 `style="font-weight: bold"`; 28 `height:100px` spacers | **Massive nested `<strong>` bloat**: `36,385` `<strong>` tags (max nesting **85** in `poems5`, **74** in `poems23`, **64** in `poems12`/`poems24`). **1,487** `<pre class="wp-block-verse">` blocks (`1,485` use `**` or `* *` hemistich separators). Normalize `<b>` → `<strong>` and collapse adjacent/nested `<strong>` tags! Strip trailing dangling `<br>` + empty `wp-block-buttons`. |
| **Books Hub** (`books`, 1 → 3 Books) | `group` (9), `heading` (3), `column` (3), `image` (3), `file` (3), `buttons`/`button` (3 each), `block` ref (2), `spacer` (2), `columns` (1), `paragraph` (1) | `div` (24), `a` (6: 3 PDF + 3 empty button `<a>`), `strong` (4), `figure` (3), `img` (3), `h3` (3) | `border-radius:12px/13px;aspect-ratio:3/4;object-fit:cover`, `is-service-name`, `wp-block-file` | Structured import only (no runtime HTML rendering needed); note empty `wp-block-button` `<a>` tags and empty `wp:heading` block |
| **Diwans Hub** (`dawawin`, 1 → 5 Diwans) | `group` (16), `heading` (6), `column` (5), `image` (5), `file` (5), `buttons`/`button` (5 each), `block` ref (2), `columns` (2), `spacer` (1) | `div` (39), `strong` (10), `a` (10: 5 PDF + 5 empty button `<a>`), `figure` (5), `img` (5), `h3` (5) | `border-radius:12px/17px;aspect-ratio:3/4;object-fit:cover` (4 covers), `aspect-ratio:4/3;object-fit:cover` (Diwan #5 `حوارية شعرية`) | Structured import only; preserve `is_landscape_cover` flag for Diwan #5 (`560×420`) |
| **Privacy Policy** (`privacy-policy`, 1) | `paragraph` (38), `block` ref (2) | `p` (38), `strong` (17) | **Zero inline `style` attributes**; 37 of 38 `<p>` have `has-text-align-center` (1 `<p>` lacks alignment class) | Clean prose; uses leading `-` and one `_` (`_تحسين وتحليل أداء الموقع.`) as pseudo-bullets; contains developer email `mohammednajibalkainae@gmail.com` and update date `3/2025` |
| **Author Profile** (`about`, 1) | `group` (27), `paragraph` (19), `heading` (10), `spacer` (8), `column` (6), `columns` (4), `site-title` (2), `navigation` (1), `social-links`/`social-link` (1 each), `image` (1) | `div` (44), `p` (19), `br` (12), `h4` (7), `a` (7), `strong` (5), `h2` (2), `header` (1), `ul` (1), `figure` (1), `img` (1), `h3` (1) | Full baked-in WordPress header + restaurant-menu footer (`is-menu-item-price`, `is-menu-item-name`, `is-style-section-1`) | Ignored by `templates/hubs/about.php`; see exact diff in §6.5 |
| **Interviews Hub** (`interviews`, 1 → 8 Interviews) | `column` (16), `paragraph` (12), `group` (8), `columns` (8), `heading` (8), `embed` (8), `spacer` (3), `block` ref (2) | `div` (43), `strong` (13), `p` (12), `a` (11 empty channel links), `h2` (8), `figure` (8) | `has-theme-3-background-color`, `wp-block-embed-youtube` (7) + `is-type-rich` (1 broken embed due to `ر` typo) | Ignored by `templates/hubs/interviews.php`; see exact diff in §6.6 |
| **Contact Page** (`contact-us`, 1) | `block` ref (2), `group` (2), `paragraph` (2), `heading` (1), `spacer` (1), `jetpack/contact-form` + 4 Jetpack field/button blocks | `div` (4), `strong` (2), `p` (2), `h4` (1) | `wp-block-jetpack-contact-form`, `is-contact-description` | Ignored by `templates/hubs/contact.php`; phone number `+967 777-403-800` matches template (`800-403-777 967+`) |
| **Draft Recorded Poems** (`post_id=1210`, 1) | `heading` (24), `audio` (23), `separator` (1), `paragraph` (1) | `h4` (24), `figure` (23), `audio` (23), `strong` (1), `hr` (1), `p` (1) | Zero inline styles; `wp-block-audio` | Excluded from Phase 1 (ADR 0002); contains 4 authoring mismatches (see §6.8) |

### 2.3 All 26 Distinct Gutenberg Block Types & Top `<strong>` Nesting Offenders

All 26 Gutenberg block types present in `database.sqlite`: `paragraph` (2,062), `verse` (1,487), `group` (99), `block` self-closing (96), `spacer` (93), `column` (80), `buttons` (69), `button` (69), `image` (60), `heading` (57), `columns` (40), `audio` (23), `list-item` (20), `file` (8), `embed` (8), `list` (3), `site-title` (2), `navigation` (1), `social-links` (1), `social-link` (1), `jetpack/contact-form` (1), `jetpack/field-name` (1), `jetpack/field-email` (1), `jetpack/field-textarea` (1), `jetpack/button` (1), `separator` (1).

**51 of 73 pages** have redundant `<strong>` nesting ≥ 3 levels deep. Top offenders:

| `post_id` | `slug` | Max `<strong>` Depth | Total `<strong>` Tags | Raw `content` Bytes |
|---:|---|---:|---:|---:|
| 298 | `poems5` | **85** | 6,565 | 202,950 |
| 357 | `poems23` | **74** | 4,114 | 117,965 |
| 323 | `poems12` | **64** | 2,520 | 87,702 |
| 359 | `poems24` | **64** | 4,677 | 148,882 |
| 288 | `poems2` | **62** | 2,421 | 85,147 |
| 351 | `poems20-2` | **60** | 2,246 | 77,524 |
| 318 | `poems9-2` | **59** | 2,095 | 86,114 |
| 309 | `poems7` | **58** | 2,035 | 87,073 |
| 439 | `articles19` | **19** | 32 | 6,112 |
| 432 | `articles16` | **16** | 17 | 2,996 |

> **Importer/Cleaner Implication**: Collapsing nested/adjacent `<strong>` tags during import will dramatically reduce stored HTML payload size (by >500 KB across `poems1`–`poems26`) and eliminate deeply nested DOM trees that hurt browser layout performance.

---

## 3. Complete Inventory of Internal Cross-Links, External Domains & Editorial Essay Inbound Links

### 3.1 Domain Distribution Across `database.sqlite` (All 289 Rows)

| Domain / Pattern | Occurrences | Where Found |
|---|---:|---|
| `https?://abdulkarimshowaiter.wordpress.com/...` | **353** | `attachment_url` (214), `content` (`about`, `art-works`, `literature-works`, `dawawin`, `books`, 29 `Article` back-buttons, draft `post_id=1210`) |
| `abdulkarimshowaiter.wordpress.com/...` **(schemeless!)** | **26** | `poems` (`post_id=222`) letter list (`poems1/`..`poems26/`, note `poems24` lacks trailing `/`) |
| `i0.wp.com` / `i1.wp.com` / `i2.wp.com` | **0** | **Zero occurrences in `database.sqlite`** (only defensive regex in `includes/functions.php#L96`) |
| `http://abdulkarymalshowaiter.com/...` **(typo domain!)** | **1** | `poems` (`post_id=222`): `http://abdulkarymalshowaiter.com/مقدمة-المختارات/` |
| `www.youtube.com` / `youtube.com` | **27** | `interviews` (`post_id=199`): 11 empty channel `<a>` links (`@tamimalshowaiter` × 8, `@Abumhawesh` × 3) + 8 embeds (URL repeated in JSON + wrapper = 16 occurrences) |
| `www.facebook.com` | **1** | `about` (`post_id=1`): `wp:social-link` comment attribute `rel="https://www.facebook.com/TAMIM.ALSHOWAITER"` |

### 3.2 Complete List of Internal Cross-Links Inside `content.content`

| Source Row (`post_id`, `slug`) | Exact Raw Link(s) in `content` | Link Count | Resolution / Issues |
|---|---|---:|---|
| `post_id=1` (`about`) | `http://abdulkarimshowaiter.wordpress.com` (home), `https://abdulkarimshowaiter.wordpress.com/{about,literature-works,art-works,privacy-policy,interviews,contact-us}/` | 7 | Ignored by `templates/hubs/about.php`. Note bare root URL (`http://abdulkarimshowaiter.wordpress.com`) is NOT matched by `fix_content_links()`. |
| `post_id=156` (`literature-works`) | `http://abdulkarimshowaiter.wordpress.com/Books/` **(uppercase `B`!)**, `http://abdulkarimshowaiter.wordpress.com/dawawin/`, `https://abdulkarimshowaiter.wordpress.com/articles/`, `https://abdulkarimshowaiter.wordpress.com/poems/` | 4 | Ignored by `templates/hubs/literature.php`. Case-sensitive `page.php?slug=Books` would 404 in SQLite (`books` is lowercase). |
| `post_id=222` (`poems`) | `http://abdulkarymalshowaiter.com/مقدمة-المختارات/` (1) + schemeless `abdulkarimshowaiter.wordpress.com/poems{1..26}/` (26; `poems24` has no trailing `/`) | 27 | Ignored by `templates/hubs/poems.php`. **Three separate mismatches**: (1) typo domain `abdulkarymalshowaiter.com` with unencoded Arabic slug; (2) schemeless `abdulkarimshowaiter.wordpress.com/...` fails `fix_content_links()`; (3) links use `/poems9/`, `/poems10/`, `/poems13/`, `/poems18/`, `/poems20/`, `/poems25/` whereas DB slugs have **`-2` suffixes** (`poems9-2`, `poems10-2`, `poems13-2`, `poems18-2`, `poems20-2`, `poems25-2`)! |
| `post_id=396..465, 579` (29 of 30 `Articles`) | `http://abdulkarimshowaiter.wordpress.com/articles/` | 29 | Back-button (`عودة للقائمة السابقة>`); stripped by `fix_content_buttons()`. **`articles16` (`post_id=432`) has an empty button div with 0 links.** |
| `post_id=468` (`articles`) | `page.php?slug=articles1` .. `page.php?slug=articles23`, `page.php?slug=articles24-2`, `page.php?slug=articles25-2`, `page.php?slug=articles26` .. `page.php?slug=articles30` | 30 | Hand-crafted HTML grid (zero Gutenberg comments) directly linking all 30 `Articles` using legacy `page.php?slug=...` relative paths. |
| `post_id=186` (`books`) & `post_id=172` (`dawawin`) | 3 + 5 `wp-content/uploads/2025/02/*.pdf` download hrefs + 3 + 5 cover `<img>` srcs (with `?w=713` or `?w=560` query params) | 16 | Parsed via `DOMXPath` in `books.php`/`diwans.php` into `pdf-reader.php?file=...` and `download.php?file=...&name=...`. |
| `post_id=25` (`art-works`) | 47 `https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/{01,03}/...` `<img>` srcs | 47 | Ignored by `templates/hubs/art_works.php` (which queries `post_parent=25` attachments instead). |
| `post_id=1210` (draft `قصائد مسجلة`) | 23 `https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/{06,07}/...` `<audio src>` | 23 | Unpublished draft; excluded from Phase 1. |
| **All 26 `Poetry Letters`, all 5 `Editorial Essays`, `privacy-policy`, `contact-us`, `ai-portraits`** | **0 internal `<a>` cross-links** | 0 | Clean of internal prose cross-links (only media/button boilerplate already accounted for above). |

### 3.3 Internal Links in Legacy PHP / JS Templates

- **`templates/navbar.php`** (`get_menu_pages()` in `includes/functions.php#L36-L69`): `index.php`, `page.php?slug={about,literature-works,art-works,interviews,contact-us,privacy-policy}`.
- **`index.php`**: `page.php?slug={about,literature-works,art-works,ai-portraits}` + dynamic `api.php?page_num=N` cards rendered by `js/home.js` as `page.php?slug=${encodeURIComponent(item.slug)}`.
- **`templates/hubs/literature.php`**: `page.php?slug={articles,dawawin,books,poems}`.
- **`templates/hubs/poems.php`**: `page.php?slug=<letter->slug>` (27 links — 26 letters + leaked `articles16`).
- **`templates/hubs/books.php` & `diwans.php`**: `pdf-reader.php?file=<urlencode(pdf)>` (+ `&from=dawawin` on `diwans.php`, + `&view=...`) and `download.php?file=<urlencode(pdf)>&name=<urlencode(title . '.pdf')>`.
- **`pdf-reader.php`**: redirects invalid requests to `page.php?slug=books`; back button links to `page.php?slug=<urlencode($from)>`.
- **`templates/hubs/contact.php`**: POST-Redirect-GET to `page.php?slug=contact-us&sent=1`.
- **`search.php`**: emits `'page.php?slug=' . urlencode($row['slug'])` (double-encoding percent-encoded slugs!).

### 3.4 Complete Audit of the 5 `Editorial Essays` (Exact Slugs, Inbound Links & Topics)

| `post_id` | Exact DB `slug` (Lowercase Percent-Encoded) | Decoded Arabic Slug | DB `title` | `published_date` | Subject / Framing Role | Inbound Links in DB or PHP Templates |
|---:|---|---|---|---|---|---|
| `1060` | `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa` | `تقديمات` | `تقديمات` | 2025-02-22 | Critical foreword by Hassan Al-Dawlah on Diwans `هلال الغربة` & `رحيل في أبعاد الأبجدية` (18 Dec 2021; signed `4/8/2014` at bottom) | **NONE** (0 links in DB, 0 links in PHP; only reachable via `api.php` leak or `search.php`) |
| `1185` | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9` | `مقدمة-تعريفية` | `مقدمة-تعريفية` | 2025-03-17 | Introductory essay framing the Author's visual calligraphic art (`الحروفيات`) | **NONE** (0 links in DB, 0 links in PHP; only reachable via `api.php` leak or `search.php`) |
| `1194` | `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86` | **`بذة-عن-الفنان`** *(missing leading `ن`!)* | `نبذة-عن-الفنان` | 2025-03-17 | Biographical/artistic profile: `الرحلة الفنية للدكتور عبدالكريم الشويطر: من التجربة إلى الإبداع الأصيل` | **NONE** (0 links in DB, 0 links in PHP; only reachable via `api.php` leak or `search.php`) |
| `1200` | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa` | `مقدمة-المختارات` | `مقدمة-المختارات` | 2025-03-31 | Author's own foreword to the **Poetry Anthology** (`مختارات من الشعر العربي`, dated `28/5/2009`) | **1 DB link ONLY**: `poems` (`post_id=222`) button `href="http://abdulkarymalshowaiter.com/مقدمة-المختارات/"` — **ignored by `templates/hubs/poems.php`** (`render_poems_hub()` in `functions.php` renders the label text as an unlinked `<div>`) |
| `1275` | `%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9` | `دراسة_نقدية` *(underscore, not hyphen!)* | `دراسة_نقدية` | 2025-08-22 | Critical study of the Yemeni colloquial protest poem `"أمجاد يا عرب"` | **NONE** (0 links in DB, 0 links in PHP; only reachable via `api.php` leak or `search.php`) |

> **Crucial Architectural Takeaway**: All 5 `Editorial Essays` are live published records, yet on the current site they have **zero deliberate navigation links** (4 are completely unlinked everywhere; the 5th is buried in ignored `poems` HTML). In Laravel, they must be first-class `Editorial Essay` entities surfaced on their contextual hubs (`تقديمات` → Diwans, `مقدمة-تعريفية` & `نبذة-عن-الفنان` → Artworks, `مقدمة-المختارات` → Poetry Anthology, `دراسة_نقدية` → Literature/Articles) **and** covered by `301` redirects for both encoded and decoded slugs (including both `بذة-عن-الفنان` and `نبذة-عن-الفنان`).

---

## 4. Complete Reconciliation of All 15 PDFs on Disk (Plus 1 `.doc`)

All **15 PDFs** on disk live under `2025/` (`2025/01`: 1, `2025/02`: 10, `2025/08`: 4), total **29.54 MB**, and **every single one is well below InfinityFree's 10 MB limit** (`0.07 MB` to `3.58 MB`) and **passes** `download.php` / `pdf-reader.php`'s regex `^20\d{2}/\d{2}/[^.]+\.pdf$` (no dots inside stems). Every single one of the 15 PDFs has a corresponding `attachment` row in `database.sqlite`.

### 4.1 The 8 Live Linked PDFs (`3 Books` + `5 Diwans`)

| Type | Hub / `post_id` | Rendered Title | Attachment `post_id` | Exact Local PDF Path | Size (Bytes / MB) | Cover Image & Dimensions |
|---|---|---|---|---|---:|---|
| **Book** #1 | `books` (`186`) | `مهرجان الحروف` | `192` | `2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf` | 1,762,864 B (1.68 MB) | `2025/02/5-1.png` (`752×1080`, portrait) |
| **Book** #2 | `books` (`186`) | `شعر الحلاج وفلسفته` | `193` | `2025/02/d982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf` | 2,929,656 B (2.79 MB) | `2025/02/1.png` (`752×1080`, portrait) |
| **Book** #3 | `books` (`186`) | `الأعراض والعلامات الطبية -  كتاب طبي` *(double space!)* | `562` | `2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf` | 3,753,402 B (3.58 MB) | `2025/02/untitled-design92.png` (`752×1080`, portrait) |
| **Diwan** #1 | `dawawin` (`172`) | `ديوان هلال الغربة` | `182` | `2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf` | 2,360,579 B (2.25 MB) | `2025/02/untitled-design91.png` (`752×1080`, portrait) |
| **Diwan** #2 | `dawawin` (`172`) | `ديوان رحيل في أبعاد الأبجدية` | `181` | `2025/02/d8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf` | 1,496,109 B (1.43 MB) | `2025/02/2-3.png` (`752×1080`, portrait) |
| **Diwan** #3 | `dawawin` (`172`) | `ديوان دائرة الملح` | `180` | `2025/02/d8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf` | 1,360,538 B (1.30 MB) | `2025/02/4-1.png` (`752×1080`, portrait) |
| **Diwan** #4 | `dawawin` (`172`) | `ديوان أطباق شعرية` | `183` | `2025/02/d8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf` | 1,765,542 B (1.68 MB) | `2025/02/3-1.png` (`752×1080`, portrait) |
| **Diwan** #5 | `dawawin` (`172`) | `حوارية شعرية` | `547` | `2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf` | 503,486 B (0.48 MB) | `2025/02/photo_2025-02-18_20-55-06.jpg` (`560×420`, **landscape**) |

### 4.2 The 7 Unlinked PDFs (Plus 1 Unlinked `.doc`) — All Present as DB `attachment` Rows, Zero HTML/Code Links

| # | Attachment `post_id` | `post_parent` | Attachment `title` | Exact Local File Path | Size (Bytes / MB) | Status / Duplicate Reconciliation |
|---:|---:|---:|---|---|---:|---|
| 9 | `546` | `172` (`dawawin`) | `حوارية_شعرية[1]` | `2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a91.pdf` | 503,486 B (0.48 MB) | **Exact MD5 duplicate** (`da3a3657a49b458576a2be06ba571f9e`) of live Diwan #5 (`post_id=547`). Safe to drop from production deploy. |
| 10 | `275` | `263` (`poems1`) | `البحر` | `2025/02/d8a7d984d8a8d8add8b1.pdf` | 77,386 B (0.07 MB) | Unlinked PDF attached to `حرف_الألف` (`poems1`); zero HTML references. Confirm with stakeholder whether to archive or surface. |
| 11 | `1263` | `36` *(missing WP home)* | `عرض اعمال الدكتور عبد الكريم الشويطر` | `2025/01/d8b9d8b1d8b6-d8a7d8b9d985d8a7d984-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d8af-d8a7d984d983d8b1d98ad985-d8a7d984d8b4d988d98ad8b7d8b1.pdf` | 3,041,071 B (2.90 MB) | Unique works-overview dossier uploaded to unimported WP front page `post_id=36`; unlinked anywhere. |
| 12 | `1264` | `0` (unattached) | `الملف التعريفي للطبيب الأديب عبدالكريم الشويطر` | `2025/08/d8a7d984d985d984d981-d8a7d984d8aad8b9d8b1d98ad981d98a-d984d984d8b7d8a8d98ad8a8-d8a7d984d8a3d8afd98ad8a8-d8b9d8a8d8afd8a7d984d983d8b1d98ad985-d8a7d984d8b4d988d98ad8b7d8b1-.pdf` | 2,381,181 B (2.27 MB) | Unique Author profile dossier uploaded Aug 2025; unlinked anywhere. |
| 13 | `1270` | `0` (unattached) | `عرض مختصر لجوانب من محتويات بعض دواوين شعر الدكتور عبد الكريم الشويطر-3` | `2025/08/d8b9d8b1d8b6-d985d8aed8aad8b5d8b1-d984d8acd988d8a7d986d8a8-d985d986-d985d8add8aad988d98ad8a7d8aa-d8a8d8b9d8b6-d8afd988d8a7d988d98ad986-d8b4d8b9d8b1-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d.pdf` | 3,019,323 B (2.88 MB) | Revised (`-3`) Diwans overview booklet uploaded Aug 2025; distinct bytes from `-1`/`-2`; unlinked anywhere. |
| 14 | `1272` | `0` (unattached) | `عرض مختصر لجوانب من محتويات بعض دواوين شعر الدكتور عبد الكريم الشويطر-1` | `2025/08/d8b9d8b1d8b6-d985d8aed8aad8b5d8b1-d984d8acd988d8a7d986d8a8-d985d986-d985d8add8aad988d98ad8a7d8aa-d8a8d8b9d8b6-d8afd988d8a7d988d98ad986-d8b4d8b9d8b1-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d-1.pdf` | 3,009,608 B (2.87 MB) | Earlier (`-1`) draft of `post_id=1270`; unlinked anywhere. |
| 15 | `1273` | `0` (unattached) | `عرض مختصر لجوانب من محتويات بعض دواوين شعر الدكتور عبد الكريم الشويطر-1` | `2025/08/d8b9d8b1d8b6-d985d8aed8aad8b5d8b1-d984d8acd988d8a7d986d8a8-d985d986-d985d8add8aad988d98ad8a7d8aa-d8a8d8b9d8b6-d8afd988d8a7d988d98ad986-d8b4d8b9d8b1-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d-2.pdf` | 3,009,608 B (2.87 MB) | **Exact MD5 duplicate** (`a731bfdfaee7984c955d9094bf0e9932`) of `post_id=1272`. Safe to drop. |
| *(Bonus `.doc`)* | `555` | `186` (`books`) | `الأعراض والعلامات معدل عندنا الجديد` | `2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-d985d8b9d8afd984-d8b9d986d8afd986d8a7-d8a7d984d8acd8afd98ad8af.doc` | 3,032,576 B (2.89 MB) | Unlinked Microsoft Word `.doc` source uploaded before the PDF (`post_id=562`) of Book #3. Exclude from public webroot. |

> **Summary of the 7 unlinked PDFs**: `0` are orphaned from the DB (all 7 have `attachment` rows), `0` are linked from any published HTML or template, `2` are byte-identical duplicates (`post_id=546`, `post_id=1273`), and `5` are unique unlinked documents (`البحر`, `عرض أعمال...`, `الملف التعريفي...`, plus `-3` and `-1` versions of `عرض مختصر...`).

---

## 5. Complete Media Inventory & Gap Analysis

### 5.1 Directory & Extension Breakdown (`483` Media/Stray Files = `308.27 MB`)

| Directory | Files | Total Size | Breakdown by Extension |
|---|---:|---:|---|
| `2025/01` | 207 | 46.77 MB | `92 png` (38.03 MB), `11 jpg` (1.60 MB), `103 webp` (4.24 MB), `1 pdf` (2.90 MB) |
| `2025/02` | 65 | 29.39 MB | `17 png` (9.63 MB), `10 jpg` (0.32 MB), `27 webp` (0.80 MB), `10 pdf` (15.75 MB), `1 doc` (2.89 MB) |
| `2025/03` | 154 | 20.02 MB | `73 jpg` (9.37 MB), `4 png` (3.42 MB), `77 webp` (7.23 MB) |
| `2025/06` | 20 | 166.68 MB | `16 m4a` (118.36 MB), `4 wav` (48.32 MB) |
| `2025/07` | 4 | 25.35 MB | `4 m4a` (25.35 MB) |
| `2025/08` | 4 | 10.89 MB | `4 pdf` (10.89 MB) |
| **Subtotal `2025/`** | **454** | **299.10 MB** | `247` non-WebP (`214` in DB attachments + `33` not in DB attachment rows) + `207` WebP |
| `AI-Refind Arts/` | **21** | **7.84 MB** | `21 png` (`3.png`–`23.png`, all `440×585 px`), **`0 webp`** *(note: directory is currently untracked in `git status` on `main`!)* |
| `(root)` media + stray | **8** | **1.32 MB** | `3 png` (1.23 MB), `3 webp` (0.10 MB), `1 svg` (`favicon.svg`, 245 B), `1` extensionless (`وذو`, 104 B) |
| **Total** | **483** | **308.27 MB** | |

### 5.2 PNG/JPG vs WebP Pairing Gaps

| Directory | Paired (`orig` + `.webp`) | Originals WITHOUT `.webp` | `.webp` WITHOUT Original | Action Required |
|---|---:|---:|---:|---|
| `(root)` | 3 | 0 | 0 | Complete (`arabic-pattern`, `cropped-untitled-...`, `untitled-design87-1`) |
| `2025/01` | 103 | 0 | 0 | Complete (100% paired) |
| `2025/02` | 27 | 0 | 0 | Complete (100% paired) |
| `2025/03` | 77 | 0 | 0 | Complete (100% paired) |
| **`AI-Refind Arts/`** | **0** | **21 (`3.png`..`23.png`)** | 0 | **GAP**: `index.php#L180` and `templates/hubs/ai_portraits.php#L47` call `picture('AI-Refind Arts/N.png')`, which emits `<source srcset="AI-Refind Arts/N.webp">` returning **404** for every browser supporting WebP before falling back to PNG! Generate 21 WebP siblings (or serve PNG/WebP cleanly via build/import step) and rename folder to ASCII/kebab-case in Laravel `public/media/ai-portraits/`. |

> **Related `picture()` misuse**: `index.php#L154` (`picture('2025/02/5-1.webp')`) and `templates/hubs/about.php#L31` (`picture('2025/01/untitled-320-x-480-px-640-x-960-px.webp')`) pass `.webp` directly to `picture()`, generating duplicate `<source srcset="...webp" type="image/webp">` tags and no PNG fallback.

### 5.3 Exact 5-Bucket Reference & Orphan Reconciliation (All `483` Files)

Using exact relative-path matching across `database.sqlite`, all non-minified PHP/CSS/JS files, and `ai_portraits.php` `glob()`:

| Reference Bucket | File Count | Total Size | Definition |
|---|---:|---:|---|
| 1. **Live Direct** | **125** | 50.68 MB | Directly referenced by live PHP/CSS (`13` files), `books`/`dawawin` HTML (`8` PDFs + `8` covers), `art_works.php` `post_parent=25` attachments (`77`), or `ai_portraits.php` (`21` PNGs) — minus overlaps (`2` files referenced in both `index.php` and DB) |
| 2. **Live Paired Alt** | **91** | 6.78 MB | WebP (or PNG/JPG) sibling paired to a Live Direct image (incl. `2025/01/1.png` & `2.png`, PNG originals of `artwork-76/77`) |
| 3. **Unrendered DB-Only** | **125** | 233.32 MB | Referenced **only** in DB attachments (`post_parent != 25`), ignored hub HTML (`art-works` 31 edited images, `literature-works`, `about`), or draft `post_id=1210` (includes **24 audio files = 192.04 MB**, **7 unlinked PDFs = 16.52 MB**, **1 `.doc` = 2.89 MB**, and 93 unrendered images) |
| 4. **Unrendered WebP Pair** | **93** | 6.03 MB | WebP siblings of the 93 unrendered DB-only images |
| 5. **Truly Orphaned** | **49** | 11.46 MB | **Zero references** in DB (`content` or `attachment_url`), PHP, CSS, or JS (nor paired to any referenced file) |
| **Total** | **483** | **308.27 MB** | **216 live media files (57.46 MB)** vs **267 unrendered/orphaned files (250.81 MB)** |

#### Complete List of All 49 Truly Orphaned Files (`11.46 MB`)

- **48 files in `2025/01/` (`24 PNG` + `24 WebP`, `11.46 MB`)**:
  - **22 PNGs (+ 22 WebPs) are byte-for-byte MD5 duplicates** of existing DB-referenced or root PNGs (WordPress re-upload `-1`/`-2`/`-3`/`-4` suffixes):
    `untitled-design35-{1,2,3}`, `untitled-design41-1`, `untitled-design56-{1,2,3,4}`, `untitled-design64-1`, `untitled-design65-{1,2}`, `untitled-design66-1`, `untitled-design67-1`, `untitled-design68-1`, `untitled-design69-1`, `untitled-design70-1`, `untitled-design72-1`, `untitled-design74-1`, `untitled-design75-1`, `untitled-design78-1`, `untitled-design86-1`, and `untitled-design87-1` (MD5 `ae9308d66f6030a8196fb7115a81c24c` — identical to root `untitled-design87-1.png`, `2025/01/untitled-design87.png`, and `2025/02/untitled-design87.png`!).
  - **Only 1 unique image (+ its duplicate + 2 WebPs)** is genuinely unreferenced anywhere: `2025/01/untitled-design60.png` (483,083 B) and identical `2025/01/untitled-design60-1.png` (483,083 B) + their `.webp` pairs.
- **1 stray root file `وذو` (`104` bytes)**:
  - Committed in `1f1416b` (and modified in the current working tree). Contents are a literal PHP CLI syntax error captured by an accidental Arabic-keyboard redirection (`php -r ... > وذو`):
    ```text
    Parse error: syntax error, unexpected token "=", expecting end of file in Command line code on line 1
    ```
  - Must be excluded from migration / deleted during cleanup.

### 5.4 Unused Static Assets (`js/pdfjs/` and `css/pdf-reader*`)

| Path | Size (Bytes / MB) | Codebase References | Why Unused |
|---|---:|---|---|
| `js/pdfjs/pdf.min.js` | 320,004 B (0.31 MB) | **0** | `pdf-reader.php` renders PDFs in a native browser `<iframe src="...">` instead of PDF.js |
| `js/pdfjs/pdf.worker.min.js` | 1,087,212 B (1.04 MB) | **0** | Unused PDF.js worker bundle |
| `css/pdf-reader.css` | 6,511 B | **0** | `pdf-reader.php` embeds all reader CSS inline (`<style>` lines 54–120) |
| `css/pdf-reader.min.css` | 4,357 B | **0** | Unused minified copy |
| **Total Unused Static Assets** | **1,418,084 B (1.35 MB)** | **0** | Drop completely from Laravel build/deploy (saves inodes + 1.35 MB) |

### 5.5 Audio Inventory (`24` Files = `192.04 MB`) & InfinityFree 10 MB Limit

All 24 audio files live in `2025/06/` (16 `.m4a` + 4 `.wav`, 166.68 MB) and `2025/07/` (4 `.m4a`, 25.35 MB). Every single one belongs to the unpublished draft `قصائد مسجلة` (`post_id=1210`; 20 have `post_parent=1210` and 4 in `2025/07/` have `post_parent=0`).

- **6 files exceed 10 MiB (`10,485,760` bytes)**, and **7 files exceed 10,000,000 decimal bytes** (`10 MB` SI):

| # | Attachment `post_id` | Title | Local Path | Size (Bytes) | Size (MiB) | Threshold |
|---:|---:|---|---|---:|---:|---|
| 1 | `1220` | `بيان شعري ٢٧ كل شيى قبلت_37` | `2025/06/d8a8d98ad8a7d986-d8b4d8b9d8b1d98a-d9a2d9a7-d983d984-d8b4d98ad989-d982d8a8d984d8aa_37.wav` | 22,380,844 | 21.34 MiB | `> 10 MiB` |
| 2 | `1253` | `ديوان رحيل(ف،ق،ك،ل)_32` | `2025/06/d8afd98ad988d8a7d986-d8b1d8add98ad984d981d88cd982d88cd983d88cd984_32.m4a` | 16,124,153 | 15.38 MiB | `> 10 MiB` |
| 3 | `1248` | `ديوان رحيل(س، ش)_29` | `2025/06/d8afd98ad988d8a7d986-d8b1d8add98ad984d8b3d88c-d8b4_29.m4a` | 13,040,633 | 12.44 MiB | `> 10 MiB` |
| 4 | `1227` | `بيان شعري٣٠ الثلاثون_42_1` | `2025/06/d8a8d98ad8a7d986-d8b4d8b9d8b1d98ad9a3d9a0-d8a7d984d8abd984d8a7d8abd988d986_42_1.wav` | 12,419,244 | 11.84 MiB | `> 10 MiB` |
| 5 | `1245` | `ديوان رحيل(د،ذ،ر،ز)_28` | `2025/06/d8afd98ad988d8a7d986-d8b1d8add98ad984d8afd88cd8b0d88cd8b1d88cd8b2_28.m4a` | 12,183,545 | 11.62 MiB | `> 10 MiB` |
| 6 | `1239` | `ديوان رحيل (ج،ح،خ)_27` | `2025/06/d8afd98ad988d8a7d986-d8b1d8add98ad984-d8acd88cd8add88cd8ae_27.m4a` | 11,854,841 | 11.31 MiB | `> 10 MiB` |
| 7 | `1225` | `بيان شعري ٢٩ قف ايها القلم_41` | `2025/06/d8a8d98ad8a7d986-d8b4d8b9d8b1d98a-d9a2d9a9-d982d981-d8a7d98ad987d8a7-d8a7d984d982d984d985_41.wav` | 10,224,044 | 9.75 MiB | `> 10 MB` (SI) |

*(Remaining 17 audio files range from `1.63 MiB` to `9.50 MiB`; no non-audio file anywhere in the repo exceeds `3.58 MiB`.)*

---

## 6. Hidden Legacy Edge Cases for Importer, Cleaner & Redirects

### 6.1 `Poetry Anthology` (`poems`) Ordering Quirks, Missing Letters & Hijacked `articles16`

1. **Missing Letters (26 of 28 Arabic letters)**: **`حرف الثاء (ث)`** and **`حرف الياء (ي)`** do not exist anywhere in `database.sqlite`.
2. **Article `articles16` Hijacked as Letter #27**: Both `templates/hubs/poems.php#L18-L23` and dead `render_poems_hub()` in `includes/functions.php#L228-L234` query:
   ```sql
   WHERE post_type='page' AND status='publish'
     AND (slug LIKE 'poems%' OR title LIKE '%حرف%')
     AND slug != 'poems'
   ORDER BY post_id ASC
   ```
   Because **Article** #16 (`post_id=432, slug='articles16'`) is titled **`الحرف_الجديد`**, `title LIKE '%حرف%'` matches it! `poems.php#L33` then strips `الحرف_` via `preg_replace('/^(ال)?حرف_/', '', $letter->title)` and renders **"27. الجديد"** as a fake letter card! The Laravel importer MUST filter by `slug LIKE 'poems%' AND slug != 'poems'` (exact 26 rows).
3. **7 Out-of-Order Groups under `ORDER BY post_id ASC` + 6 `-2` Suffixed Slugs**:
   When ordered by `post_id ASC` (current live site), letters appear in scrambled order:
   - `poems8` (`post_id=306`, الذال) before `poems7` (`post_id=309`, الدال)
   - `poems10-2` (`post_id=313`, الزاي) and `poems11` (`post_id=315`, السين) before `poems9-2` (`post_id=318`, الراء)
   - `poems14` (`post_id=327`, الضاد) before `poems13-2` (`post_id=330`, الصاد)
   - `poems16` (`post_id=336`, الظاء) before `poems15` (`post_id=338`, الطاء)
   - `poems19` (`post_id=342`, الفاء) before `poems18-2` (`post_id=344`, الغين)
   - `poems22` (`post_id=346`, اللام) and `poems21` (`post_id=348`, الكاف) before `poems20-2` (`post_id=351`, القاف)
   - `poems26` (`post_id=371`, الواو) before `poems25-2` (`post_id=373`, الهاء)
   - **Importer Rule**: Derive canonical `sort_order` from the Arabic alphabet index (`1..26`, matching the integer in `poems(\d+)`), NEVER from `post_id` or `published_date`. Preserve all 6 `-2` slugs AND register redirect aliases for the unsuffixed forms (`poems9`, `poems10`, `poems13`, `poems18`, `poems20`, `poems25`) used in `post_id=222`.

### 6.2 `Articles` Hub Grid (`post_id=468`) vs `api.php` vs DB `Article` Rows

1. **Order inversion (`articles25-2` before `articles24-2`)**:
   - `articles25-2` (`post_id=450`, `محمية_إب`, `published_date=2025-02-14 00:17:22`) has an earlier `post_id` and timestamp than `articles24-2` (`post_id=452`, `الديماغوجية`, `published_date=2025-02-14 00:23:12`).
   - The `articles` hub HTML grid (`post_id=468`) explicitly orders `#24 articles24-2` before `#25 articles25-2`.
2. **15 of 30 `Articles` have richer display titles in `articles` hub (`post_id=468`) than in their own DB `title` column** (which uses short underscore tokens):

   | # | `slug` | DB `title` | `articles` (`post_id=468`) Display Title | First `<p>` Heading Inside Content |
   |---:|---|---|---|---|
   | 01 | `articles1` | `يحيى_الشعيبي` | `الفقيد يحيى أحمد الشعيبي` | `الفقيد يحيى أحمد الشعيبي` |
   | 02 | `articles2` | `محمد_الربادي` | `الأستاذ محمد علي الربادي` | `الأستاذ محمد علي الربادي المعلم والمربِّي` |
   | 07 | `articles7` | `عقدة_الاختيار` | `عقدة الاختيار الخاطئ` | `عقدة الاختيار الخاطئ` |
   | 08 | `articles8` | `الحلول_والاتحاد` | `وجهة نظر في الحلول والاتحاد` | `وجهة نظر في الحلول والاتحاد` |
   | 10 | `articles10` | `حسن_الخلق` | `حسن الخلق وحسن الخُلق` | `حُسن الخَلْق وحُسن الخُلُق` |
   | 11 | `articles11` | `أحداث_غزة` | `أحداث غزة ومرحلة الفرز والافتراق` | `أحداث غزة ومرحلة الفرز والإفتراق` |
   | 12 | `articles12` | `الصوفية` | `رأي في الصوفية والتصوف` | `رأي في الصوفية والتصوف` |
   | 14 | `articles14` | `الأنس_ينفجر` | `الأنس ينفجر والصمت يدمر` | `الأُنس ينفجر، والصمت يدمر` |
   | 15 | `articles15` | `الفيس_بوك` | `الفيسبوك كما فهمته` | `الفيس بوك كما فهمته` |
   | 22 | `articles22` | `منهجية_القرآن` | `منهجية القرآن المعرفية` | `تلخيص كتاب منهجية القرآن المعرفية` |
   | 23 | `articles23` | `العسكر` | `لماذا عاد العسكر` | `لماذا عاد العسكر` |
   | 25 | `articles25-2` | `محمية_إب` | `محمية محافظة إب` | `محمية محافظة إب` |
   | 27 | `articles27` | `باسلامة` | `محمد أحمد عبود باسلامة` | `محمد أحمد عبود باسلامة` |
   | 28 | `articles28` | `يحيى_الشويطر` | `يحيى الشويطر في سطور` | `يحيى الشويطر في سطور` |
   | 30 | `articles30` | `محافظة_إب` | `مدينة إب بين الماضي والحاضر` | `الورقة الأولى نبذة تاريخية عن محافظة إب...` |

   *(The other 15 articles simply replace `_` with spaces; e.g. `فترة_المراهقة` → `فترة المراهقة`. Note `articles17`, `articles18`, and `articles26` also have expanded first-paragraph headings inside their bodies.)*
   - **Importer Rule**: Use the `articles` hub (`post_id=468`) display title as the canonical `Article` title (and strip underscores everywhere instead of showing raw `يحيى_الشعيبي`).
3. **`api.php` Leaks 32 Non-Article Rows Into the Homepage Feed**:
   - `api.php#L11` excludes only 10 hub slugs (`articles`, `about`, `contact-us`, `privacy-policy`, `literature-works`, `poems`, `art-works`, `interviews`, `books`, `dawawin`), returning **62 rows** instead of 30:
     - **30** `Articles`
     - **26** `Poetry Letters` (leaked!)
     - **5** `Editorial Essays` (leaked — actually the top 5 newest items on page 1 of the homepage feed because their `published_date` is newer than `articles30`!)
     - **1** `ai-portraits` (`post_id=1278`, leaked at the end with `published_date=NULL` and blank excerpt `"..."`!)
   - **Decision Point**: Decide during Laravel homepage spec whether the homepage feed should display strictly the 30 `Articles` (or `Articles` + `Editorial Essays`) and exclude `Poetry Letters` and `ai-portraits`.
4. **`search.php` Leaks 2 `attachment` Rows**:
   - `search.php#L18` filters `WHERE status = 'publish'` without checking `post_type = 'page'`, allowing `artwork-76` (`post_id=1276`) and `artwork-77` (`post_id=1277`) to appear in search results linking to `page.php?slug=artwork-76` (which renders an empty `standard_page.php`!).

### 6.3 URL-Encoded vs Decoded Slugs & `page.php` Double-Encoding Trap

- All **5 Editorial Essays** store **lowercase ASCII percent-encoding** verbatim in `content.slug` (e.g. `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa`), while all other 67 published rows use ASCII kebab/alphanumeric slugs.
- Because PHP automatically URL-decodes `$_GET['slug']` once:
  - Visiting `page.php?slug=%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa` (double-encoded — emitted by `search.php` via `urlencode()` and `js/home.js` via `encodeURIComponent()`) decodes once to `%d8%aa...` and **succeeds (200)**.
  - Visiting `page.php?slug=%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa` (single-encoded) OR `page.php?slug=تقديمات` (UTF-8 Arabic) decodes to raw UTF-8 `تقديمات` and **404s** against `database.sqlite`!
- Furthermore, `post_id=1194` has `title='نبذة-عن-الفنان'` but `slug='%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86'` (`بذة-عن-الفنان`, missing `ن`).
- **Redirect Rule**: Normalize incoming `?slug=` by iteratively decoding up to twice (`rawurldecode`) and matching case-insensitively against a canonical redirect map that includes both `بذة-عن-الفنان` and `نبذة-عن-الفنان`.

### 6.4 `cover_landscape_class()` Dimensions Across All 8 Publications

`includes/functions.php#L86-L91` adds CSS class `cover-landscape` when `width > height`:

| Publication | Cover File | Pixel Dimensions | Aspect Ratio | `cover_landscape_class()` |
|---|---|---|---:|---|
| 3 Books (`books` `post_id=186`) | `5-1.png`, `1.png`, `untitled-design92.png` | `752 × 1080` | `0.696` | `''` (portrait) |
| Diwans #1–#4 (`dawawin` `post_id=172`) | `untitled-design91.png`, `2-3.png`, `4-1.png`, `3-1.png` | `752 × 1080` | `0.696` | `''` (portrait) |
| **Diwan #5 (`حوارية شعرية`)** | `2025/02/photo_2025-02-18_20-55-06.jpg` | **`560 × 420`** | **`1.333`** | **`' cover-landscape'`** (landscape) |

> **Importer Rule**: Store cover `width` and `height` (or `is_landscape_cover` boolean) on `Publication` records during import instead of running `@getimagesize()` on every request.

### 6.5 `templates/hubs/about.php` vs DB `about` (`post_id=1`) & `index.php` Diff

| Field / Section | DB `about` (`post_id=1`) | `templates/hubs/about.php` (+ `index.php`) | Diff / Action |
|---|---|---|---|
| Author Name | `د/ عبد الكريم عبد الله الشويطر` | `د. عبد الكريم عبد الله الشويطر` | Standardized `د/` → `د.` |
| Birth Date & Status | `١٩٥٠/٧/٢٤` · `متزوج وأب لأربعة أبناء وثلاث بنات` | Exact match | Preserve Eastern Arabic numerals as authored |
| Bio Text (4 paragraphs) | 4 `<p>` blocks (with `<br>` separators; minor typos: missing `.` after `١٩٧٨/٦/٢٦` and `الباطنية`, spacing `العاصمة( بنين وبنات)`) | Same exact prose cleanly split into 4 paragraphs with fixed punctuation (`العاصمة (بنين وبنات)`, trailing periods) | Import cleaned text from `about.php` (zero biographical facts lost) |
| Portrait Image | `2025/01/untitled-320-x-480-px-640-x-960-px.png` | `about.php` passes `.webp` to `picture()`; `index.php` passes `.png` to `picture()` | Use canonical PNG/WebP pair (`2025/01/untitled-320-x-480-px-640-x-960-px.{png,webp}`) |
| Baked-in WP Header/Footer | Contains full WP navigation menu (`ref:152`), Facebook link `https://www.facebook.com/TAMIM.ALSHOWAITER` (typo label `Facbook`, `url:"#"`, real URL stuck in `rel`!), `صنعاء-إب`, `1971`, developer email `mohammednajibalkainae@gmail.com`, `تاريخ التطوير 2025` | Stripped completely in `about.php` | Discard WP theme chrome; confirm whether Facebook link should be discarded or kept |
| Homepage Curated Quotes & Stats | **Not in `about` row** (quote #1 `أنا لست أزعم...` appears in `articles30` `post_id=579`; quote #3 `جوهر التفكير عندنا...` appears in `articles9` `post_id=415`; quote #2 `لغتنا العربية هي كائن حي...` is **not in `database.sqlite` at all**) | Hardcoded in `index.php#L106-L134` (stats: `40`, `10` books [actual DB count is 8 Publications], `500` poems [actual verse blocks: 1,487], `$art_count` = 77) and `index.php#L201-L209` (3 quotes) + `js/home-scroll.js#L58` (typing phrases) | Seed the 3 quotes + career stats as structured `Author Profile` fields so nothing is lost when removing hardcoded PHP |

### 6.6 `templates/hubs/interviews.php` vs DB `interviews` (`post_id=199`) Diff — **Title-Shift Bug!**

| # | YouTube ID | DB `interviews` (`post_id=199`) Raw URL & Heading | `templates/hubs/interviews.php` Hardcoded Title & Description | Discrepancy |
|---:|---|---|---|---|
| 1 | `VchLP1GqaNY` | `https://youtube.com/watch?v=VchLP1GqaNY&si=gTmotF1xqw36imGY`<br>`لقاء مع قناة اليمن اليوم` | `لقاء مع قناة اليمن اليوم` | Match (template adds curated `desc`) |
| 2 | `IWlOCrm_pjY` | `https://www.youtube.com/watch?v=IWlOCrm_pjY`<br>`مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر(1)` | `مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (1)` | Match (added space before `(1)`) |
| 3 | `i3TO7dkGChQ` | `https://www.youtube.com/watch?v=i3TO7dkGChQ&t=45s`<br>`مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)` | `مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)` | **`&t=45s` start-time offset dropped** in template |
| 4 | **`R4omI4bdb0U`** | `https://www.youtube.com/watch?v=R4omI4bdb0Uر` *(trailing Arabic `ر` typo broke WP oEmbed!)*<br>**`مقابلة الأديب الطبيب الشاعر عبد الكريم الشويطر(3)`** | **`مقابلة عن الغبار للطبيب عبد الكريم الشويطر`**<br>`حديث الدكتور عن قصيدة الغبار وتجربته الشعرية` | **SHIFT BUG**: Template dropped Part (3) title and put Video #5's title onto Video #4! |
| 5 | **`PwmfcpRjaa0`** | `https://www.youtube.com/watch?v=PwmfcpRjaa0`<br>**`مقابلة عن الغبار للطبيب عبد الكريم الشويطر`** | **`مقتطفات من قصيدة إب الجميلة`**<br>`من أجمل ما كتبه الشاعر عن مدينة إب اليمنية` | **SHIFT BUG**: Template replaced `مقابلة عن الغبار` with invented `مقتطفات من قصيدة إب الجميلة`! |
| 6 | `BZu6RycJ9pU` | `https://www.youtube.com/watch?v=BZu6RycJ9pU`<br>`مختارات من قصيدة إب الجميلة` | `مختارات من قصيدة إب الجميلة` | Match |
| 7 | `jBCwrSBnacc` | `https://www.youtube.com/watch?v=jBCwrSBnacc`<br>`ألبوم مدينة.. اليمن-إب` | `ألبوم مدينة.. اليمن-إب` | Match |
| 8 | `vEgxSOI1qmI` | `https://www.youtube.com/watch?v=vEgxSOI1qmI`<br>`مقتطفات من قصيدة إب الجميلة للشاعر الدكتور عبدالكريم الشويطر` | `مقتطفات من قصيدة إب الجميلة للشاعر الدكتور عبدالكريم الشويطر` | Match |

*(DB `post_id=199` also embeds 11 empty anchor tags `<a href="https://www.youtube.com/@tamimalshowaiter"></a>` [×8] and `<a href="https://www.youtube.com/@Abumhawesh"></a>` [×3], indicating the source YouTube channels.)*

> **Importer Action**: Verify actual YouTube video titles for `R4omI4bdb0U` and `PwmfcpRjaa0` before cutover; do NOT blindly trust `interviews.php`'s shifted array without verifying against DB `post_id=199` (where `R4omI4bdb0U` is Part 3 and `PwmfcpRjaa0` is `الغبار`), and strip the trailing Arabic `ر` from `R4omI4bdb0Uر`.

### 6.7 `art_works.php` (77 Attachments) vs DB `art-works` HTML (47 Curated Images) & `AI-Refind Arts` (`1.png`/`2.png`)

- `templates/hubs/art_works.php#L10-L16` ignores `art-works` (`post_id=25`) HTML and loads **77** `attachment` rows where `post_parent = 25`:
  - `75` WordPress `inherit` attachments (`40 png` + `35 jpg`, `0` byte duplicates).
  - `2` manually inserted `publish` attachments (`post_id=1276` `2025/01/1.webp` and `post_id=1277` `2025/01/2.webp`, commit `b619511`) whose pixel dimensions are **`440×585`** — the **exact dimensions of `AI-Refind Arts/3.png`..`23.png`**, where `1.png` and `2.png` are missing! (Their PNG originals `2025/01/1.png` and `2025/01/2.png` also sit on disk.)
- Meanwhile, `art-works` (`post_id=25`) HTML contains **47** curated images labeled `لوحة1`..`لوحة47`:
  - Only **16** of those 47 are in `post_parent=25`.
  - **31** are **NOT rendered by `art_works.php`**: **24** are `-edited` / cropped March 2025 WhatsApp/painting images stored as `attachment` rows with `post_parent = 0` (`post_id=1092..1171`), and **7** (`2025/03/img-20250308-wa0018.jpg`, `2025/03/img-20250304-wa0024-1.jpg`, `2025/01/untitled-design{58-1,68-2,72-2,73-1,76-1}.png`) have **no attachment row in `database.sqlite` at all** (though the files exist on disk with WebP pairs).
- **Importer Decision**: Preserve the exact 77-item live gallery parity from `post_parent=25` for Phase 1 (per ADR 0003), while flagging the 31 edited versions from `post_id=25` HTML and the `1.png`/`2.png` `440×585` placement for future curation rather than silently deleting them from the archive backup.

### 6.8 Legacy Runtime Cleaner Bugs (`includes/functions.php`) & Draft Audio Mismatches

1. **Unclosed `<picture>` bug** (`includes/functions.php#L130-L133`): `fix_images_to_picture()` prepends `<picture><source ...><source ...>` before `<img ...>` and **never appends `</picture>`**! (Only masked today because `standard_page.php` renders pages with 0 `<img>` tags, while `books`/`diwans`/`art_works`/`about` bypass `fix_images_to_picture()`.)
2. **Broken `.wp-block-buttons` stripper on all 26 `Poetry Letters`** (`includes/functions.php#L147`): Regex `/<div class="wp-block-buttons[^"]*">[\s\S]*?<\/div>\s*<\/div>\s*/` requires `>` immediately after `class="..."`, failing on all 26 `Poetry Letter` rows because they include `style="border-style:none;border-width:0px;border-radius:0px"` before `>`.
3. **Broken `.article-author` wrapper** (`includes/functions.php#L156-L159`): Regex `/(<p class="has-text-align-center[^"]*"[^>]*>[^<]*<\/p>\s*)+$/` forbids `<` inside `<p>`, so it matches **0 of 30 `Articles`** and **0 of 5 `Editorial Essays`** (all of whose signatures contain `<strong>` or `<br>`), and **only accidentally wraps the last paragraph of `privacy-policy` (`3/2025`)**!
4. **Incomplete `fix_content_links()`** (`includes/functions.php#L137-L143`): Only rewrites `https?://abdulkarimshowaiter.wordpress.com/([a-zA-Z0-9_-]+)/?` — fails on percent-encoded `%xx` slugs, raw Arabic slugs, bare root URLs, schemeless URLs, and `abdulkarymalshowaiter.com`.
5. **Dead divergent helper** (`includes/functions.php#L261-L295`): `render_literature_hub()` is unused and assigns **different card thumbnails** (`articles` ↔ `dawawin` swapped, `books` & `poems` wrong) than `templates/hubs/literature.php`.
6. **Draft `قصائد مسجلة` (`post_id=1210`) audio mismatches** (important if audio is revisited in Phase 2):
   - Heading `-ديوان رحيل (ا،ب،ت،ث)` duplicates `id:1236` (`دائرة الملح`).
   - Headings `-ديوان رحيل(ط، ظ، ع،غ)` and `-ديوان رحيل(ف،ق،ك،ل)` have their audio `src` swapped (`id:1253` `_32` vs `id:1251` `_31`).
   - Heading `-ديوان رحيل(ن)` embeds `id:1258` (`رسالة وحدوية الى عدن`) instead of its real file `id:1255` (`ديوان رحيل(ن)_23.m4a`).
   - Heading `-رسالة وحدوية الى عدن` is duplicated twice (`id:1258` embedded 3×), leaving 4 audio attachments (`post_id=1255, 1259, 1260, 1261`) unembedded.

---

## 7. Actionable Specification for Importer, HTML Cleaner & `301` Redirect Matrix

### 7.1 Legacy Importer Checklist

1. **Source of Truth per Entity**:
   - `Author Profile`: Cleaned bio/metadata from `templates/hubs/about.php` + 3 curated quotes from `index.php` + portrait `2025/01/untitled-320-x-480-px-640-x-960-px.{png,webp}`.
   - `Books` (3) & `Diwans` (5): Parse `.wp-block-column` from `post_id=186` & `post_id=172`; normalize double-space in Book #3 title (`الأعراض والعلامات الطبية - كتاب طبي`); persist `cover_width`, `cover_height`, `is_landscape_cover`, `pdf_path`, `pdf_size_bytes`.
   - `Articles` (30): Import `slug LIKE 'articles%' AND slug != 'articles'`; take display titles & canonical `1..30` order from `articles` (`post_id=468`) grid HTML (fixing `articles24-2` before `articles25-2`); parse optional written date & signature from trailing centered `<p>` blocks.
   - `Editorial Essays` (5): Import `post_id IN (1060, 1185, 1194, 1200, 1275)`; store clean UTF-8 slug (`تقديمات`, `مقدمة-تعريفية`, `نبذة-عن-الفنان`, `مقدمة-المختارات`, `دراسة-نقدية`) plus `legacy_slug` (`%d8%a8%d8%b0%d8%a9-...` etc.) and contextual section association.
   - `Poetry Letters` (26): Import `slug LIKE 'poems%' AND slug != 'poems'` (**strictly excluding `title LIKE '%حرف%'`**); assign canonical Arabic alphabet `sort_order` (`1..26`, matching the numeric prefix of `poemsN`); strip `حرف_` prefix for display.
   - `Artworks` (77): Import `post_parent=25 AND post_type='attachment' ORDER BY post_id ASC` (both `inherit` and `publish` statuses; normalize `attachment_url` to relative path). Keep `post_id=25` HTML's 31 edited variants documented separately.
   - `AI Portraits` (21): Import numerically sorted `AI-Refind Arts/3.png..23.png` and generate WebP pairs for all 21.
   - `Interviews` (8): Import from `post_id=199` + curated descriptions, **after verifying Video #4 (`R4omI4bdb0U`) and Video #5 (`PwmfcpRjaa0`) titles against YouTube** and stripping the `ر` typo from `R4omI4bdb0Uر`.
   - `Privacy Policy` (1): Import `post_id=195`.
   - **Exclude from Phase 1**: Draft `post_id=1210`, all 24 audio files (`192.04 MB`), 49 truly orphaned files (`11.46 MB`), 2 duplicate PDFs + 1 `.doc`, `js/pdfjs/`, and `css/pdf-reader*`.

### 7.2 HTML Cleaner Specification (One-Time Import Transform, Not Runtime Regexes)

Run a deterministic DOM-based cleaner (PHP `DOMDocument` / `Dom\HTMLDocument` on PHP 8.4/8.5) on `Article`, `Editorial Essay`, `Poetry Letter`, and `Privacy Policy` bodies during import:
1. Strip all Gutenberg comments (`<!-- wp:... -->` including `wp:block {"ref":511}` and `{"ref":512}`).
2. Remove `.wp-block-buttons` containers (regardless of extra attributes like `style="..."`) and `.wp-block-spacer` divs.
3. Collapse redundant nested and adjacent `<strong>` / `<b>` tags (`<strong><strong>x</strong></strong>` → `<strong>x</strong>`, `<b>` → `<strong>`, remove empty `<strong></strong>` / `<mark>` wrappers).
4. Strip inline `style="..."` and WordPress layout classes (`has-x-large-font-size`, `has-theme-*`, `wp-block-*` except semantic `wp-block-verse` / poem class) while preserving semantic alignment where intentional (`has-text-align-center` on poem titles & author signatures) and preserving `<ol>`, `<ul>`, `<li>`, `<pre>`, `<br>`, `<em>`, `<strong>`.
5. Trim trailing orphan `<br>` tags at the end of blocks (`Editorial Essays` `1185, 1194, 1275` and `Poetry Letters` `poems1..26`).
6. Preserve `fix_content_dashes()` RTL dash handling (or handle in clean HTML/CSS) and wrap extracted author/date footers reliably using DOM inspection (not `[^<]*` regex).
7. Enforce strict HTML allowlist validation + zero leftover `wordpress.com` / `abdulkarymalshowaiter.com` URLs in automated Pest importer tests.

### 7.3 Complete `301` Redirect Matrix (Zero Broken Links)

All legacy URLs MUST return `301 Moved Permanently` (preserving safe query handling, case-insensitive slug lookup, and up to 2× `rawurldecode` normalization):

| Legacy URL Pattern | Scope / Variants to Match | Target Domain Route (Canonical) |
|---|---|---|
| `/index.php` | Exact | `/` (Homepage) |
| `/page.php?slug=about` | + `/about`, `/about/` | Author Profile route |
| `/page.php?slug=literature-works` | + `/literature-works/` | Literature Hub route |
| `/page.php?slug=books` | + `/Books/`, `/books/` *(case-insensitive!)* | Books Hub route |
| `/page.php?slug=dawawin` | + `/dawawin/` | Diwans Hub route |
| `/page.php?slug=articles` | + `/articles/` | Articles Hub route |
| `/page.php?slug=articles{1..23,26..30}` | + `/articles{N}/` | Individual `Article` route |
| `/page.php?slug=articles24-2`, `articles25-2` | + unsuffixed aliases `articles24`, `articles25` | Individual `Article` #24 (`الديماغوجية`) & #25 (`محمية محافظة إب`) |
| `/page.php?slug=poems` | + `/poems/` | Poetry Anthology Hub route |
| `/page.php?slug=poems{1..8,11,12,14..17,19,21..24,26}` | + `/poems{N}/` | Individual `Poetry Letter` route |
| `/page.php?slug=poems{9,10,13,18,20,25}-2` | **+ unsuffixed `/poems{9,10,13,18,20,25}/` & `?slug=poems{9,10,13,18,20,25}`** *(linked in `post_id=222`!)* | Corresponding `Poetry Letter` route (`ر، ز، ص، غ، ق، هـ`) |
| `/page.php?slug=art-works` | + `/art-works/` | Artworks Gallery route |
| `/page.php?slug=ai-portraits` | + `/ai-portraits/` | AI Portraits Gallery route |
| `/page.php?slug=interviews` | + `/interviews/` | Interviews Hub route |
| `/page.php?slug=contact-us` | + `/contact-us/` | Inquiries Contact route |
| `/page.php?slug=privacy-policy` | + `/privacy-policy/` | Privacy Policy route |
| `/page.php?slug=<Editorial Essay>` | Match **all 3 encodings** for each of the 5 essays: (1) double-encoded `%25d8%25...` (emitted by legacy `search.php` & `home.js`), (2) single-encoded `%d8%...`, (3) decoded UTF-8 Arabic — **plus BOTH `بذة-عن-الفنان` (actual DB slug) and `نبذة-عن-الفنان` (DB title), and BOTH `دراسة_نقدية` (underscore) and `دراسة-نقدية` (hyphen)** | Corresponding `Editorial Essay` route |
| `/pdf-reader.php?file=2025/02/<hex>.pdf[&from=...]` | Map all 8 live Publication PDF paths | Publication reader route for matching `Book` / `Diwan` |
| `/download.php?file=2025/02/<hex>.pdf[&name=...]` | Map all 8 live Publication PDF paths | Publication download route for matching `Book` / `Diwan` |
| `/api.php` & `/search.php` | Legacy JSON endpoints | Either redirect or replace cleanly via Laravel JSON search / pagination routes |
| `/page.php?slug=artwork-76`, `artwork-77` | Previously leaked via `search.php` | `301` → Artworks Gallery route (prevents 404 from any indexed search hit) |
