# Pre-Migration Legacy Characterization Baseline

- **Ticket**: Issue #6 (`alyounko/abdulkarimshowaiter`)
- **Captured At (UTC)**: `2026-12-27T00:59:05+00:00`
- **Git `HEAD`**: `7f75b0ef28c2bef4b7a333e8a999cd73e04c9493` (captured against the live pre-migration raw-PHP working tree; zero files modified)
- **Runtime**: PHP `8.5.13` built-in server (`http://127.0.0.1:18923`, terminated immediately after capture)
- **Machine-Readable Companion**: [`legacy-characterization-baseline.json`](./legacy-characterization-baseline.json)
- **Integrity Verification**: `database.sqlite` (`2469888` B, SHA-256 `2b161d8429d7dad34f3b1fd847833fbddc7c1a035a952eeeb5bd43993f4bd0d0`) and `data/contact-messages.txt` (`617` B, mtime `2026-08-05T23:42:36+00:00`, SHA-256 `8aa483aba365624a62892756b39f13f6c927e86ad94008b5940051786e910feb`) confirmed **unchanged** before and after execution.

---

## Executive Summary & Test Seams

Following *Working Effectively with Legacy Code* (characterize current observable behavior before changing code; separate behavior-to-preserve from documented legacy quirks), this baseline records an automated end-to-end HTTP + SQLite + filesystem observation of the live raw-PHP site so upcoming Laravel HTTP parity tests and importer verification suites have an exact, repeatable reference.

| Surface | Probes Executed | Observed Baseline Result | Notable Legacy Quirks Documented |
|---|---:|---|---|
| Homepage (`GET /`) | 1 | HTTP `200`, `art_count` `data-target="77"`, 3 hubs, 3-slide quote carousel, 6 navbar links | `index.php` counts `post_parent=25` attachments (`77`), including `artwork-76`/`artwork-77` |
| Published pages (`GET /page.php?slug=...`) | 72 (+5 raw +2 404 +2 att) | **72/72** HTTP `200` with `urlencode(slug)`; `nonexistent-404-test` -> HTTP `404` | **5/5** percent-encoded Editorial Essay slugs **404** when sent single-encoded (require double-encoding `%25d8%25...`); `poems` renders **27** cards (hijacks `articles16`); `artwork-76`/`artwork-77` return `200` with empty body |
| Pagination API (`GET /api.php`) | 7 pages | **62** total items across 6 non-empty pages (`12×5 + 2`), page 7 returns `[]` | Leaks **32** non-Article pages (`26` Poetry Letters + `5` Editorial Essays + `ai-portraits`) alongside the `30` Articles |
| Global Search (`GET /search.php`) | 5 queries | `إب`: `15`, `الشعر`: `15`, `a`: `0` (`[]`), `artwork`: `0` (`[]`), `لوحة`: `6` | Missing `post_type='page'` filter leaks `artwork-76` & `artwork-77` on Arabic title query `لوحة` (not on ASCII slug query `artwork`) |
| PDF Reader (`GET /pdf-reader.php`) | 8 live + 3 invalid | **8/8** HTTP `200` with reachable `HEAD 200` PDF iframe; `../database.sqlite` -> HTTP `302` to `page.php?slug=books` | Toolbar title stays default `الكتاب` because hex-encoded filenames contain no Arabic codepoints |
| PDF Download (`GET /download.php`) | 8 live + 3 invalid | **8/8** HTTP `200`, `application/pdf`, exact `Content-Length`, RFC 5987 `Content-Disposition`, SHA-256 **100%** disk match; `../database.sqlite` -> HTTP `400` | `nonexistent` valid-pattern PDF returns `404` |
| View Switcher (`/?view=...`) | 7 stateful steps | Cookie session toggles `html.view-mobile`, `html.view-desktop` (`width=1140`), and `natural` cleanly across `/` & `/page.php` | Session-backed (`PHPSESSID`) plus client `localStorage` |
| Contact Form (`/page.php?slug=contact-us`) | 1 GET + 2 empty POST | GET `200` with 64-hex CSRF token; empty POSTs return `200` with Arabic error banner + 3 field errors; `contact-messages.txt` **untouched** | Missing CSRF error is collected in `$errors` but not displayed separately from generic banner |
| Legacy Inventory Manifest | DB + `2025/` + `AI-Refind Arts/` | Books `3`, Diwans `5`, Articles `30`, Editorial Essays `5`, Poetry Letters `26`, Artworks `77`, AI Portraits `21`, Interviews `8`, Author Profile `1`, Privacy Policy `1` | `AI-Refind Arts/` has 21 PNGs and **0** WebPs; `2025/` has 15 PDFs (`8` live + `7` auxiliary/duplicate) |

---

## 1. Homepage (`GET /`)

- **HTTP Status**: `200` (`text/html; charset=UTF-8`)
- **`<title>`**: `موقع د.عبد الكريم الشويطر`
- **`<h1>`**: `د. عبد الكريم الشويطر`
- **Document Attributes**: `lang="ar"`, `dir="rtl"`, `class=none`, viewport `width=device-width, initial-scale=1.0`
- **`$art_count` Stat Target**: `data-target="77"` (`لوحة فنية`)
- **All 4 Stats Counters**: `عاماً من الإبداع` = `40`, `كتاب مطبوع` = `10`, `قصيدة ونابغة` = `500`, `لوحة فنية` = `77`
- **Navbar Menu Pages (6)**: `about` (نبذة), `literature-works` (الأعمال_الأدبية), `art-works` (الأعمال_الفنية), `interviews` (المقابلات), `contact-us` (تواصل_معنا), `privacy-policy` (سياسة_الخصوصية)
- **Featured Hubs (3)**: `literature-works` (الأدب, image `2025/02/5-1.webp`), `art-works` (الفن التشكيلي, image `2025/01/untitled-design31.png`), `ai-portraits` (تحوُّلات فنية بالذكاء الاصطناعي, image `AI-Refind Arts/3.png`)
- **Quote Carousel (`#quoteCarousel` inside `#quotePinWrapper`)**: `3` slides, `3` dots:
  1. أنا لست أزعمُ، أنني إلاّ فتىً ولدتهُ أمٌّ، إسمها إبُّ الجميلة
  2. لغتنا العربية هي كائن حي، والحروف ما هي إلا رموز شخصيات وقاموس مشاعر وأحاسيس
  3. جوهر التفكير عندنا هو العاطفة، أو إن شئت فقل الحب، حب الشيء الذي نفكر فيه
- **Articles Section**: `#articles`, `#articles-container`, `#load-more-btn`, `#totalItemsBadge` all present.
- **Visible Text**: `2689` bytes (`1478` chars), SHA-256 `b301b86ae9d1894f68124b00357ba6931631a0c20d6a541fe14b3dc97b5474d2`

---

## 2. Public Pages (`GET /page.php?slug=<slug>`)

### 2.1 Normalization Specification

- **Visible Text (`visible_text_*`)**: Parse response HTML with libxml UTF-8 `DOMDocument`, strip `<script>`, `<style>`, `<noscript>`, extract `<body>` `textContent` (whole document for fragments), collapse `/\s+/u` to single ASCII space, `trim()`, then compute UTF-8 byte length and SHA-256 (footer year `2026`).
- **Content Body Text (`content_body_text_*`)**: Identical normalization scoped to `.content-body` on `standard_page.php` pages so content-only migration tests remain invariant to header/footer markup.

### 2.2 All 72 Published `page` Rows (`urlencode($slug)`)

All **72/72** published rows returned HTTP `200` when requested with `urlencode($row['slug'])`. Full SHA-256 hashes (both `visible_text_sha256` and `content_body_text_sha256`) live in [`legacy-characterization-baseline.json`](./legacy-characterization-baseline.json).

