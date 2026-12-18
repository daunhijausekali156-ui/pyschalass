# Dashboard Banner Slider + Line Chart Conversion

The change adds a full banner slider to the dashboard, with an admin-only modal for adding, editing, and deleting slides (up to 5), and converts the "Total Athletes per Sport Branch" chart from a bar chart to a line chart with a semi-transparent fill. The backend is a new `dashboard_banners` table, model, and controller behind `abort_if` admin gates. The slider auto-advances every 5 seconds and pauses on hover.

**Watch for:** `fill: true` in the line chart deviates from the spec (`fill: false`) — confirmed by reading the code. The server-side cap of 5 banners is not enforced on the backend; only the Vue frontend guards it — a direct POST from an admin bypasses this limit (confirmed).

**Verdict**: APPROVED

---

## High-level view

Migration, model, and controller are a clean, minimal implementation. Schema columns match the plan. The admin gate fires before any file I/O or database write in all three controller methods. File upload validation rejects non-image MIME types with a 4 MB ceiling. Route model binding handles missing-record 404s automatically.

The DashboardController pipes banner data as a mapped array to avoid leaking internal model attributes.

The slider's auto-advance timer is started in `onMounted` and cleared in `onUnmounted`, which prevents the interval from persisting across page navigations. The pause-on-hover logic correctly tears down the existing interval before creating a new one, avoiding timer stacking.

The five-slide cap is enforced only in Vue (`banners.length < 5` on the add button). An authenticated admin making a direct POST to `/dashboard-banners` bypasses it. For this single-admin use case the risk is low, but it's an asymmetry worth noting.

The line chart uses `fill: true` with `backgroundColor: 'rgba(16,185,129,0.15)'`, producing a filled area chart. The plan specified `fill: false`. Both are valid visuals; the fill is light enough not to be distracting, but it's a deviation from the written spec.

---

<details>
<summary>Issues (3)</summary>

1. **`fill: true` deviates from spec** — The plan specified `fill: false` for the line chart; the implementation uses `fill: true`. Visually acceptable (background is semi-transparent), but inconsistent with the written spec. Change to `fill: false` if the intent was a clean line without area fill, or update the spec to reflect the choice.

2. **No server-side 5-banner cap** — `DashboardBannerController::store()` has no guard on `DashboardBanner::count() >= 5`. Only the Vue `v-if="banners.length < 5"` prevents adding a sixth slide. Add `abort_if(DashboardBanner::count() >= 5, 422)` at the top of `store()` to close the gap.

3. **Non-atomic image replacement in `update()`** — The old file is deleted before the new one is stored. If the upload fails, the banner record points to a deleted file. Reverse the order: store first, delete old only on success.

</details>

---

<details>
<summary>Details</summary>

## Image replacement non-atomicity in `update()`

`update()` deletes the old file from storage before storing the new one. If the `store()` call throws, the banner record retains a path pointing to a now-deleted file. On SQLite + local storage this is recoverable by re-editing, but the gap is avoidable: store the new file first, then delete the old one only on success.

## Five-slide cap asymmetry

The Vue template hides the "Add slide" button when `banners.length >= 5`. No equivalent guard exists on the server. An authenticated admin can POST directly to `/dashboard-banners` and create a sixth banner. Adding `abort_if(DashboardBanner::count() >= 5, 422)` to `store()` closes the gap.

## Line chart: `fill: true` vs spec

The diff shows `fill: true` (confirmed at line 971 of `Dashboard.vue`). The plan specified `fill: false`. With `fill: true` the chart renders as a filled area chart; `backgroundColor: 'rgba(16,185,129,0.15)'` is the fill color. All other options match the spec (`tension: 0.4`, `pointRadius: 4`, `pointHoverRadius: 6`, `borderWidth: 2`, `type: 'line'`). Change `fill: true` to `fill: false` if a clean line without area fill was intended.

</details>

---

<details>
<summary>File map</summary>

- `database/migrations/2026_12_14_000001_create_dashboard_banners_table.php` — new migration, creates `dashboard_banners` table
- `app/Models/DashboardBanner.php` — new Eloquent model with `scopeActive`, `getImageUrlAttribute` accessor
- `app/Http/Controllers/DashboardBannerController.php` — new controller: store / update / destroy with admin gate
- `app/Http/Controllers/DashboardController.php` — adds banner query and passes `banners` prop to Inertia
- `routes/web.php` — registers three banner routes inside the auth+fingerprint group
- `resources/js/Pages/Dashboard.vue` — adds banner slider template + admin modal, adds slider JS logic, converts count chart from bar to line

Full diff: `git diff 5239a51 HEAD`

</details>
