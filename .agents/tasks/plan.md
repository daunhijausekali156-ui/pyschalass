# Implementation Plan — Per-Folder Statistics on Dashboard

## Findings from code exploration

- **DashboardController** (`app/Http/Controllers/DashboardController.php`): currently calls five DashboardService methods with no arguments and passes all results to `Inertia::render('Dashboard', ...)`. No role check exists yet.
- **DashboardService** (`app/Services/DashboardService.php`): `getKpiData(?Folder $folder = null)`, `getAthletesBySport(?Folder $folder = null)`, and `getPerformanceBySport(?Folder $folder = null)` all accept an optional `Folder` model. The officer scope is handled internally — an admin calling these with a `Folder` gets unfiltered folder-scoped data.
- **Folder model** (`app/Models/Folder.php`): fields are `id`, `name`, `created_at`, `updated_at`. No extra fields needed.
- **UserRole enum** (`app/Enums/UserRole.php`): `Admin = 'admin'`. Admin check: `auth()->user()->role === \App\Enums\UserRole::Admin->value`.
- **Dashboard.vue**: uses Vue 3 Composition API, imports `Chart` from `chart.js/auto` and `ChartDataLabels` from `chartjs-plugin-datalabels`. Four chart refs (`chartCaborRef`, `chartCountRef`, `chartGenderRef`, `chartAgeRef`) initialised in `onMounted` with `nextTick`. Existing KPI card and chart styles are well-defined and can be re-used at smaller scale for the per-folder section.
- **Route for folder detail**: `GET /folders/{folder}` → `folders.show`. Link to open a folder is `/folders/{id}`.
- **Build commands**: `npm run build` (vite). No test suite defined in `package.json` scripts. PHP tests not referenced in task; no `phpunit`/`pest` test for DashboardController exists to run. Verification is done via `npm run build` succeeding and manual browser inspection.

---

- [ ] 1. Update `DashboardController::index()` to compute and pass `folderStats`.

  Add a role check: when the authenticated user is admin (`auth()->user()->role === \App\Enums\UserRole::Admin->value`), fetch up to 20 folders ordered by `created_at` descending and call `$dashboardService->getKpiData($folder)`, `$dashboardService->getAthletesBySport($folder)`, and `$dashboardService->getPerformanceBySport($folder)` for each. Build the `folderStats` array and pass it as a new prop. Non-admin users receive `folderStats = []`.

  The DashboardService constructor accepts a `?User $user = null` and defaults to `auth()->user()`, so no constructor change is needed — just call the methods with the folder argument.

  **Files:** `app/Http/Controllers/DashboardController.php`

  ```php
  // Add at top of method, after existing $kpi/$performanceBySport/etc calls:
  $folderStats = [];
  if (auth()->user()->role === \App\Enums\UserRole::Admin->value) {
      $folders = \App\Models\Folder::orderBy('created_at', 'desc')->take(20)->get();
      foreach ($folders as $folder) {
          $folderStats[] = [
              'id'               => $folder->id,
              'name'             => $folder->name,
              'created_at'       => $folder->created_at,
              'kpi'              => $dashboardService->getKpiData($folder),
              'athletesBySport'  => $dashboardService->getAthletesBySport($folder),
              'performanceBySport' => $dashboardService->getPerformanceBySport($folder),
          ];
      }
  }
  // Add 'folderStats' to the compact() call
  ```

  **Verify:** `php artisan route:list --name=dashboard` to confirm route resolves, then `php artisan serve` and visit `/dashboard` as admin — no 500 error, page loads. Also run `npm run build` to confirm no JS compilation errors.

---