| # | `post_id` | Category | Slug | HTTP | `<title>` | `<h1>` | Visible Bytes | Visible SHA-256 (prefix) |
|---:|---:|---|---|---:|---|---|---:|---|
| 1 | 1 | `author_profile` | `about` | `200` | نبذة - د.عبد الكريم الشويطر | نبذة عن الدكتور | 3226 | `c3c04dd7fea88c47…` |
| 2 | 25 | `structural_hub` | `art-works` | `200` | الأعمال_الفنية - د.عبد الكريم الشويطر | الأعمال الفنية | 1554 | `33471a68ffae555d…` |
| 3 | 156 | `structural_hub` | `literature-works` | `200` | الأعمال_الأدبية - د.عبد الكريم الشويطر | مجموعة أعمال د.عبد الكريم الشويطر الأدبية | 1197 | `071b46ef30c355f5…` |
| 4 | 172 | `structural_hub` | `dawawin` | `200` | الدواوين - د.عبد الكريم الشويطر | الدواوين | 898 | `fec9a3f3b85ccc52…` |
| 5 | 186 | `structural_hub` | `books` | `200` | الكتب - د.عبد الكريم الشويطر | الكتب | 808 | `52402211f32f02c9…` |
| 6 | 195 | `privacy_policy` | `privacy-policy` | `200` | سياسة_الخصوصية - د.عبد الكريم الشويطر | سياسة الخصوصية | 4989 | `b763ed71d8f2033a…` |
| 7 | 197 | `structural_hub` | `contact-us` | `200` | تواصل_معنا - د.عبد الكريم الشويطر | للتواصل مع إدارة الموقع | 709 | `1a8ced32b36fb917…` |
| 8 | 199 | `structural_hub` | `interviews` | `200` | المقابلات - د.عبد الكريم الشويطر | المقابلات المرئية | 2170 | `ab409357127c7c41…` |
| 9 | 222 | `structural_hub` | `poems` | `200` | مختارات - د.عبد الكريم الشويطر | مختارات من الشعر العربي | 990 | `308e9bb18a622381…` |
| 10 | 263 | `poetry_letter` | `poems1` | `200` | حرف_الألف - د.عبد الكريم الشويطر | حرف_الألف | 7430 | `857f452ff88e62c7…` |
| 11 | 288 | `poetry_letter` | `poems2` | `200` | حرف_الباء - د.عبد الكريم الشويطر | حرف_الباء | 24216 | `13aa6825543f99ce…` |
| 12 | 290 | `poetry_letter` | `poems3` | `200` | حرف_التاء - د.عبد الكريم الشويطر | حرف_التاء | 915 | `24463f2522cc4b28…` |
| 13 | 296 | `poetry_letter` | `poems4` | `200` | حرف_الجيم - د.عبد الكريم الشويطر | حرف_الجيم | 22803 | `c5e0ecbad02d4812…` |
| 14 | 298 | `poetry_letter` | `poems5` | `200` | حرف_الحاء - د.عبد الكريم الشويطر | حرف_الحاء | 71495 | `6ac1cf845bd9f7bf…` |
| 15 | 302 | `poetry_letter` | `poems6` | `200` | حرف_الخاء - د.عبد الكريم الشويطر | حرف_الخاء | 29251 | `42883d4451a7c1dd…` |
| 16 | 306 | `poetry_letter` | `poems8` | `200` | حرف_الذال - د.عبد الكريم الشويطر | حرف_الذال | 4455 | `1bc680c755250a98…` |
| 17 | 309 | `poetry_letter` | `poems7` | `200` | حرف_الدال - د.عبد الكريم الشويطر | حرف_الدال | 39121 | `c8d651579c43380f…` |
| 18 | 313 | `poetry_letter` | `poems10-2` | `200` | حرف_الزاي - د.عبد الكريم الشويطر | حرف_الزاي | 7051 | `5101fe14d80a9c76…` |
| 19 | 315 | `poetry_letter` | `poems11` | `200` | حرف_السين - د.عبد الكريم الشويطر | حرف_السين | 22091 | `1e96fe0fd1c9a0b3…` |
| 20 | 318 | `poetry_letter` | `poems9-2` | `200` | حرف_الراء - د.عبد الكريم الشويطر | حرف_الراء | 34088 | `c7870291cb747332…` |
| 21 | 323 | `poetry_letter` | `poems12` | `200` | حرف_الشين - د.عبد الكريم الشويطر | حرف_الشين | 24679 | `76ded6c09b1302ab…` |
| 22 | 327 | `poetry_letter` | `poems14` | `200` | حرف_الضاد - د.عبد الكريم الشويطر | حرف_الضاد | 2069 | `4f693082254113b4…` |
| 23 | 330 | `poetry_letter` | `poems13-2` | `200` | حرف_الصاد - د.عبد الكريم الشويطر | حرف_الصاد | 19477 | `bf0adf6468e697eb…` |
| 24 | 336 | `poetry_letter` | `poems16` | `200` | حرف_الظاء - د.عبد الكريم الشويطر | حرف_الظاء | 6969 | `c28ccf729c128367…` |
| 25 | 338 | `poetry_letter` | `poems15` | `200` | حرف_الطاء - د.عبد الكريم الشويطر | حرف_الطاء | 10649 | `ae0d986868760d2f…` |
| 26 | 340 | `poetry_letter` | `poems17` | `200` | حرف_العين - د.عبد الكريم الشويطر | حرف_العين | 20011 | `e284f9d1c2cbadec…` |
| 27 | 342 | `poetry_letter` | `poems19` | `200` | حرف_الفاء - د.عبد الكريم الشويطر | حرف_الفاء | 8724 | `bc29266888240f19…` |
| 28 | 344 | `poetry_letter` | `poems18-2` | `200` | حرف_الغين - د.عبد الكريم الشويطر | حرف_الغين | 5481 | `8f5193c6c734a122…` |
| 29 | 346 | `poetry_letter` | `poems22` | `200` | حرف_اللام - د.عبد الكريم الشويطر | حرف_اللام | 12077 | `97816b93d5eac152…` |
| 30 | 348 | `poetry_letter` | `poems21` | `200` | حرف_الكاف - د.عبد الكريم الشويطر | حرف_الكاف | 1422 | `2302822e8c35ab02…` |
| 31 | 351 | `poetry_letter` | `poems20-2` | `200` | حرف_القاف - د.عبد الكريم الشويطر | حرف_القاف | 21845 | `3c1df28ea723ed37…` |
| 32 | 357 | `poetry_letter` | `poems23` | `200` | حرف_الميم - د.عبد الكريم الشويطر | حرف_الميم | 25936 | `fd9e16f8626e52f7…` |
| 33 | 359 | `poetry_letter` | `poems24` | `200` | حرف_النون - د.عبد الكريم الشويطر | حرف_النون | 44870 | `f5f4fe5fd8dab379…` |
| 34 | 371 | `poetry_letter` | `poems26` | `200` | حرف_الواو - د.عبد الكريم الشويطر | حرف_الواو | 9964 | `01891806dc04d337…` |
| 35 | 373 | `poetry_letter` | `poems25-2` | `200` | حرف_الهاء - د.عبد الكريم الشويطر | حرف_الهاء | 14934 | `94d65495d098ff20…` |
| 36 | 396 | `article` | `articles1` | `200` | يحيى_الشعيبي - د.عبد الكريم الشويطر | يحيى_الشعيبي | 5362 | `b3f8cc666eacf1ec…` |
| 37 | 399 | `article` | `articles2` | `200` | محمد_الربادي - د.عبد الكريم الشويطر | محمد_الربادي | 7992 | `1e85fa4df661b44f…` |
| 38 | 401 | `article` | `articles3` | `200` | فترة_المراهقة - د.عبد الكريم الشويطر | فترة_المراهقة | 3155 | `482b4c9d0306f2f9…` |
| 39 | 403 | `article` | `articles4` | `200` | الفتنة - د.عبد الكريم الشويطر | الفتنة | 2261 | `c999bba0b8f74dbb…` |
| 40 | 405 | `article` | `articles5` | `200` | المسميات - د.عبد الكريم الشويطر | المسميات | 2545 | `693d6d436e120942…` |
| 41 | 407 | `article` | `articles6` | `200` | الغنائية_في_الشعر - د.عبد الكريم الشويطر | الغنائية_في_الشعر | 3166 | `7d28474105fa7a7a…` |
| 42 | 409 | `article` | `articles7` | `200` | عقدة_الاختيار - د.عبد الكريم الشويطر | عقدة_الاختيار | 3701 | `b7409c89dde0010f…` |
| 43 | 413 | `article` | `articles8` | `200` | الحلول_والاتحاد - د.عبد الكريم الشويطر | الحلول_والاتحاد | 2588 | `6236af163df96955…` |
| 44 | 415 | `article` | `articles9` | `200` | الأصول_الوراثية - د.عبد الكريم الشويطر | الأصول_الوراثية | 5180 | `477fb256bb4a20fd…` |
| 45 | 418 | `article` | `articles10` | `200` | حسن_الخلق - د.عبد الكريم الشويطر | حسن_الخلق | 3762 | `32e68652d3a59e23…` |
| 46 | 420 | `article` | `articles11` | `200` | أحداث_غزة - د.عبد الكريم الشويطر | أحداث_غزة | 3746 | `9f3e4a15dfa59d23…` |
| 47 | 423 | `article` | `articles12` | `200` | الصوفية - د.عبد الكريم الشويطر | الصوفية | 6251 | `0014d6db38e6efc4…` |
| 48 | 426 | `article` | `articles13` | `200` | ثقافة_الوصول - د.عبد الكريم الشويطر | ثقافة_الوصول | 5609 | `6f99e926eeee071f…` |
| 49 | 428 | `article` | `articles14` | `200` | الأنس_ينفجر - د.عبد الكريم الشويطر | الأنس_ينفجر | 5968 | `734391d961f2cc6a…` |
| 50 | 430 | `article` | `articles15` | `200` | الفيس_بوك - د.عبد الكريم الشويطر | الفيس_بوك | 2389 | `a2dfc4841f04c751…` |
| 51 | 432 | `article` | `articles16` | `200` | الحرف_الجديد - د.عبد الكريم الشويطر | الحرف_الجديد | 2997 | `3a3ddc524137300e…` |
| 52 | 434 | `article` | `articles17` | `200` | حرب_شعواء - د.عبد الكريم الشويطر | حرب_شعواء | 2914 | `a178f33e34116804…` |
| 53 | 436 | `article` | `articles18` | `200` | السلطة_والمال - د.عبد الكريم الشويطر | السلطة_والمال | 1778 | `db93ca11b13644d9…` |
| 54 | 439 | `article` | `articles19` | `200` | الغباء_السياسي - د.عبد الكريم الشويطر | الغباء_السياسي | 4623 | `68c4c29691485f6a…` |
| 55 | 441 | `article` | `articles20` | `200` | الأفكار_الإلحادية - د.عبد الكريم الشويطر | الأفكار_الإلحادية | 2632 | `3c5b23ebaeb4df8a…` |
| 56 | 444 | `article` | `articles21` | `200` | الشعراء_والمبدعين - د.عبد الكريم الشويطر | الشعراء_والمبدعين | 1572 | `d6a2619ea571cece…` |
| 57 | 446 | `article` | `articles22` | `200` | منهجية_القرآن - د.عبد الكريم الشويطر | منهجية_القرآن | 6953 | `a8c5e8c2699c1599…` |
| 58 | 448 | `article` | `articles23` | `200` | العسكر - د.عبد الكريم الشويطر | العسكر | 3437 | `11a4196d307d89e1…` |
| 59 | 450 | `article` | `articles25-2` | `200` | محمية_إب - د.عبد الكريم الشويطر | محمية_إب | 2802 | `7235ae9ff620d7e3…` |
| 60 | 452 | `article` | `articles24-2` | `200` | الديماغوجية - د.عبد الكريم الشويطر | الديماغوجية | 2367 | `80e664f0caae4f02…` |
| 61 | 454 | `article` | `articles26` | `200` | الضمير - د.عبد الكريم الشويطر | الضمير | 1496 | `c5201635e21e6011…` |
| 62 | 457 | `article` | `articles27` | `200` | باسلامة - د.عبد الكريم الشويطر | باسلامة | 3082 | `b7093a4933a82f54…` |
| 63 | 462 | `article` | `articles28` | `200` | يحيى_الشويطر - د.عبد الكريم الشويطر | يحيى_الشويطر | 16310 | `1fcb53969860cdf9…` |
| 64 | 465 | `article` | `articles29` | `200` | استعمار_المستقبل - د.عبد الكريم الشويطر | استعمار_المستقبل | 1998 | `4069b600b71a8191…` |
| 65 | 468 | `structural_hub` | `articles` | `200` | المقالات - د.عبد الكريم الشويطر | المقالات | 1538 | `32d541bf6c8a8eae…` |
| 66 | 579 | `article` | `articles30` | `200` | محافظة_إب - د.عبد الكريم الشويطر | محافظة_إب | 57090 | `02e5e9a76ae2a3d9…` |
| 67 | 1060 | `editorial_essay` | `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa` | `200` | تقديمات - د.عبد الكريم الشويطر | تقديمات | 24886 | `29d3b75cba6accb7…` |
| 68 | 1185 | `editorial_essay` | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9` | `200` | مقدمة-تعريفية - د.عبد الكريم الشويطر | مقدمة-تعريفية | 8216 | `927409d33e5041fa…` |
| 69 | 1194 | `editorial_essay` | `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86` | `200` | نبذة-عن-الفنان - د.عبد الكريم الشويطر | نبذة-عن-الفنان | 7592 | `79196367c3b63d58…` |
| 70 | 1200 | `editorial_essay` | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa` | `200` | مقدمة-المختارات - د.عبد الكريم الشويطر | مقدمة-المختارات | 8238 | `ad7c3e579a6bcdc0…` |
| 71 | 1275 | `editorial_essay` | `%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9` | `200` | دراسة_نقدية - د.عبد الكريم الشويطر | دراسة_نقدية | 6546 | `347241a93f169d61…` |
| 72 | 1278 | `structural_hub` | `ai-portraits` | `200` | تحوّلات فنية بالذكاء الاصطناعي - د.عبد الكريم الشويطر | تحوُّلات فنية بالذكاء الاصطناعي | 1086 | `7c1669a4efe5909c…` |

