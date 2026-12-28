# Visual Parity in Blade and Vite Before Any Redesign

Phase 1 preserves the existing Arabic RTL visual design, Bootstrap 5.3 RTL styling, typography (`Amiri` and `Tajawal`), and client-side interactions (including the mobile/desktop view switcher, gallery lightboxes, and live search) inside Laravel Blade templates bundled via Vite, with zero Livewire and no Tailwind CSS rewrite.

## Considered Options

- **Simultaneously redesign the frontend in Tailwind CSS v4 (matching `E:\2\personal\site`)**: Rejected because combining a full visual redesign with a legacy-to-Laravel architectural migration conflates behavior changes with structural refactoring, making regressions harder to detect and verify.

## Consequences

- Existing CSS and vanilla JS are ported and verified against a pre-migration characterization baseline before any future redesign begins.
- Read-only public pages ship minimal JavaScript with zero Livewire runtime overhead.