- [ ] 2. Add `folderStats` prop and "Statistics per Data Folder" section to `Dashboard.vue`.

  This is the main frontend change. Do NOT modify any existing KPI cards, chart refs, or the `onMounted` block for existing charts.

  ### 2a — New prop
  Add to `defineProps`:
  ```js
  folderStats: { type: Array, default: () => [] },
  ```

  ### 2b — Reactive state for expand/collapse
  Add after existing `ref` declarations:
  ```js
  // Track which folder cards are expanded (first one open by default)
  const expandedFolders = ref(new Set([0])); // index-based
  function toggleFolder(index) {
    if (expandedFolders.value.has(index)) {
      expandedFolders.value.delete(index);
    } else {
      expandedFolders.value.add(index);
    }
    expandedFolders.value = new Set(expandedFolders.value); // trigger reactivity
  }
  ```

  ### 2c — Chart helper and per-folder chart refs
  Add a `wrapLabel` re-use (already in scope) and a helper `initFolderChart`:
  ```js
  // Ref arrays: one canvas ref per folder per chart type
  const folderAthleteChartRefs = ref([]);
  const folderPerfChartRefs    = ref([]);
  // Store Chart instances to destroy before re-init on re-expand
  const folderChartInstances = ref({});

  function initFolderChart(canvas, color, labelData, valueData, valueFormatter) {
    if (!canvas) return null;
    return new Chart(canvas, {
      type: 'bar',
      plugins: [ChartDataLabels],
      data: {
        labels: labelData.map(d => wrapLabel(d.name)),
        datasets: [{
          label: valueFormatter === 'count' ? 'Athlete Count' : 'Average Score (%)',
          data: valueData,
          backgroundColor: color,
          borderRadius: 6,
          maxBarThickness: 40,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 20 } },
        plugins: {
          legend: { labels: { color: '#f8fafc' } },
          datalabels: {
            anchor: 'end',
            align: 'top',
            formatter: (v) => v !== null && v !== undefined
              ? (valueFormatter === 'count' ? String(v) : Number(v).toFixed(1) + '%')
              : '',
            font: { weight: 'bold', size: 10 },
            color: '#ffffff',
          }
        },
        scales: {
          y: {
            min: 0,
            ...(valueFormatter !== 'count' ? { max: 100 } : {}),
            grid: { color: 'rgba(248,250,252,0.08)' },
            ticks: { color: '#cbd5e1', font: { size: 10 } }
          },
          x: {
            grid: { display: false },
            ticks: { color: '#cbd5e1', font: { size: 9 }, autoSkip: false, maxRotation: 45 }
          }
        }
      }
    });
  }
  ```

  ### 2d — Watch expand state to init charts
  Use a `watch` on `expandedFolders` (not `onMounted`, because cards start collapsed):
  ```js
  import { watch } from 'vue'; // already imported via { ref, computed, onMounted, nextTick }

  watch(expandedFolders, async (newSet) => {
    await nextTick();
    newSet.forEach(index => {
      const folder = props.folderStats[index];
      if (!folder) return;

      const key = `folder_${index}`;
      // Destroy old instances before re-creating
      if (folderChartInstances.value[key + '_athletes']) {
        folderChartInstances.value[key + '_athletes'].destroy();
      }
      if (folderChartInstances.value[key + '_perf']) {
        folderChartInstances.value[key + '_perf'].destroy();
      }

      const athleteCanvas = folderAthleteChartRefs.value[index];
      const perfCanvas    = folderPerfChartRefs.value[index];

      if (athleteCanvas && folder.athletesBySport?.some(d => d.athletes_count > 0)) {
        folderChartInstances.value[key + '_athletes'] = initFolderChart(
          athleteCanvas, '#10b981',
          folder.athletesBySport,
          folder.athletesBySport.map(d => d.athletes_count),
          'count'
        );
      }
      if (perfCanvas && folder.performanceBySport?.some(d => d.average_score > 0)) {
        folderChartInstances.value[key + '_perf'] = initFolderChart(
          perfCanvas, '#2563eb',
          folder.performanceBySport,
          folder.performanceBySport.map(d => d.average_score),
          'percent'
        );
      }
    });
  }, { deep: false });
  ```
  Also initialise the first folder's charts inside the existing `onMounted` block (after existing chart inits), since `expandedFolders` starts with index 0 and the watch won't fire on initial render:
  ```js
  // Inside onMounted, after existing chart inits:
  if (props.folderStats.length > 0) {
    await nextTick();
    const folder = props.folderStats[0];
    const key = 'folder_0';
    const athleteCanvas = folderAthleteChartRefs.value[0];
    const perfCanvas    = folderPerfChartRefs.value[0];
    if (athleteCanvas && folder.athletesBySport?.some(d => d.athletes_count > 0)) {
      folderChartInstances.value[key + '_athletes'] = initFolderChart(
        athleteCanvas, '#10b981',
        folder.athletesBySport,
        folder.athletesBySport.map(d => d.athletes_count),
        'count'
      );
    }
    if (perfCanvas && folder.performanceBySport?.some(d => d.average_score > 0)) {
      folderChartInstances.value[key + '_perf'] = initFolderChart(
        perfCanvas, '#2563eb',
        folder.performanceBySport,
        folder.performanceBySport.map(d => d.average_score),
        'percent'
      );
    }
  }
  ```

  ### 2e — Template section
  Add the following block at the very bottom of the `<div class="w-full space-y-6 pb-6">`, after all existing chart blocks (after the closing `</div>` of `<div class="space-y-6">`):

  ```html
  <!-- Per-Folder Statistics Section (admin only) -->
  <template v-if="folderStats.length > 0">
    <!-- Section divider + header -->
    <div class="mt-4 pt-4 border-t border-base-200/60">
      <div class="flex items-center gap-2 mb-4">
        <div class="w-2.5 h-2.5 rounded-full bg-cyan-500"></div>
        <h2 class="font-black text-base text-base-content tracking-tight">Statistics per Data Folder</h2>
        <span class="text-[10px] font-bold text-base-content/40 uppercase tracking-wider ml-1">({{ folderStats.length }} folder{{ folderStats.length !== 1 ? 's' : '' }})</span>
      </div>

      <!-- Collapsible folder cards -->
      <div class="space-y-3">
        <div
          v-for="(folder, index) in folderStats"
          :key="folder.id"
          class="card bg-base-100 border border-base-200/80 rounded-2xl shadow-xs overflow-hidden"
        >
          <!-- Card header (always visible, clickable) -->
          <div
            class="px-5 py-4 border-b border-base-200/60 bg-base-200/30 flex items-center justify-between gap-2 flex-wrap cursor-pointer select-none"
            @click="toggleFolder(index)"
          >
            <div class="flex items-center gap-3">
              <div class="w-8 h-8 rounded-lg bg-cyan-500/15 text-cyan-500 flex items-center justify-center shrink-0">
                <v-icon name="hi-folder" class="w-4 h-4" />
              </div>
              <div>
                <p class="font-bold text-sm text-base-content leading-tight">{{ folder.name }}</p>
                <p class="text-[10px] text-base-content/50 font-medium">
                  Created: {{ new Date(folder.created_at).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' }) }}
                  &nbsp;·&nbsp;
                  <span class="text-emerald-500 font-bold">{{ folder.kpi.total_athletes ?? 0 }} athletes</span>
                </p>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <span class="text-[10px] text-base-content/40 font-semibold">{{ expandedFolders.has(index) ? 'Collapse' : 'Expand' }}</span>
              <div class="w-6 h-6 rounded-full bg-base-200 flex items-center justify-center transition-transform duration-200"
                   :class="{ 'rotate-180': expandedFolders.has(index) }">
                <v-icon name="hi-chevron-down" class="w-4 h-4 text-base-content/60" />
              </div>
            </div>
          </div>

          <!-- Expanded content -->
          <div v-if="expandedFolders.has(index)" class="p-5 space-y-5">
            <!-- 4 mini KPI cards -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
              <!-- Total Athletes -->
              <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-emerald-500"></div>
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Total</p>
                <p class="text-xl font-black text-emerald-600 dark:text-emerald-400">{{ folder.kpi.total_athletes ?? 0 }}</p>
                <p class="text-[9px] text-base-content/40 font-semibold">athletes</p>
              </div>
              <!-- Male -->
              <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-sky-500"></div>
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Male (L)</p>
                <p class="text-xl font-black text-sky-600 dark:text-sky-400">{{ folder.kpi.male_athletes ?? 0 }}</p>
                <p class="text-[9px] text-sky-500 font-bold">avg: {{ folder.kpi.male_avg_score ? Number(folder.kpi.male_avg_score).toFixed(1) + '%' : '-' }}</p>
              </div>
              <!-- Female -->
              <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-pink-500"></div>
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Female (P)</p>
                <p class="text-xl font-black text-pink-600 dark:text-pink-400">{{ folder.kpi.female_athletes ?? 0 }}</p>
                <p class="text-[9px] text-pink-500 font-bold">avg: {{ folder.kpi.female_avg_score ? Number(folder.kpi.female_avg_score).toFixed(1) + '%' : '-' }}</p>
              </div>
              <!-- Avg Score -->
              <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-0.5 bg-violet-500"></div>
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Avg Score</p>
                <p class="text-xl font-black text-violet-600 dark:text-violet-400">
                  {{ folder.kpi.average_score ? Number(folder.kpi.average_score).toFixed(1) + '%' : '0%' }}
                </p>
                <p class="text-[9px] text-base-content/40 font-semibold">overall mean</p>
              </div>
            </div>

            <!-- 2 bar charts side by side -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <!-- Athletes per Sport -->
              <div class="card bg-base-200/40 border border-base-200/60 rounded-xl overflow-hidden">
                <div class="px-4 py-2.5 border-b border-base-200/50 bg-base-200/50 flex items-center gap-1.5">
                  <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                  <span class="text-[11px] font-bold text-base-content">Athletes per Sport</span>
                </div>
                <div class="p-3">
                  <div v-if="folder.athletesBySport?.some(d => d.athletes_count > 0)" class="h-48">
                    <canvas :ref="el => { folderAthleteChartRefs[index] = el }"></canvas>
                  </div>
                  <div v-else class="h-48 flex items-center justify-center text-xs text-base-content/40 font-medium">No data</div>
                </div>
              </div>
              <!-- Avg Performance per Sport -->
              <div class="card bg-base-200/40 border border-base-200/60 rounded-xl overflow-hidden">
                <div class="px-4 py-2.5 border-b border-base-200/50 bg-base-200/50 flex items-center gap-1.5">
                  <div class="w-2 h-2 rounded-full bg-blue-600"></div>
                  <span class="text-[11px] font-bold text-base-content">Avg Performance per Sport</span>
                </div>
                <div class="p-3">
                  <div v-if="folder.performanceBySport?.some(d => d.average_score > 0)" class="h-48">
                    <canvas :ref="el => { folderPerfChartRefs[index] = el }"></canvas>
                  </div>
                  <div v-else class="h-48 flex items-center justify-center text-xs text-base-content/40 font-medium">No data</div>
                </div>
              </div>
            </div>

            <!-- Open Dashboard link -->
            <div class="flex justify-end">
              <a
                :href="`/folders/${folder.id}`"
                class="btn btn-sm btn-outline btn-primary gap-1.5 text-xs"
              >
                Open Dashboard
                <v-icon name="hi-arrow-right" class="w-3.5 h-3.5" />
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </template>
  ```

  **Files:** `resources/js/Pages/Dashboard.vue`

  **Verify:** `npm run build` — exits 0 with no errors. Then `php artisan serve`, log in as admin, visit `/dashboard`, scroll to bottom: "Statistics per Data Folder" section appears. Each folder card header shows name, date, athlete count. Clicking the header expands/collapses. Expanded card shows 4 KPI tiles and two chart canvases. "Open Dashboard →" link navigates to `/folders/{id}`.

---

## Notes / Assumptions

- `folderStats` is only populated for `role === 'admin'`. Officer and Kader users receive an empty array and see nothing (the `v-if="folderStats.length > 0"` guard hides the whole section).
- Chart instances are stored in `folderChartInstances` keyed by `folder_{index}_{type}` and destroyed before re-creation on re-expand, preventing the "Canvas already in use" Chart.js error.
- `folderAthleteChartRefs` and `folderPerfChartRefs` are plain `ref([])` arrays; the `:ref="el => { folderAthleteChartRefs[index] = el }"` pattern is the standard Vue 3 way to populate a ref array inside a `v-for`.
- The watch fires on every expand/collapse. It re-inits only the newly visible folders' charts; already-destroyed+null canvases (collapsed folders) are skipped safely.
- The `watch` import is already present in the existing `import { ref, computed, onMounted, nextTick } from 'vue'` — `watch` just needs to be added to that destructure.
- No new PHP migrations, models, or routes are needed.