#### Hub-Specific Rendered Card Counts Observed

- `art-works`: `artwork_cards_count` = `77`, `count_badge_text` = `77 لوحة`
- `literature-works`: `section_cards_count` = `4`
- `dawawin`: `diwan_cards_count` = `5`
- `books`: `book_cards_count` = `3`
- `interviews`: `interview_cards_count` = `8`
- `poems`: `letter_cards_count` = `27`, `contains_hijacked_articles16` = `true`
- `ai-portraits`: `ai_portrait_cards_count` = `21`, `count_badge_text` = `21 بورتريه`

### 2.3 Legacy Double-Encoding Quirk (5 Percent-Encoded Editorial Essays)

`database.sqlite` stores the 5 Editorial Essay slugs as lowercase percent-encoded ASCII strings (`%d8%...`). Because PHP automatically URL-decodes `$_GET['slug']` once before `get_content_by_slug()` performs an exact SQL `=` match, a standard single-encoded request (`/page.php?slug=%d8%...`) decodes to UTF-8 Arabic and **returns HTTP `404`**, whereas a double-encoded request (`/page.php?slug=%25d8%25...`, produced by `urlencode($row['slug'])`) decodes once to `%d8%...` and **returns HTTP `200`**.

| `post_id` | DB Title | Stored DB Slug | Decoded UTF-8 Slug | Double-Encoded (`%25...`) | Raw / Single-Encoded (`%d8...`) |
|---:|---|---|---|---:|---:|
| 1060 | تقديمات | `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa` | `تقديمات` | `200` | `404` |
| 1185 | مقدمة-تعريفية | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9` | `مقدمة-تعريفية` | `200` | `404` |
| 1194 | نبذة-عن-الفنان | `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86` | `بذة-عن-الفنان` | `200` | `404` |
| 1200 | مقدمة-المختارات | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa` | `مقدمة-المختارات` | `200` | `404` |
| 1275 | دراسة_نقدية | `%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9` | `دراسة_نقدية` | `200` | `404` |

### 2.4 404 Probes & Published Attachment Leak on `page.php`

- `GET /page.php?slug=nonexistent-404-test`: HTTP `404`, `<title>`: none (bare HTML fragment), `<h1>`: `عذراً، الصفحة غير موجودة (404)`, visible bytes `80`, SHA-256 `15d489be262957096654f6a2a5d435aa728a1061ca49371b60b072030811ed06`.
- `GET /page.php` (missing slug): HTTP `404`, `<h1>`: `عذراً، الصفحة غير موجودة (404)`, visible bytes `80`, SHA-256 `15d489be262957096654f6a2a5d435aa728a1061ca49371b60b072030811ed06`.
- **Legacy `post_type` omission quirk**: Because `get_content_by_slug()` omits `AND post_type = 'page'`, the 2 published `attachment` rows also resolve on `page.php` with HTTP `200` and empty `.content-body` (`0` bytes):
  - `GET /page.php?slug=artwork-76` (`post_id=1276`): HTTP `200`, `<h1>`: `لوحة فنية 76`, `.content-body` bytes `0`, visible bytes `487`.
  - `GET /page.php?slug=artwork-77` (`post_id=1277`): HTTP `200`, `<h1>`: `لوحة فنية 77`, `.content-body` bytes `0`, visible bytes `487`.

---

## 3. Articles Pagination API (`GET /api.php?page_num=1..N`)

- **Headers**: `Content-Type: application/json; charset=UTF-8`, `Cache-Control: public, max-age=300`
- **Pagination Summary**: `62` total items across `6` non-empty pages (`limit = 12`); page `7` returns `[]`.
- **Legacy 62-Row Leak Breakdown**: `api.php` excludes only 10 hardcoded slugs and omits `ai-portraits`, all 26 `poems*` letters, and all 5 Editorial Essays, leaking **32 non-Article rows** into the homepage feed:
  - `editorial_essay`: `5`
  - `poetry_letter`: `26`
  - `article`: `30`
  - `structural_hub`: `1`

| `page_num` | HTTP | Count | Slugs Returned (in exact order) |
|---:|---:|---:|---|
| 1 | `200` | 12 | `%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9`, `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa`, `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86`, `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9`, `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa`, `poems20-2`, `poems18-2`, `articles30`, `articles29`, `articles28`, `articles27`, `articles26` |
| 2 | `200` | 12 | `articles24-2`, `articles25-2`, `articles23`, `articles22`, `articles21`, `articles20`, `articles19`, `articles18`, `articles17`, `articles16`, `articles15`, `articles14` |
| 3 | `200` | 12 | `articles13`, `articles12`, `articles11`, `articles10`, `articles9`, `articles8`, `articles7`, `articles6`, `articles5`, `articles4`, `articles3`, `articles2` |
| 4 | `200` | 12 | `articles1`, `poems25-2`, `poems26`, `poems24`, `poems23`, `poems21`, `poems22`, `poems19`, `poems17`, `poems15`, `poems16`, `poems13-2` |
| 5 | `200` | 12 | `poems14`, `poems12`, `poems9-2`, `poems11`, `poems10-2`, `poems8`, `poems7`, `poems6`, `poems5`, `poems4`, `poems3`, `poems2` |
| 6 | `200` | 2 | `poems1`, `ai-portraits` |
| 7 | `200` | 0 | *(empty `[]`)* |

---

