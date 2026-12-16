# Implementation Plan
## Sporty Redesign + Bug Fixes — PhysicalScore

Workspace: `g:\Project 21 agus\psyhicalscore\psyhicalscore`
Build: `npm run build` (Vite 6, from workspace root)
Stack: Laravel 12 + Inertia.js Vue 3 + Tailwind CSS v4 + DaisyUI v5 (theme: `koni-prestasi`)

**Key constraint**: No color values may be added or removed. Every existing Tailwind color class (`bg-primary`, `text-error`, `badge-info`, hex literals etc.) must be preserved exactly.

---

## FEAT-001: Bug Fixes

- [ ] 1. **Remove temporary cache-clear route** from `routes/web.php`.
      Delete the comment `// Temporary: clear report cache` and the entire `Route::get('/clear-report-cache', ...)` closure (3 lines total starting at line ~43).
      File: `routes/web.php`
      Verify: `npm run build` — exits clean; `/clear-report-cache` no longer exists in the file.

- [ ] 2. **Confirm Bug 4 is already fixed** (Delete All v-if) in `Athletes/Index.vue`.
      The button at line ~20 already reads `v-if="can('delete', 'Athlete') && !filterFolder"`. No change needed — just confirm and move on.
      File: `resources/js/Pages/Athletes/Index.vue` (read-only confirm)

- [ ] 3. **Confirm Bug 2 is already fixed** (duplicate rows) in `app/Services/ReportService.php`.
      `computeIndividualReportData` already calls `->unique('id')->values()` on indicators and filters by `$indicatorIdsWithData`. No change needed.
      File: `app/Services/ReportService.php` (read-only confirm)

- [ ] 4. **Confirm Bug 5 is already fixed** (legend overflow) in both report components.
      Both `IndividualPreview.vue` and `AthleteReportPage.vue` already render the legend as a `flex flex-wrap` row below the section title with `whitespace-nowrap` on each item. No change needed.
      Files: `resources/js/Pages/Reports/IndividualPreview.vue`, `resources/js/Pages/Reports/AthleteReportPage.vue` (read-only confirm)

- [ ] 5. **Fix Bug 1: bar alignment in report table** — both report files.
      In both `IndividualPreview.vue` and `AthleteReportPage.vue`, the Performance and Progress column bar wrapper `<div>` uses `style="display:flex; ..."`. Change `display:flex` to `display:inline-flex` on these wrapper divs. The PDF rendering engine treats `inline-flex` more reliably for inline bar+text alignment than `flex` inside a table cell.

      **In `IndividualPreview.vue`** — two locations:
      - Performance column `<td>` inner div: `style="display:flex; align-items:center; justify-content:center; gap:4px; line-height:1;"` → change `display:flex` to `display:inline-flex`
      - Progress column `<td>` inner div: same change

      **In `AthleteReportPage.vue`** — same two locations (identical markup).

      Files: `resources/js/Pages/Reports/IndividualPreview.vue`, `resources/js/Pages/Reports/AthleteReportPage.vue`
      Verify: `npm run build` — exits clean.

---

## FEAT-002: Sporty Aesthetic Redesign

All changes in this section are **typography, shape, and motion only** — zero color class additions or removals.

Sporty design principles applied:
- Uppercase labels with `tracking-widest` or `tracking-wide`
- Heavier weights (`font-black`, `font-extrabold`) for section headings (already present in many places — standardize)
- Sharper corners: `rounded-2xl` → `rounded-lg` on cards where applicable
- Hover micro-animations: `hover:-translate-y-0.5 transition-transform` on buttons, `hover:scale-105` on icon elements
- Compact athletic badge shapes with `tracking-wide`

- [ ] 6. **AppLayout.vue — Sporty sidebar nav**
      Changes (no color classes touched):
      - Nav link `<span>` for label text: add `tracking-wide` class (collapsed state text is already hidden with `is-drawer-close:hidden`)
      - Active nav link already has `bg-primary text-primary-content font-bold shadow-xs` — add `border-l-2 border-primary-content` to the active state class list to create an angular left-accent stripe
      - Nav link base (inactive) `rounded-lg` stays as-is (already sharp enough)
      - User initials `<div>` in sidebar footer: change `rounded-lg` to `rounded` for a squarer athletic chip look (the navbar top avatar already uses `rounded-lg` — keep that)
      - Logout button: add `tracking-widest uppercase text-[10px]` to the `is-drawer-close:hidden` span text
      - Brand subtitle (`Performance assessment platform` in navbar): add `tracking-widest uppercase`

      File: `resources/js/Layouts/AppLayout.vue`
      Verify: `npm run build` — exits clean.

