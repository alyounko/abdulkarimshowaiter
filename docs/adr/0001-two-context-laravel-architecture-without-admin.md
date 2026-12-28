# Two-Context Laravel Architecture Without Admin Dashboard

We are migrating the raw-PHP public website into Laravel 13 structured into two explicit Bounded Contexts (`Src\Archive` as Core Domain and `Src\Inquiries` as Supporting Domain), following Clean Architecture and deep-module principles enforced by Pest architecture tests, while omitting any admin dashboard, user authentication, bilingual localization, or draft-revision machinery in Phase 1.

## Considered Options

- **Clone the reference portfolio architecture (`E:\2\personal\site`) verbatim**: Rejected because it includes four contexts (`SitePublishing`, `Blog`, `Inquiries`, `SiteSettings`), bilingual EN/AR `LocalizedText`, draft-to-immutable revision snapshots, and a Livewire `/studio` admin panel that do not match this Arabic-only, public-only literary archive and would add unnecessary ceremony and inode weight.
- **Stay on raw PHP and patch incrementally**: Rejected because ongoing feature development is hindered by fragmented content sources (raw WordPress HTML, hardcoded arrays, filesystem `glob()`), lack of automated tests, and privacy/maintainability debt.

## Consequences

- `Src\Archive\Domain`, `Src\Archive\Application`, `Src\Inquiries\Domain`, and `Src\Inquiries\Application` remain pure PHP with inward dependency direction verified by architecture tests.
- Adding an admin control plane in a future phase will introduce a new delivery adapter or context without rewriting domain rules.