## 4. Global Search Endpoint (`GET /search.php?q=...`)

| Query (`q`) | HTTP | Count | Leaked Attachments | Returned Slugs / URLs |
|---|---:|---:|---|---|
| `إب` | `200` | 15 | none | `page.php?slug=articles30`, `page.php?slug=articles25-2`, `page.php?slug=%25d9%2585%25d9%2582%25d8%25af%25d9%2585%25d8%25a9-%25d8%25a7%25d9%2584%25d9%2585%25d8%25ae%25d8%25aa%25d8%25a7%25d8%25b1%25d8%25a7%25d8%25aa`, `page.php?slug=%25d8%25a8%25d8%25b0%25d8%25a9-%25d8%25b9%25d9%2586-%25d8%25a7%25d9%2584%25d9%2581%25d9%2586%25d8%25a7%25d9%2586`, `page.php?slug=%25d9%2585%25d9%2582%25d8%25af%25d9%2585%25d8%25a9-%25d8%25aa%25d8%25b9%25d8%25b1%25d9%258a%25d9%2581%25d9%258a%25d8%25a9`, `page.php?slug=%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa`, `page.php?slug=articles`, `page.php?slug=articles28`, `page.php?slug=articles27`, `page.php?slug=articles23`, `page.php?slug=articles15`, `page.php?slug=articles14`, `page.php?slug=articles13`, `page.php?slug=articles12`, `page.php?slug=articles2` |
| `الشعر` | `200` | 15 | none | `page.php?slug=articles21`, `page.php?slug=articles6`, `page.php?slug=%25d8%25af%25d8%25b1%25d8%25a7%25d8%25b3%25d8%25a9_%25d9%2586%25d9%2582%25d8%25af%25d9%258a%25d8%25a9`, `page.php?slug=%25d9%2585%25d9%2582%25d8%25af%25d9%2585%25d8%25a9-%25d8%25a7%25d9%2584%25d9%2585%25d8%25ae%25d8%25aa%25d8%25a7%25d8%25b1%25d8%25a7%25d8%25aa`, `page.php?slug=%25d9%2585%25d9%2582%25d8%25af%25d9%2585%25d8%25a9-%25d8%25aa%25d8%25b9%25d8%25b1%25d9%258a%25d9%2581%25d9%258a%25d8%25a9`, `page.php?slug=%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa`, `page.php?slug=articles30`, `page.php?slug=articles`, `page.php?slug=articles28`, `page.php?slug=articles27`, `page.php?slug=articles16`, `page.php?slug=articles11`, `page.php?slug=articles8`, `page.php?slug=articles2`, `page.php?slug=poems26` |
| `a` | `200` | 0 | none | `[]` |
| `artwork` | `200` | 0 | none | `[]` |
| `لوحة` | `200` | 6 | `page.php?slug=artwork-76`, `page.php?slug=artwork-77` | `page.php?slug=artwork-76`, `page.php?slug=artwork-77`, `page.php?slug=%25d8%25a8%25d8%25b0%25d8%25a9-%25d8%25b9%25d9%2586-%25d8%25a7%25d9%2584%25d9%2581%25d9%2586%25d8%25a7%25d9%2586`, `page.php?slug=%25d9%2585%25d9%2582%25d8%25af%25d9%2585%25d8%25a9-%25d8%25aa%25d8%25b9%25d8%25b1%25d9%258a%25d9%2581%25d9%258a%25d8%25a9`, `page.php?slug=articles30`, `page.php?slug=art-works` |

> **Observed attachment-leak nuance**: `search.php` filters `WHERE status = 'publish' AND (title LIKE :q1 OR content LIKE :q2)` without `post_type = 'page'`. Because `artwork-76` and `artwork-77` have Arabic titles (`لوحة فنية 76`, `لوحة فنية 77`) and `content = NULL`, `q=artwork` returns `[]` (`0` results, since `slug` is not searched), whereas `q=لوحة` triggers the legacy attachment leak and returns `page.php?slug=artwork-76` and `page.php?slug=artwork-77` at positions #1 and #2. Furthermore, on PHP 8.1+ with `display_errors=On`, passing `content = NULL` to `preg_replace()` in `search.php` emits HTML `Deprecated` warnings that corrupt the JSON payload (captured here with production-equivalent `display_errors=0`).

---

## 5. PDF Reader (`GET /pdf-reader.php`) & Download (`GET /download.php`)

### 5.1 All 8 Live Publication PDFs

| # | Kind | Title | Reader HTTP | Iframe `HEAD` | Download HTTP | `Content-Type` | Exact Bytes (`Content-Length`) | Disk SHA-256 Match |
|---:|---|---|---:|---:|---:|---|---:|---|
| 1 | `book` | مهرجان الحروف | `200` | `200` | `200` | `application/pdf` | `1762864` | `YES` |
| 2 | `book` | شعر الحلاج وفلسفته | `200` | `200` | `200` | `application/pdf` | `2929656` | `YES` |
| 3 | `book` | الأعراض والعلامات الطبية - كتاب طبي | `200` | `200` | `200` | `application/pdf` | `3753402` | `YES` |
| 4 | `diwan` | ديوان هلال الغربة | `200` | `200` | `200` | `application/pdf` | `2360579` | `YES` |
| 5 | `diwan` | ديوان رحيل في أبعاد الأبجدية | `200` | `200` | `200` | `application/pdf` | `1496109` | `YES` |
| 6 | `diwan` | ديوان دائرة الملح | `200` | `200` | `200` | `application/pdf` | `1360538` | `YES` |
| 7 | `diwan` | ديوان أطباق شعرية | `200` | `200` | `200` | `application/pdf` | `1765542` | `YES` |
| 8 | `diwan` | حوارية شعرية | `200` | `200` | `200` | `application/pdf` | `503486` | `YES` |

#### Exact `Content-Disposition` Headers & SHA-256 Digests

| # | Title | PDF Path | Bytes | SHA-256 | `Content-Disposition` |
|---:|---|---|---:|---|---|
| 1 | مهرجان الحروف | `2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf` | `1762864` | `29ddd5721e097779143f0edee58a46e285c37da8ec5eec533b7630dd94ca0574` | `attachment; filename="____________ ____________.pdf"; filename*=UTF-8''%D9%85%D9%87%D8%B1%D8%AC%D8%A7%D9%86%20%D8%A7%D9%84%D8%AD%D8%B1%D9%88%D9%81.pdf` |
| 2 | شعر الحلاج وفلسفته | `2025/02/d982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf` | `2929656` | `ea7617330c4dac7d8526920f8b610d45cd1140bbec5bf6107ea7434d9e0725a3` | `attachment; filename="______ ____________ ______________.pdf"; filename*=UTF-8''%D8%B4%D8%B9%D8%B1%20%D8%A7%D9%84%D8%AD%D9%84%D8%A7%D8%AC%20%D9%88%D9%81%D9%84%D8%B3%D9%81%D8%AA%D9%87.pdf` |
| 3 | الأعراض والعلامات الطبية - كتاب طبي | `2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf` | `3753402` | `0fa36781343bae34e8bf9ffd26b1f74e4587cabe0128746e657976c61e8734b8` | `attachment; filename="______________ __________________ ____________ - ________ ______.pdf"; filename*=UTF-8''%D8%A7%D9%84%D8%A3%D8%B9%D8%B1%D8%A7%D8%B6%20%D9%88%D8%A7%D9%84%D8%B9%D9%84%D8%A7%D9%85%D8%A7%D8%AA%20%D8%A7%D9%84%D8%B7%D8%A8%D9%8A%D8%A9%20-%20%D9%83%D8%AA%D8%A7%D8%A8%20%D8%B7%D8%A8%D9%8A.pdf` |
| 4 | ديوان هلال الغربة | `2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf` | `2360579` | `938d878f9bfc400025df15b5b124e86f89e08739ba37c8c6c0e9091229a7f49d` | `attachment; filename="__________ ________ ____________.pdf"; filename*=UTF-8''%D8%AF%D9%8A%D9%88%D8%A7%D9%86%20%D9%87%D9%84%D8%A7%D9%84%20%D8%A7%D9%84%D8%BA%D8%B1%D8%A8%D8%A9.pdf` |
| 5 | ديوان رحيل في أبعاد الأبجدية | `2025/02/d8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf` | `1496109` | `5ec8fe198cd7b5aa87a428d13331780ef53b7e9bf4458e73b5b422a6e452748d` | `attachment; filename="__________ ________ ____ __________ ________________.pdf"; filename*=UTF-8''%D8%AF%D9%8A%D9%88%D8%A7%D9%86%20%D8%B1%D8%AD%D9%8A%D9%84%20%D9%81%D9%8A%20%D8%A3%D8%A8%D8%B9%D8%A7%D8%AF%20%D8%A7%D9%84%D8%A3%D8%A8%D8%AC%D8%AF%D9%8A%D8%A9.pdf` |
| 6 | ديوان دائرة الملح | `2025/02/d8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf` | `1360538` | `b25ca897be98dd81f6f7cd25306cb2f4be99f50e2b2e598dffc043a3c1cecc10` | `attachment; filename="__________ __________ __________.pdf"; filename*=UTF-8''%D8%AF%D9%8A%D9%88%D8%A7%D9%86%20%D8%AF%D8%A7%D8%A6%D8%B1%D8%A9%20%D8%A7%D9%84%D9%85%D9%84%D8%AD.pdf` |
| 7 | ديوان أطباق شعرية | `2025/02/d8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf` | `1765542` | `d58ad3acefb061875d50a2ddaa0c89e4db0bd62c8f1a907d110b8395dc13887f` | `attachment; filename="__________ __________ __________.pdf"; filename*=UTF-8''%D8%AF%D9%8A%D9%88%D8%A7%D9%86%20%D8%A3%D8%B7%D8%A8%D8%A7%D9%82%20%D8%B4%D8%B9%D8%B1%D9%8A%D8%A9.pdf` |
| 8 | حوارية شعرية | `2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf` | `503486` | `fe01c2b608ae89bcf685fdb623d813d0e8c58941674049027dbe0967cae687f6` | `attachment; filename="____________ __________.pdf"; filename*=UTF-8''%D8%AD%D9%88%D8%A7%D8%B1%D9%8A%D8%A9%20%D8%B4%D8%B9%D8%B1%D9%8A%D8%A9.pdf` |