- [ ] 7. **Dashboard.vue — Sporty stat layout**
      Changes:
      - KPI cards `rounded-2xl` → `rounded-lg` (6 cards in the grid)
      - Chart section `rounded-2xl` → `rounded-lg` on the outer card wrappers (there are 4 chart cards)
      - Section heading `h3` tags inside chart card headers: add `uppercase tracking-widest` (e.g. "Total Athletes per Sport Branch")
      - `dashboard-eyebrow` class usage: add `uppercase tracking-widest` to those `<p>` tags
      - Folder stat mini-cards `rounded-xl` → `rounded-lg` (inside the per-folder section)
      - `dashboard-summary-primary` card: add an absolute `<div class="absolute top-0 left-0 right-0 h-0.5 bg-primary/60"></div>` as a visual top-accent (uses existing color class — no new color introduced)
      - Hero `<div class="inline-flex ... rounded-full ...">` badge pill: change `rounded-full` to `rounded-md` for a sharper angular pill

      File: `resources/js/Pages/Dashboard.vue`
      Verify: `npm run build` — exits clean.

- [ ] 8. **Athletes/Index.vue — Sporty athlete directory**
      Changes:
      - `Directory Module` badge inner `<span>`: add `uppercase tracking-widest font-black`
      - Table `<thead>` `<th>` text: add `uppercase tracking-widest text-[10px]` to each `<th>` class
      - Athlete name `<p class="font-bold ...">`: add `tracking-tight`
      - Row `<tr>` for data rows: add `group` class; on each `<v-icon>` inside action buttons, wrap icon in `<span class="transition-transform group-hover:scale-110 inline-flex">` (or add directly if the icon element accepts class)
      - Initials avatar `<div class="w-9 h-9 rounded-full ...">` (the placeholder, NOT the img): change `rounded-full` to `rounded-lg` — keep `rounded-full` on the img-based avatar to avoid clipping the photo

      File: `resources/js/Pages/Athletes/Index.vue`
      Verify: `npm run build` — exits clean.

- [ ] 9. **Folders/Index.vue — Sporty folder grid**
      Changes:
      - `Folder Management` badge inner `<span>`: add `uppercase tracking-widest font-black`
      - Folder card `hover:shadow-md` → `hover:shadow-lg`
      - Folder icon wrapper `rounded-xl` → `rounded-lg`
      - Folder name `<h3>`: add `tracking-tight`
      - Action button links (Dashboard, PDF, Athletes, Duplicate, Assign): add `hover:-translate-y-0.5 transition-transform` to each `<Link>` or `<button>` element

      File: `resources/js/Pages/Folders/Index.vue`
      Verify: `npm run build` — exits clean.

- [ ] 10. **Users/Index.vue — Sporty account management**
       Changes:
       - `Security & Access Control` badge inner `<span>`: add `uppercase tracking-widest font-black`
       - Table `<thead>` `<th>` text: add `uppercase tracking-widest text-[10px]`
       - User name `<p class="font-bold ...">`: add `tracking-tight`
       - Role badge: add `tracking-wide` to the `:class` expression result (all three branches of the ternary already land on a badge class — append `tracking-wide` as a fixed class alongside)
       - User initials avatar `<div class="w-9 h-9 rounded-full ...">`: change `rounded-full` to `rounded-lg`
       - Action buttons: add `hover:scale-105 transition-transform` to each `<button>` in the actions cell

       File: `resources/js/Pages/Users/Index.vue`
       Verify: `npm run build` — exits clean.

- [ ] 11. **SportBranches/Index.vue — Sporty branch management**
       Changes:
       - `Branch Management` badge inner `<span>`: add `uppercase tracking-widest font-black`
       - Table `<thead>` `<th>` text: add `uppercase tracking-widest text-[10px]`
       - Branch name `<td class="font-bold ...">`: add `tracking-tight`
       - Athletes/Indicators count badges: add `tracking-wide`
       - Action buttons: add `hover:scale-105 transition-transform`
       - Outer card wrapper: check for `rounded-2xl` and change to `rounded-lg` if present

       File: `resources/js/Pages/SportBranches/Index.vue`
       Verify: `npm run build` — exits clean.

- [ ] 12. **Benchmarks/Index.vue — Sporty benchmark matrix**
       Changes:
       - `Standardization Engine` badge inner `<span>`: add `uppercase tracking-widest font-black`
       - Table `<thead>` `<th>` text: add `uppercase tracking-widest text-[10px]`
       - Gender badges: add `tracking-wide`
       - Action buttons: add `hover:scale-105 transition-transform`
       - Filter card: add `border-l-4 border-primary` to the card div class list to create an athletic left-accent (uses existing color class — no new color introduced)
       - Any `rounded-2xl` on card wrappers → `rounded-lg`

       File: `resources/js/Pages/Benchmarks/Index.vue`
       Verify: `npm run build` — exits clean.

- [ ] 13. **Final build verification**
       After all changes: run `npm run build` from the workspace root. Confirm zero errors. No `git push`.
       Verify: `cd 'g:\Project 21 agus\psyhicalscore\psyhicalscore' && npm run build`