### 5.2 Invalid & Path Traversal Probes

- `GET /pdf-reader.php?file=..%2Fdatabase.sqlite` -> HTTP `302`, `Location: page.php?slug=books`
- `GET /pdf-reader.php` (missing `file`) -> HTTP `302`, `Location: page.php?slug=books`
- `GET /pdf-reader.php?file=2025%2F02%2F5-1.png` (non-PDF) -> HTTP `302`, `Location: page.php?slug=books`
- `GET /download.php?file=..%2Fdatabase.sqlite` -> HTTP `400` (`0` body bytes)
- `GET /download.php` (missing `file`) -> HTTP `400` (`0` body bytes)
- `GET /download.php?file=2025%2F02%2Fnonexistent-baseline-test.pdf` -> HTTP `404` (`0` body bytes)

---

## 6. View Switcher (`/?view=mobile`, `/?view=desktop`, `/?view=natural`)

Executed sequentially against a single `PHPSESSID` cookie jar:

| Step | Request | HTTP | `<html class="...">` | `<meta name="viewport" content="...">` | Session Cookie |
|---|---|---:|---|---|---|
| `initial_default` | `/` | `200` | `(none)` | `width=device-width, initial-scale=1.0` | `yes` |
| `switch_to_mobile` | `/?view=mobile` | `200` | `view-mobile` | `width=device-width, initial-scale=1.0` | `yes` |
| `mobile_persisted_on_home` | `/` | `200` | `view-mobile` | `width=device-width, initial-scale=1.0` | `yes` |
| `switch_to_desktop` | `/?view=desktop` | `200` | `view-desktop` | `width=1140` | `yes` |
| `desktop_persisted_on_page` | `/page.php?slug=books` | `200` | `view-desktop` | `width=1140` | `yes` |
| `switch_to_natural` | `/?view=natural` | `200` | `(none)` | `width=device-width, initial-scale=1.0` | `yes` |
| `natural_persisted_on_home` | `/` | `200` | `(none)` | `width=device-width, initial-scale=1.0` | `yes` |

---

## 7. Contact Page (`page.php?slug=contact-us`)

- **`GET /page.php?slug=contact-us`**: HTTP `200`, hidden `csrf_token` present (`64` hex chars), form fields `csrf_token, name, email, message`, phone `رقم الهاتف : 800-403-777 967+`.
- **`POST /page.php?slug=contact-us` (empty body, no CSRF)**: HTTP `200`, error banner `يرجى تعبئة جميع الحقول بشكل صحيح`, `3` field errors: `هذا الحقل مطلوب` | `أدخل بريداً إلكترونياً صالحاً` | `هذا الحقل مطلوب`.
- **`POST /page.php?slug=contact-us` (valid CSRF + empty fields)**: HTTP `200`, error banner `يرجى تعبئة جميع الحقول بشكل صحيح`, `3` field errors: `هذا الحقل مطلوب` | `أدخل بريداً إلكترونياً صالحاً` | `هذا الحقل مطلوب`.
- **Safety Verification**: `data/contact-messages.txt` remained **100% unchanged** (`617` bytes, mtime `2026-08-05T23:42:36+00:00`, SHA-256 `8aa483aba365624a62892756b39f13f6c927e86ad94008b5940051786e910feb`). No valid contact POST was submitted.

---

## 8. Complete Legacy Inventory Manifest

### 8.1 Domain Counts Summary

| Domain Category (`GLOSSARY.md`) | Count | Source of Truth in Legacy Site |
|---|---:|---|
| **Books** | **3** | Parsed from `books` (`post_id=186`) HTML + PDFs in `2025/02/` |
| **Diwans** | **5** | Parsed from `dawawin` (`post_id=172`) HTML + PDFs in `2025/02/` |
| **Articles** | **30** | `database.sqlite` (`articles1`..`articles30`, `post_type='page'`, `status='publish'`) |
| **Editorial Essays** | **5** | `database.sqlite` (5 percent-encoded slugs: `post_id` 1060, 1185, 1194, 1200, 1275) |
| **Poetry Letters** | **26** | `database.sqlite` (`poems1`..`poems26`, 26 letters; `ث` and `ي` absent) |
| **Artworks** | **77** | `database.sqlite` (`post_parent=25`, `post_type='attachment'`, `attachment_url != ''` -> 75 `inherit` + 2 `publish`) |
| **AI Portraits** | **21** | Filesystem directory `AI-Refind Arts/` (`3.png`..`23.png`, 0 WebPs) |
| **Interviews** | **8** | Hardcoded YouTube list in `templates/hubs/interviews.php` |
| **Author Profile** | **1** | `about` (`post_id=1`) + hardcoded bio in `templates/hubs/about.php` + 3 quotes in `index.php` |
| **Privacy Policy** | **1** | `privacy-policy` (`post_id=195`) rendered via `templates/hubs/privacy.php` |
| *Structural Hub / Index Pages* | *9* | `art-works`, `literature-works`, `dawawin`, `books`, `contact-us`, `interviews`, `poems`, `articles`, `ai-portraits` |
| *Draft Pages (excluded)* | *1* | `post_id=1210` (`قصائد مسجلة`, `slug=NULL`, `status='draft'`) |
| *Total SQLite `content` Rows* | *289* | `72` `page/publish` + `1` `page/draft` + `214` `attachment/inherit` + `2` `attachment/publish` |

### 8.2 Books (3) & Diwans (5)

| Kind | Title | Cover | Cover WebP? | PDF Path | PDF Bytes | PDF SHA-256 |
|---|---|---|---|---|---:|---|
| Book | مهرجان الحروف | `2025/02/5-1.png` | yes | `2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf` | `1762864` | `29ddd5721e097779143f0edee58a46e285c37da8ec5eec533b7630dd94ca0574` |
| Book | شعر الحلاج وفلسفته | `2025/02/1.png` | yes | `2025/02/d982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf` | `2929656` | `ea7617330c4dac7d8526920f8b610d45cd1140bbec5bf6107ea7434d9e0725a3` |
| Book | الأعراض والعلامات الطبية - كتاب طبي | `2025/02/untitled-design92.png` | yes | `2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf` | `3753402` | `0fa36781343bae34e8bf9ffd26b1f74e4587cabe0128746e657976c61e8734b8` |
| Diwan | ديوان هلال الغربة | `2025/02/untitled-design91.png` | yes | `2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf` | `2360579` | `938d878f9bfc400025df15b5b124e86f89e08739ba37c8c6c0e9091229a7f49d` |
| Diwan | ديوان رحيل في أبعاد الأبجدية | `2025/02/2-3.png` | yes | `2025/02/d8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf` | `1496109` | `5ec8fe198cd7b5aa87a428d13331780ef53b7e9bf4458e73b5b422a6e452748d` |
| Diwan | ديوان دائرة الملح | `2025/02/4-1.png` | yes | `2025/02/d8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf` | `1360538` | `b25ca897be98dd81f6f7cd25306cb2f4be99f50e2b2e598dffc043a3c1cecc10` |
| Diwan | ديوان أطباق شعرية | `2025/02/3-1.png` | yes | `2025/02/d8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf` | `1765542` | `d58ad3acefb061875d50a2ddaa0c89e4db0bd62c8f1a907d110b8395dc13887f` |
| Diwan | حوارية شعرية | `2025/02/photo_2025-02-18_20-55-06.jpg` | yes | `2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf` | `503486` | `fe01c2b608ae89bcf685fdb623d813d0e8c58941674049027dbe0967cae687f6` |

### 8.3 Articles (30)

| # | `id` | `post_id` | Slug | Title | Published Date | Content Bytes |
|---:|---:|---:|---|---|---|---:|
| 1 | 280 | 396 | `articles1` | يحيى_الشعيبي | `2025-02-13 19:27:42` | 4667 |
| 2 | 281 | 399 | `articles2` | محمد_الربادي | `2025-02-13 19:44:40` | 6141 |
| 3 | 282 | 401 | `articles3` | فترة_المراهقة | `2025-02-13 20:05:32` | 3573 |
| 4 | 283 | 403 | `articles4` | الفتنة | `2025-02-13 20:20:53` | 3050 |
| 5 | 284 | 405 | `articles5` | المسميات | `2025-02-13 20:24:13` | 2942 |
| 6 | 285 | 407 | `articles6` | الغنائية_في_الشعر | `2025-02-13 20:33:50` | 3429 |
| 7 | 286 | 409 | `articles7` | عقدة_الاختيار | `2025-02-13 20:44:50` | 3741 |
| 8 | 287 | 413 | `articles8` | الحلول_والاتحاد | `2025-02-13 20:52:58` | 3275 |
| 9 | 288 | 415 | `articles9` | الأصول_الوراثية | `2025-02-13 21:04:03` | 4830 |
| 10 | 289 | 418 | `articles10` | حسن_الخلق | `2025-02-13 21:08:04` | 4127 |
| 11 | 290 | 420 | `articles11` | أحداث_غزة | `2025-02-13 21:28:29` | 3715 |
| 12 | 291 | 423 | `articles12` | الصوفية | `2025-02-13 21:32:10` | 6054 |
| 13 | 292 | 426 | `articles13` | ثقافة_الوصول | `2025-02-13 21:36:23` | 6839 |
| 14 | 293 | 428 | `articles14` | الأنس_ينفجر | `2025-02-13 21:42:19` | 6603 |
| 15 | 294 | 430 | `articles15` | الفيس_بوك | `2025-02-13 21:44:35` | 3015 |
| 16 | 295 | 432 | `articles16` | الحرف_الجديد | `2025-02-13 21:47:02` | 2996 |
| 17 | 298 | 434 | `articles17` | حرب_شعواء | `2025-02-13 21:50:53` | 3356 |
| 18 | 299 | 436 | `articles18` | السلطة_والمال | `2025-02-13 22:01:55` | 2843 |
| 19 | 300 | 439 | `articles19` | الغباء_السياسي | `2025-02-13 22:11:01` | 6112 |
| 20 | 301 | 441 | `articles20` | الأفكار_الإلحادية | `2025-02-13 22:52:43` | 3346 |
| 21 | 302 | 444 | `articles21` | الشعراء_والمبدعين | `2025-02-13 23:44:17` | 3491 |
| 22 | 303 | 446 | `articles22` | منهجية_القرآن | `2025-02-13 23:48:10` | 6368 |
| 23 | 304 | 448 | `articles23` | العسكر | `2025-02-13 23:52:26` | 3584 |
| 24 | 305 | 450 | `articles25-2` | محمية_إب | `2025-02-14 00:17:22` | 4005 |
| 25 | 306 | 452 | `articles24-2` | الديماغوجية | `2025-02-14 00:23:12` | 3404 |
| 26 | 307 | 454 | `articles26` | الضمير | `2025-02-14 00:26:45` | 2368 |
| 27 | 308 | 457 | `articles27` | باسلامة | `2025-02-14 00:49:51` | 3708 |
| 28 | 309 | 462 | `articles28` | يحيى_الشويطر | `2025-02-14 00:56:30` | 10798 |
| 29 | 310 | 465 | `articles29` | استعمار_المستقبل | `2025-02-14 01:17:26` | 2919 |
| 30 | 312 | 579 | `articles30` | محافظة_إب | `2025-02-20 20:15:32` | 38564 |

### 8.4 Editorial Essays (5)

| # | `id` | `post_id` | Stored Slug | Decoded UTF-8 Slug | Title | Published Date | Content Bytes |
|---:|---:|---:|---|---|---|---|---:|
| 1 | 313 | 1060 | `%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa` | `تقديمات` | تقديمات | `2025-02-22 05:59:01` | 15336 |
| 2 | 314 | 1185 | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9` | `مقدمة-تعريفية` | مقدمة-تعريفية | `2025-03-17 23:29:40` | 5288 |
| 3 | 315 | 1194 | `%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86` | `بذة-عن-الفنان` | نبذة-عن-الفنان | `2025-03-17 23:54:11` | 7253 |
| 4 | 320 | 1200 | `%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa` | `مقدمة-المختارات` | مقدمة-المختارات | `2025-03-31 22:57:58` | 6785 |
| 5 | 321 | 1275 | `%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9` | `دراسة_نقدية` | دراسة_نقدية | `2025-08-22 22:17:56` | 8613 |

### 8.5 Poetry Letters (26)

| # | `id` | `post_id` | Slug | Title | Letter Label | Published Date | Content Bytes |
|---:|---:|---:|---|---|---|---|---:|
| 1 | 256 | 263 | `poems1` | حرف_الألف | الألف | `2025-02-03 23:03:12` | 15512 |
| 2 | 257 | 288 | `poems2` | حرف_الباء | الباء | `2025-02-06 20:18:06` | 85147 |
| 3 | 258 | 290 | `poems3` | حرف_التاء | التاء | `2025-02-06 20:51:55` | 2463 |
| 4 | 259 | 296 | `poems4` | حرف_الجيم | الجيم | `2025-02-06 21:31:28` | 49986 |
| 5 | 260 | 298 | `poems5` | حرف_الحاء | الحاء | `2025-02-06 23:07:34` | 202950 |
| 6 | 261 | 302 | `poems6` | حرف_الخاء | الخاء | `2025-02-07 20:14:49` | 63002 |
| 7 | 262 | 306 | `poems8` | حرف_الذال | الذال | `2025-02-07 22:59:16` | 9896 |
| 8 | 263 | 309 | `poems7` | حرف_الدال | الدال | `2025-02-07 21:20:39` | 87073 |
| 9 | 264 | 313 | `poems10-2` | حرف_الزاي | الزاي | `2025-02-07 23:25:10` | 15519 |
| 10 | 265 | 315 | `poems11` | حرف_السين | السين | `2025-02-08 00:53:22` | 69065 |
| 11 | 266 | 318 | `poems9-2` | حرف_الراء | الراء | `2025-02-08 01:09:07` | 86114 |
| 12 | 267 | 323 | `poems12` | حرف_الشين | الشين | `2025-02-08 21:54:53` | 87702 |
| 13 | 268 | 327 | `poems14` | حرف_الضاد | الضاد | `2025-02-08 22:29:52` | 5500 |
| 14 | 269 | 330 | `poems13-2` | حرف_الصاد | الصاد | `2025-02-08 22:41:08` | 46050 |
| 15 | 270 | 336 | `poems16` | حرف_الظاء | الظاء | `2025-02-08 22:54:37` | 12670 |
| 16 | 271 | 338 | `poems15` | حرف_الطاء | الطاء | `2025-02-08 23:14:46` | 29751 |
| 17 | 272 | 340 | `poems17` | حرف_العين | العين | `2025-02-10 00:15:32` | 50857 |
| 18 | 273 | 342 | `poems19` | حرف_الفاء | الفاء | `2025-02-10 00:43:35` | 22022 |
| 19 | 296 | 344 | `poems18-2` | حرف_الغين | الغين | `2025-02-20 21:21:26` | 14955 |
| 20 | 274 | 346 | `poems22` | حرف_اللام | اللام | `2025-02-10 01:53:30` | 46711 |
| 21 | 275 | 348 | `poems21` | حرف_الكاف | الكاف | `2025-02-10 01:57:30` | 4554 |
| 22 | 297 | 351 | `poems20-2` | حرف_القاف | القاف | `2025-02-20 21:43:46` | 77524 |
| 23 | 276 | 357 | `poems23` | حرف_الميم | الميم | `2025-02-10 19:52:02` | 117965 |
| 24 | 277 | 359 | `poems24` | حرف_النون | النون | `2025-02-10 23:35:36` | 148882 |
| 25 | 278 | 371 | `poems26` | حرف_الواو | الواو | `2025-02-11 00:32:44` | 25498 |
| 26 | 279 | 373 | `poems25-2` | حرف_الهاء | الهاء | `2025-02-11 00:48:34` | 26464 |

### 8.6 Interviews (8)

| # | YouTube ID | Rendered Title (`templates/hubs/interviews.php`) | Description |
|---:|---|---|---|
| 1 | `VchLP1GqaNY` | لقاء مع قناة اليمن اليوم | لقاء مع د. عبد الكريم الشويطر على قناة اليمن اليوم |
| 2 | `IWlOCrm_pjY` | مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (1) | الجزء الأول من المقابلة مع الشاعر والطبيب الدكتور عبدالكريم الشويطر |
| 3 | `i3TO7dkGChQ` | مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2) | الجزء الثاني من المقابلة مع الشاعر والطبيب |
| 4 | `R4omI4bdb0U` | مقابلة عن الغبار للطبيب عبد الكريم الشويطر | حديث الدكتور عن قصيدة الغبار وتجربته الشعرية |
| 5 | `PwmfcpRjaa0` | مقتطفات من قصيدة إب الجميلة | من أجمل ما كتبه الشاعر عن مدينة إب اليمنية |
| 6 | `BZu6RycJ9pU` | مختارات من قصيدة إب الجميلة | مختارات شعرية للدكتور عبدالكريم الشويطر |
| 7 | `jBCwrSBnacc` | ألبوم مدينة.. اليمن-إب | لقطات وأشعار عن مدينة إب اليمنية الجميلة |
| 8 | `vEgxSOI1qmI` | مقتطفات من قصيدة إب الجميلة للشاعر الدكتور عبدالكريم الشويطر | قصيدة إب الجميلة بصوت وقلم الدكتور عبدالكريم الشويطر |

### 8.7 AI Portraits (21 in `AI-Refind Arts/`)

| # | Path | Dimensions | Bytes | WebP Exists? | SHA-256 (prefix) |
|---:|---|---|---:|---|---|
| 1 | `AI-Refind Arts/3.png` | `440x585` | `449313` | `no` | `439667721c6f8cf0…` |
| 2 | `AI-Refind Arts/4.png` | `440x585` | `301510` | `no` | `010976b9ee9c3b3c…` |
| 3 | `AI-Refind Arts/5.png` | `440x585` | `473494` | `no` | `53063ca32d88d05c…` |
| 4 | `AI-Refind Arts/6.png` | `440x585` | `406653` | `no` | `05c4bfca18145b81…` |
| 5 | `AI-Refind Arts/7.png` | `440x585` | `320346` | `no` | `0a3dbdfe61562d33…` |
| 6 | `AI-Refind Arts/8.png` | `440x585` | `348866` | `no` | `ea8c23efc0c46911…` |
| 7 | `AI-Refind Arts/9.png` | `440x585` | `490675` | `no` | `ab0b603ab723335f…` |
| 8 | `AI-Refind Arts/10.png` | `440x585` | `353548` | `no` | `0990fa14ab047818…` |
| 9 | `AI-Refind Arts/11.png` | `440x585` | `401491` | `no` | `62608afa23325ae2…` |
| 10 | `AI-Refind Arts/12.png` | `440x585` | `391306` | `no` | `705a91208757f49e…` |
| 11 | `AI-Refind Arts/13.png` | `440x585` | `300270` | `no` | `0ac4d9477200f5ff…` |
| 12 | `AI-Refind Arts/14.png` | `440x585` | `462224` | `no` | `e2095d1708f76098…` |
| 13 | `AI-Refind Arts/15.png` | `440x585` | `269872` | `no` | `df7d5f2f85efd182…` |
| 14 | `AI-Refind Arts/16.png` | `440x585` | `436703` | `no` | `f09339631588c7ee…` |
| 15 | `AI-Refind Arts/17.png` | `440x585` | `435070` | `no` | `28a6c7ec8fea16f6…` |
| 16 | `AI-Refind Arts/18.png` | `440x585` | `338623` | `no` | `5f03f20126903a66…` |
| 17 | `AI-Refind Arts/19.png` | `440x585` | `446661` | `no` | `af68b884fd05e31a…` |
| 18 | `AI-Refind Arts/20.png` | `440x585` | `427942` | `no` | `1d9be2761bcf5ae0…` |
| 19 | `AI-Refind Arts/21.png` | `440x585` | `440549` | `no` | `fcd63cfb4459b8a1…` |
| 20 | `AI-Refind Arts/22.png` | `440x585` | `292323` | `no` | `2972d3902da57f54…` |
| 21 | `AI-Refind Arts/23.png` | `440x585` | `429536` | `no` | `ad28fa4220786028…` |

### 8.8 Artworks (77 rows, `post_parent = 25`)

- **Total**: `77` (`75` `status='inherit'` + `2` `status='publish'`: `artwork-76`, `artwork-77`); local file present: `77/77`; WebP present: `77/77`. Complete records also live in [`legacy-characterization-baseline.json`](./legacy-characterization-baseline.json) under `inventory_manifest.artworks`.

| # | `id` | `post_id` | Status | Slug | Local Path | Bytes | WebP |
|---:|---:|---:|---|---|---|---:|---|
| 1 | 18 | 48 | `inherit` | `untitled-design31` | `2025/01/untitled-design31.png` | 441093 | yes |
| 2 | 19 | 49 | `inherit` | `untitled-design32` | `2025/01/untitled-design32.png` | 420237 | yes |
| 3 | 20 | 50 | `inherit` | `untitled-design33` | `2025/01/untitled-design33.png` | 515257 | yes |
| 4 | 21 | 51 | `inherit` | `untitled-design34` | `2025/01/untitled-design34.png` | 483329 | yes |
| 5 | 22 | 52 | `inherit` | `untitled-design35` | `2025/01/untitled-design35.png` | 610307 | yes |
| 6 | 26 | 56 | `inherit` | `untitled-design36` | `2025/01/untitled-design36.png` | 463335 | yes |
| 7 | 27 | 57 | `inherit` | `untitled-design37` | `2025/01/untitled-design37.png` | 509733 | yes |
| 8 | 28 | 58 | `inherit` | `untitled-design38` | `2025/01/untitled-design38.png` | 415479 | yes |
| 9 | 29 | 59 | `inherit` | `untitled-design39` | `2025/01/untitled-design39.png` | 512148 | yes |
| 10 | 30 | 60 | `inherit` | `untitled-design40` | `2025/01/untitled-design40.png` | 478401 | yes |
| 11 | 31 | 61 | `inherit` | `untitled-design41` | `2025/01/untitled-design41.png` | 512247 | yes |
| 12 | 32 | 62 | `inherit` | `untitled-design42` | `2025/01/untitled-design42.png` | 472059 | yes |
| 13 | 34 | 64 | `inherit` | `untitled-design43` | `2025/01/untitled-design43.png` | 435661 | yes |
| 14 | 35 | 65 | `inherit` | `untitled-design44` | `2025/01/untitled-design44.png` | 410262 | yes |
| 15 | 36 | 66 | `inherit` | `untitled-design46` | `2025/01/untitled-design46.png` | 333091 | yes |
| 16 | 37 | 67 | `inherit` | `untitled-design47` | `2025/01/untitled-design47.png` | 441815 | yes |
| 17 | 38 | 68 | `inherit` | `untitled-design48` | `2025/01/untitled-design48.png` | 509147 | yes |
| 18 | 39 | 69 | `inherit` | `untitled-design49` | `2025/01/untitled-design49.png` | 433518 | yes |
| 19 | 40 | 70 | `inherit` | `untitled-design52` | `2025/01/untitled-design52.png` | 437869 | yes |
| 20 | 41 | 71 | `inherit` | `untitled-design54` | `2025/01/untitled-design54.png` | 314468 | yes |
| 21 | 42 | 72 | `inherit` | `untitled-design55` | `2025/01/untitled-design55.png` | 356540 | yes |
| 22 | 43 | 73 | `inherit` | `untitled-design56` | `2025/01/untitled-design56.png` | 477185 | yes |
| 23 | 45 | 75 | `inherit` | `untitled-design57` | `2025/01/untitled-design57.png` | 350009 | yes |
| 24 | 46 | 76 | `inherit` | `untitled-design58` | `2025/01/untitled-design58.png` | 467600 | yes |
| 25 | 47 | 77 | `inherit` | `untitled-design59` | `2025/01/untitled-design59.png` | 474278 | yes |
| 26 | 49 | 79 | `inherit` | `untitled-design61` | `2025/01/untitled-design61.png` | 493791 | yes |
| 27 | 50 | 80 | `inherit` | `untitled-design62` | `2025/01/untitled-design62.png` | 477950 | yes |
| 28 | 51 | 81 | `inherit` | `untitled-design63` | `2025/01/untitled-design63.png` | 517013 | yes |
| 29 | 52 | 82 | `inherit` | `untitled-design64` | `2025/01/untitled-design64.png` | 409362 | yes |
| 30 | 53 | 83 | `inherit` | `untitled-design65` | `2025/01/untitled-design65.png` | 522578 | yes |
| 31 | 54 | 84 | `inherit` | `untitled-design68` | `2025/01/untitled-design68.png` | 525714 | yes |
| 32 | 55 | 85 | `inherit` | `untitled-design72` | `2025/01/untitled-design72.png` | 462872 | yes |
| 33 | 56 | 86 | `inherit` | `untitled-design70` | `2025/01/untitled-design70.png` | 407075 | yes |
| 34 | 57 | 87 | `inherit` | `untitled-design69` | `2025/01/untitled-design69.png` | 408432 | yes |
| 35 | 58 | 88 | `inherit` | `untitled-design67` | `2025/01/untitled-design67.png` | 431984 | yes |
| 36 | 60 | 90 | `inherit` | `untitled-design66` | `2025/01/untitled-design66.png` | 466766 | yes |
| 37 | 61 | 91 | `inherit` | `untitled-design73` | `2025/01/untitled-design73.png` | 405202 | yes |
| 38 | 62 | 92 | `inherit` | `untitled-design74` | `2025/01/untitled-design74.png` | 480286 | yes |
| 39 | 63 | 93 | `inherit` | `untitled-design75` | `2025/01/untitled-design75.png` | 372819 | yes |
| 40 | 64 | 94 | `inherit` | `untitled-design76` | `2025/01/untitled-design76.png` | 440694 | yes |
| 41 | 140 | 1091 | `inherit` | `img-20250304-wa0036` | `2025/03/img-20250304-wa0036.jpg` | 97241 | yes |
| 42 | 142 | 1093 | `inherit` | `img-20250304-wa0025` | `2025/03/img-20250304-wa0025.jpg` | 101329 | yes |
| 43 | 144 | 1095 | `inherit` | `img-20250304-wa0034` | `2025/03/img-20250304-wa0034.jpg` | 111758 | yes |
| 44 | 147 | 1098 | `inherit` | `img-20250304-wa0030` | `2025/03/img-20250304-wa0030.jpg` | 122880 | yes |
| 45 | 149 | 1100 | `inherit` | `img-20250304-wa0029` | `2025/03/img-20250304-wa0029.jpg` | 89142 | yes |
| 46 | 151 | 1102 | `inherit` | `img-20250304-wa0039` | `2025/03/img-20250304-wa0039.jpg` | 107612 | yes |
| 47 | 154 | 1105 | `inherit` | `img-20250304-wa0027` | `2025/03/img-20250304-wa0027.jpg` | 97418 | yes |
| 48 | 156 | 1107 | `inherit` | `img-20250304-wa0028` | `2025/03/img-20250304-wa0028.jpg` | 107956 | yes |
| 49 | 159 | 1110 | `inherit` | `img-20250304-wa0024` | `2025/03/img-20250304-wa0024.jpg` | 136342 | yes |
| 50 | 161 | 1112 | `inherit` | `img-20250304-wa0038` | `2025/03/img-20250304-wa0038.jpg` | 115783 | yes |
| 51 | 163 | 1114 | `inherit` | `img-20250304-wa0037` | `2025/03/img-20250304-wa0037.jpg` | 124593 | yes |
| 52 | 165 | 1116 | `inherit` | `img-20250304-wa0026` | `2025/03/img-20250304-wa0026.jpg` | 102942 | yes |
| 53 | 167 | 1119 | `inherit` | `img-20250304-wa0041` | `2025/03/img-20250304-wa0041.jpg` | 105765 | yes |
| 54 | 169 | 1121 | `inherit` | `img-20250304-wa0033` | `2025/03/img-20250304-wa0033.jpg` | 81881 | yes |
| 55 | 171 | 1123 | `inherit` | `img-20250304-wa0031` | `2025/03/img-20250304-wa0031.jpg` | 83867 | yes |
| 56 | 173 | 1125 | `inherit` | `img-20250304-wa0032` | `2025/03/img-20250304-wa0032.jpg` | 100733 | yes |
| 57 | 175 | 1127 | `inherit` | `img-20250304-wa0035` | `2025/03/img-20250304-wa0035.jpg` | 135440 | yes |
| 58 | 177 | 1134 | `inherit` | `img-20250308-wa0019` | `2025/03/img-20250308-wa0019.jpg` | 114190 | yes |
| 59 | 178 | 1135 | `inherit` | `img-20250308-wa0015` | `2025/03/img-20250308-wa0015.jpg` | 125168 | yes |
| 60 | 179 | 1136 | `inherit` | `img-20250308-wa0028` | `2025/03/img-20250308-wa0028.jpg` | 163757 | yes |
| 61 | 180 | 1137 | `inherit` | `img-20250308-wa0014` | `2025/03/img-20250308-wa0014.jpg` | 123991 | yes |
| 62 | 181 | 1138 | `inherit` | `img-20250308-wa0026` | `2025/03/img-20250308-wa0026.jpg` | 139689 | yes |
| 63 | 182 | 1139 | `inherit` | `img-20250308-wa0024` | `2025/03/img-20250308-wa0024.jpg` | 151371 | yes |
| 64 | 183 | 1140 | `inherit` | `img-20250308-wa0021` | `2025/03/img-20250308-wa0021.jpg` | 148227 | yes |
| 65 | 184 | 1141 | `inherit` | `img-20250308-wa0016` | `2025/03/img-20250308-wa0016.jpg` | 99770 | yes |
| 66 | 186 | 1143 | `inherit` | `img-20250308-wa0020` | `2025/03/img-20250308-wa0020.jpg` | 109050 | yes |
| 67 | 187 | 1144 | `inherit` | `img-20250308-wa0025` | `2025/03/img-20250308-wa0025.jpg` | 112769 | yes |
| 68 | 188 | 1145 | `inherit` | `img-20250308-wa0012` | `2025/03/img-20250308-wa0012.jpg` | 116780 | yes |
| 69 | 189 | 1146 | `inherit` | `img-20250308-wa0027` | `2025/03/img-20250308-wa0027.jpg` | 145321 | yes |
| 70 | 190 | 1147 | `inherit` | `img-20250308-wa0013` | `2025/03/img-20250308-wa0013.jpg` | 135670 | yes |
| 71 | 191 | 1149 | `inherit` | `img-20250308-wa0011` | `2025/03/img-20250308-wa0011.jpg` | 128534 | yes |
| 72 | 192 | 1150 | `inherit` | `img-20250308-wa0010` | `2025/03/img-20250308-wa0010.jpg` | 112663 | yes |
| 73 | 193 | 1151 | `inherit` | `img-20250308-wa0022` | `2025/03/img-20250308-wa0022.jpg` | 104822 | yes |
| 74 | 194 | 1152 | `inherit` | `img-20250308-wa0009` | `2025/03/img-20250308-wa0009.jpg` | 106752 | yes |
| 75 | 195 | 1153 | `inherit` | `img-20250308-wa0017` | `2025/03/img-20250308-wa0017.jpg` | 126072 | yes |
| 76 | 322 | 1276 | `publish` | `artwork-76` | `2025/01/1.webp` | 49276 | yes |
| 77 | 323 | 1277 | `publish` | `artwork-77` | `2025/01/2.webp` | 40026 | yes |

### 8.9 Author Profile (1), Privacy Policy (1), & Non-Live PDFs in `2025/` (7)

- **Author Profile**: `id=246`, `post_id=1`, `slug='about'`, `db_title='نبذة'`, `content_bytes=19276`, rendered via `templates/hubs/about.php` + 3 curated quotes in `index.php`.
- **Privacy Policy**: `id=251`, `post_id=195`, `slug='privacy-policy'`, `db_title='سياسة_الخصوصية'`, `content_bytes=6598`, rendered via `templates/hubs/privacy.php`.
- **Non-Live / Auxiliary PDFs in `2025/` (`7`)**: Not linked from `books` or `dawawin` (`8` live + `7` non-live = `15` total PDFs):
  - `2025/01/d8b9d8b1d8b6-d8a7d8b9d985d8a7d984-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d8af-d8a7d984d983d8b1d98ad985-d8a7d984d8b4d988d98ad8b7d8b1.pdf` (`3041071` bytes, SHA-256 `4a7dbafab3d05f7173b8c95c03d553cadadbbdbd790f0da6261298f9734e9499`)
  - `2025/02/d8a7d984d8a8d8add8b1.pdf` (`77386` bytes, SHA-256 `d39b0131dfc2b565b62408a0739e07a8e6e57472ff1bfb3ff08321c77ec858ab`)
  - `2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a91.pdf` (`503486` bytes, SHA-256 `fe01c2b608ae89bcf685fdb623d813d0e8c58941674049027dbe0967cae687f6`)
  - `2025/08/d8a7d984d985d984d981-d8a7d984d8aad8b9d8b1d98ad981d98a-d984d984d8b7d8a8d98ad8a8-d8a7d984d8a3d8afd98ad8a8-d8b9d8a8d8afd8a7d984d983d8b1d98ad985-d8a7d984d8b4d988d98ad8b7d8b1-.pdf` (`2381181` bytes, SHA-256 `29569e02cfb619f20a1ad133b7dc57d20e4189be5240933b3cb185bc657ed5db`)
  - `2025/08/d8b9d8b1d8b6-d985d8aed8aad8b5d8b1-d984d8acd988d8a7d986d8a8-d985d986-d985d8add8aad988d98ad8a7d8aa-d8a8d8b9d8b6-d8afd988d8a7d988d98ad986-d8b4d8b9d8b1-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d-1.pdf` (`3009608` bytes, SHA-256 `337bd7668422e4dca87807d61b440c5084f52fa4a4f3609aa8ba036fd57cee14`)
  - `2025/08/d8b9d8b1d8b6-d985d8aed8aad8b5d8b1-d984d8acd988d8a7d986d8a8-d985d986-d985d8add8aad988d98ad8a7d8aa-d8a8d8b9d8b6-d8afd988d8a7d988d98ad986-d8b4d8b9d8b1-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d-2.pdf` (`3009608` bytes, SHA-256 `337bd7668422e4dca87807d61b440c5084f52fa4a4f3609aa8ba036fd57cee14`)
  - `2025/08/d8b9d8b1d8b6-d985d8aed8aad8b5d8b1-d984d8acd988d8a7d986d8a8-d985d986-d985d8add8aad988d98ad8a7d8aa-d8a8d8b9d8b6-d8afd988d8a7d988d98ad986-d8b4d8b9d8b1-d8a7d984d8afd983d8aad988d8b1-d8b9d8a8d.pdf` (`3019323` bytes, SHA-256 `1ed655bd21cae40afc3bbb34ba8e15e3bfa3a5462bea150cac298b4f1d48150b`)
