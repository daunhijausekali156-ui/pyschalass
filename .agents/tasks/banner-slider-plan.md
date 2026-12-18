# Implementation Plan — Dashboard Banner Slider + Line Chart

## Context

- **Stack**: Laravel 12 / PHP 8.4, Inertia.js v3, Vue 3.5, Tailwind CSS v4, DaisyUI v5, Chart.js v4, Vite
- **Auth role check**: `auth()->user()->role === 'admin'` / `page.props.auth.user.role === 'admin'`
- **Inertia router**: import `{ router }` from `@inertiajs/vue3`
- **Build**: `npm run build` (Vite). `php artisan serve` to run.
- **Migrate**: `php artisan migrate`
- **Storage link**: `php artisan storage:link` (run once; `storage/app/public` → `public/storage`)
- **Migration date prefix to use**: `2026_12_14_` (day after last existing migration)

---

## Steps

- [ ] 1. **Create the `dashboard_banners` migration.**

  Create file `database/migrations/2026_12_14_000001_create_dashboard_banners_table.php`.

  Schema:
  ```php
  Schema::create('dashboard_banners', function (Blueprint $table) {
      $table->id();
      $table->string('image_path');           // relative path stored in public disk
      $table->string('title')->nullable();
      $table->string('caption')->nullable();
      $table->unsignedSmallInteger('sort_order')->default(0);
      $table->boolean('is_active')->default(true);
      $table->timestamps();
  });
  ```

  Files: `database/migrations/2026_12_14_000001_create_dashboard_banners_table.php`

  Verify: `php artisan migrate` — exits 0, table `dashboard_banners` exists in `database/database.sqlite`.

---

- [ ] 2. **Create the `DashboardBanner` Eloquent model.**

  Create `app/Models/DashboardBanner.php`:
  - `namespace App\Models;`
  - `use Illuminate\Database\Eloquent\Model;`
  - `protected $fillable = ['image_path', 'title', 'caption', 'sort_order', 'is_active'];`
  - `protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];`
  - Named scope `scopeActive($q)`: `$q->where('is_active', true)->orderBy('sort_order')->orderBy('id');`
  - Accessor `getImageUrlAttribute()`: returns `\Storage::disk('public')->url($this->image_path)` — used to build full URL before passing to Vue.

  Files: `app/Models/DashboardBanner.php`

  Verify: `php artisan tinker --execute="echo App\Models\DashboardBanner::count();"` — prints `0` without error.

---

- [ ] 3. **Create `DashboardBannerController`.**

  Create `app/Http/Controllers/DashboardBannerController.php` with three methods. Each method starts with:
  ```php
  abort_if(auth()->user()->role !== \App\Enums\UserRole::Admin->value, 403);
  ```

  ### `store(Request $request)`
  - Validate: `image` required file `mimes:jpg,jpeg,png,webp,gif` `max:4096`; `title` nullable string max 120; `caption` nullable string max 240; `sort_order` nullable integer min 0.
  - Store image: `$path = $request->file('image')->store('banners', 'public');`
  - Create: `DashboardBanner::create(['image_path' => $path, 'title' => $request->title, 'caption' => $request->caption, 'sort_order' => $request->sort_order ?? 0, 'is_active' => true]);`
  - Return: `redirect()->route('dashboard')->with('success', 'Banner added.');`

  ### `update(Request $request, DashboardBanner $dashboardBanner)`
  - Validate same fields but `image` is nullable (optional replacement).
  - If new image uploaded: delete old file `\Storage::disk('public')->delete($dashboardBanner->image_path);` then store new one and update `image_path`.
  - Update other fields: `title`, `caption`, `sort_order`, `is_active`.
  - Return: `redirect()->route('dashboard')->with('success', 'Banner updated.');`

  ### `destroy(DashboardBanner $dashboardBanner)`
  - Delete file: `\Storage::disk('public')->delete($dashboardBanner->image_path);`
  - Delete record: `$dashboardBanner->delete();`
  - Return: `redirect()->route('dashboard')->with('success', 'Banner deleted.');`

  Full class structure:
  ```php
  namespace App\Http\Controllers;
  use App\Enums\UserRole;
  use App\Models\DashboardBanner;
  use Illuminate\Http\Request;
  use Illuminate\Support\Facades\Storage;
  ```

  Files: `app/Http/Controllers/DashboardBannerController.php`

  Verify: `php artisan route:list --name=dashboard-banners` — no crash (routes not yet registered; this confirms the class loads without parse errors by running `php artisan tinker --execute="new App\Http\Controllers\DashboardBannerController;"`).

---

- [ ] 4. **Register banner routes in `routes/web.php`.**

  Inside the existing `Route::middleware(['auth', 'fingerprint'])->group(...)` block (no extra middleware needed — controller gates itself), add after the existing dashboard route:

  ```php
  use App\Http\Controllers\DashboardBannerController;
  // ...inside the auth+fingerprint group:
  Route::post('dashboard-banners', [DashboardBannerController::class, 'store'])->name('dashboard-banners.store');
  Route::post('dashboard-banners/{dashboardBanner}', [DashboardBannerController::class, 'update'])->name('dashboard-banners.update');
  Route::delete('dashboard-banners/{dashboardBanner}', [DashboardBannerController::class, 'destroy'])->name('dashboard-banners.destroy');
  ```

  Use `POST` for update (not `PUT`/`PATCH`) because the request carries `multipart/form-data` for file upload; Inertia uses `router.post` with `_method: 'PUT'` spoofing but POST is simpler and sufficient here since the controller doesn't use method spoofing — just `POST` to update endpoint.

  > **Decision**: use `POST dashboard-banners/{id}` instead of `PUT` because multipart file uploads are most reliably sent as POST from Inertia's `router.post`. The controller does not enforce a specific HTTP verb beyond what the router provides.

  Files: `routes/web.php`

  Verify: `php artisan route:list --name=dashboard-banners` — lists three routes (store, update, destroy) with `auth` middleware.

---

- [ ] 5. **Update `DashboardController::index` to load banners.**

  In `app/Http/Controllers/DashboardController.php`:
  - Add `use App\Models\DashboardBanner;` at top.
  - Before the `return Inertia::render(...)` call, add:
    ```php
    $banners = DashboardBanner::active()
        ->get()
        ->map(fn ($b) => [
            'id'         => $b->id,
            'image_url'  => $b->image_url,     // accessor
            'title'      => $b->title,
            'caption'    => $b->caption,
            'sort_order' => $b->sort_order,
            'is_active'  => $b->is_active,
        ]);
    ```
  - Add `'banners'` to the `compact(...)` call.

  Files: `app/Http/Controllers/DashboardController.php`

  Verify: `php artisan route:list` exits 0 (no parse errors). Then open `/dashboard` in browser — page loads, no 500.

---

- [ ] 6. **Update `Dashboard.vue` — accept prop and convert count chart to line.**

  This step has two independent sub-changes inside the same file; do both together.

  ### 6a — Accept `banners` prop

  In the `defineProps` block, add:
  ```js
  banners: { type: Array, default: () => [] },
  ```

  ### 6b — Convert `chartCountRef` from bar to line

  In `onMounted`, locate the `chartCountRef` Chart.js initialization block. Change it as follows:

  **Before** (excerpt):
  ```js
  new Chart(chartCountRef.value, {
    type: 'bar',
    plugins: [ChartDataLabels],
    data: {
      labels: props.athletesBySport.map(d => wrapLabel(d.name)),
      datasets: [{
        label: 'Athlete Count',
        data: props.athletesBySport.map(d => d.athletes_count),
        backgroundColor: '#10b981',
        borderRadius: 6,
        maxBarThickness: 45,
      }]
    },
    options: {
      ...
      scales: {
        ...
        x: {
          grid: { display: false },
          ticks: {
            color: '#cbd5e1',
            font: { size: 9.5 },
            autoSkip: false,
            maxRotation: 45,
            minRotation: 0
          }
        }
      }
    }
  });
  ```

  **After** — replace the entire `new Chart(chartCountRef.value, { ... });` block with:
  ```js
  new Chart(chartCountRef.value, {
    type: 'line',
    plugins: [ChartDataLabels],
    data: {
      labels: props.athletesBySport.map(d => wrapLabel(d.name)),
      datasets: [{
        label: 'Athlete Count',
        data: props.athletesBySport.map(d => d.athletes_count),
        borderColor: '#10b981',
        backgroundColor: 'rgba(16,185,129,0.15)',
        tension: 0.4,
        pointRadius: 4,
        pointHoverRadius: 6,
        fill: false,
        borderWidth: 2,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { top: 22 } },
      plugins: {
        legend: {
          labels: { color: '#f8fafc' }
        },
        datalabels: {
          anchor: 'end',
          align: 'top',
          formatter: (v) => v !== null && v !== undefined ? String(v) : '',
          font: { weight: 'bold', size: 10 },
          color: '#ffffff'
        }
      },
      scales: {
        y: {
          min: 0,
          grid: { color: 'rgba(248, 250, 252, 0.08)' },
          ticks: { color: '#cbd5e1', font: { size: 10 } }
        },
        x: {
          grid: { display: false },
          ticks: {
            color: '#cbd5e1',
            font: { size: 9.5 },
            autoSkip: false,
            maxRotation: 45,
            minRotation: 0,
            maxTicksLimit: 10
          }
        }
      }
    }
  });
  ```

  Key changes from bar:
  - `type: 'bar'` → `type: 'line'`
  - `backgroundColor` on dataset becomes the line fill color (semi-transparent), `borderColor: '#10b981'` is the line color
  - Add `tension: 0.4`, `pointRadius: 4`, `pointHoverRadius: 6`, `fill: false`, `borderWidth: 2`
  - Remove `borderRadius` and `maxBarThickness` (bar-only options)
  - Add `maxTicksLimit: 10` to x-axis ticks

  Files: `resources/js/Pages/Dashboard.vue`

  Verify: `npm run build` — exits 0, no Vite/Vue compile errors.

---

- [ ] 7. **Add the banner slider to `Dashboard.vue` template.**

  ### 7a — Template placement

  Insert the slider block between the closing `</div>` of `dashboard-hero` and the opening `<section class="dashboard-lead ...">` tag.

  The slider is conditionally shown only when `banners.length > 0`:
  ```html
  <!-- Banner Slider -->
  <div v-if="banners.length > 0" class="dashboard-banner-slider relative overflow-hidden rounded-2xl shadow-md" style="height:280px">
    <!-- Slides -->
    <div
      v-for="(banner, idx) in banners"
      :key="banner.id"
      class="absolute inset-0 transition-opacity duration-700"
      :class="idx === activeSlide ? 'opacity-100 z-10' : 'opacity-0 z-0'"
      @mouseenter="pauseSlider"
      @mouseleave="resumeSlider"
    >
      <!-- Background image -->
      <img
        :src="banner.image_url"
        :alt="banner.title || 'Banner'"
        class="w-full h-full object-cover"
      />
      <!-- Dark gradient overlay -->
      <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>
      <!-- Text content -->
      <div class="absolute bottom-0 left-0 right-0 p-5 z-10">
        <p v-if="banner.caption" class="text-xs text-slate-300 font-medium mb-1">{{ banner.caption }}</p>
        <p v-if="banner.title" class="text-xl sm:text-2xl font-black text-white leading-tight">{{ banner.title }}</p>
      </div>
      <!-- Admin edit overlay (pencil icon, shown on slide hover) -->
      <div
        v-if="isAdmin"
        class="absolute top-3 right-3 z-20 opacity-0 group-hover:opacity-100 transition-opacity"
      >
        <button
          type="button"
          class="btn btn-sm btn-circle bg-black/50 border-0 text-white hover:bg-black/70"
          @click.stop="openEditModal(banner)"
          title="Edit banner"
        >
          <v-icon name="hi-pencil" class="w-4 h-4" />
        </button>
      </div>
    </div>

    <!-- Prev / Next arrows -->
    <button
      v-if="banners.length > 1"
      type="button"
      class="absolute left-3 top-1/2 -translate-y-1/2 z-20 btn btn-sm btn-circle bg-black/40 border-0 text-white hover:bg-black/60"
      @click="prevSlide"
      aria-label="Previous banner"
    >
      <v-icon name="hi-chevron-left" class="w-5 h-5" />
    </button>
    <button
      v-if="banners.length > 1"
      type="button"
      class="absolute right-3 top-1/2 -translate-y-1/2 z-20 btn btn-sm btn-circle bg-black/40 border-0 text-white hover:bg-black/60"
      @click="nextSlide"
      aria-label="Next banner"
    >
      <v-icon name="hi-chevron-right" class="w-5 h-5" />
    </button>

    <!-- Dot indicators -->
    <div v-if="banners.length > 1" class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex gap-1.5">
      <button
        v-for="(_, idx) in banners"
        :key="idx"
        type="button"
        class="w-2 h-2 rounded-full transition-all duration-200"
        :class="idx === activeSlide ? 'bg-white w-4' : 'bg-white/50'"
        @click="goToSlide(idx)"
        :aria-label="`Go to slide ${idx + 1}`"
      />
    </div>

    <!-- Admin: add first banner button (only when no banners exist — shown above via v-if) -->
  </div>
  <!-- Admin: add banner button (always visible to admin) -->
  <div v-if="isAdmin" class="flex justify-end">
    <button
      type="button"
      class="btn btn-xs btn-outline gap-1 mt-1"
      @click="openAddModal"
    >
      <v-icon name="hi-plus" class="w-3 h-3" />
      {{ banners.length === 0 ? 'Add banner slide' : 'Add slide' }}
    </button>
  </div>
  ```

  Add mobile height override via inline style on smaller screens using a `<style>` block at the bottom of the SFC (or Tailwind responsive classes — use `sm:` prefix):
  - Desktop ≥640px: `height: 280px`
  - Mobile <640px: `height: 180px`

  Replace the `style="height:280px"` with Tailwind classes: `class="... h-[180px] sm:h-[280px]"`.

  ### 7b — Admin modal template

  Add a modal at the bottom of the template (before the closing `</AppLayout>`):
  ```html
  <!-- Admin Banner Modal -->
  <div v-if="isAdmin && bannerModal.open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4" @click.self="closeBannerModal">
    <div class="bg-base-100 rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="font-black text-base">{{ bannerModal.id ? 'Edit Slide' : 'Add Slide' }}</h3>
        <button type="button" class="btn btn-sm btn-circle btn-ghost" @click="closeBannerModal">✕</button>
      </div>
      <!-- Image preview -->
      <div class="relative w-full h-40 rounded-xl overflow-hidden bg-base-200 flex items-center justify-center cursor-pointer" @click="triggerImagePick">
        <img v-if="bannerModal.previewUrl" :src="bannerModal.previewUrl" class="w-full h-full object-cover" alt="Preview" />
        <div v-else class="text-center text-xs text-base-content/50">
          <v-icon name="hi-photograph" class="w-8 h-8 mx-auto mb-1" />
          Click to choose image
        </div>
        <input ref="bannerFileInput" type="file" accept="image/*" class="hidden" @change="onBannerFileChange" />
      </div>
      <!-- Title -->
      <div>
        <label class="text-xs font-bold uppercase tracking-wider text-base-content/60">Title</label>
        <input v-model="bannerModal.title" type="text" class="input input-bordered w-full mt-1 text-sm" placeholder="Slide title..." maxlength="120" />
      </div>
      <!-- Caption -->
      <div>
        <label class="text-xs font-bold uppercase tracking-wider text-base-content/60">Caption</label>
        <input v-model="bannerModal.caption" type="text" class="input input-bordered w-full mt-1 text-sm" placeholder="Caption above title..." maxlength="240" />
      </div>
      <!-- Sort order -->
      <div>
        <label class="text-xs font-bold uppercase tracking-wider text-base-content/60">Sort order</label>
        <input v-model.number="bannerModal.sort_order" type="number" min="0" class="input input-bordered w-full mt-1 text-sm" placeholder="0" />
      </div>
      <!-- Action buttons -->
      <div class="flex gap-2 pt-2">
        <button type="button" class="btn btn-primary flex-1 btn-sm" :disabled="bannerModal.saving" @click="saveBanner">
          <span v-if="bannerModal.saving" class="loading loading-spinner loading-xs"></span>
          {{ bannerModal.id ? 'Save changes' : 'Upload & save' }}
        </button>
        <button v-if="bannerModal.id" type="button" class="btn btn-error btn-sm" :disabled="bannerModal.saving" @click="deleteBanner(bannerModal.id)">
          Delete
        </button>
      </div>
    </div>
  </div>
  ```

  Files: `resources/js/Pages/Dashboard.vue`

  Verify: `npm run build` — exits 0.

---

- [ ] 8. **Add slider + modal logic to `Dashboard.vue` `<script setup>`.**

  Add the following imports and reactive state at the top of `<script setup>`, after the existing imports:
  ```js
  import { router, Link, usePage } from '@inertiajs/vue3';
  // (replace the existing `import { Link, usePage } from '@inertiajs/vue3';` line)
  ```

  Add reactive state and computed:
  ```js
  // Slider state
  const activeSlide = ref(0);
  let sliderTimer = null;

  const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

  function startSlider() {
    if (!props.banners || props.banners.length <= 1) return;
    sliderTimer = setInterval(() => {
      activeSlide.value = (activeSlide.value + 1) % props.banners.length;
    }, 5000);
  }

  function stopSlider() {
    clearInterval(sliderTimer);
    sliderTimer = null;
  }

  function pauseSlider() { stopSlider(); }
  function resumeSlider() { startSlider(); }

  function nextSlide() {
    if (!props.banners.length) return;
    activeSlide.value = (activeSlide.value + 1) % props.banners.length;
  }

  function prevSlide() {
    if (!props.banners.length) return;
    activeSlide.value = (activeSlide.value - 1 + props.banners.length) % props.banners.length;
  }

  function goToSlide(idx) {
    activeSlide.value = idx;
  }

  // Admin modal state
  const bannerFileInput = ref(null);
  const bannerModal = ref({
    open: false,
    id: null,
    previewUrl: null,
    file: null,
    title: '',
    caption: '',
    sort_order: 0,
    saving: false,
  });

  function openAddModal() {
    bannerModal.value = { open: true, id: null, previewUrl: null, file: null, title: '', caption: '', sort_order: props.banners.length, saving: false };
  }

  function openEditModal(banner) {
    bannerModal.value = {
      open: true,
      id: banner.id,
      previewUrl: banner.image_url,
      file: null,
      title: banner.title || '',
      caption: banner.caption || '',
      sort_order: banner.sort_order ?? 0,
      saving: false,
    };
  }

  function closeBannerModal() {
    bannerModal.value.open = false;
  }

  function triggerImagePick() {
    bannerFileInput.value?.click();
  }

  function onBannerFileChange(e) {
    const file = e.target.files[0];
    if (!file) return;
    bannerModal.value.file = file;
    bannerModal.value.previewUrl = URL.createObjectURL(file);
  }

  function saveBanner() {
    bannerModal.value.saving = true;
    const data = new FormData();
    if (bannerModal.value.file) data.append('image', bannerModal.value.file);
    data.append('title', bannerModal.value.title || '');
    data.append('caption', bannerModal.value.caption || '');
    data.append('sort_order', String(bannerModal.value.sort_order ?? 0));

    if (bannerModal.value.id) {
      // Update: POST to /dashboard-banners/{id}
      router.post(`/dashboard-banners/${bannerModal.value.id}`, data, {
        forceFormData: true,
        onSuccess: () => { bannerModal.value.open = false; },
        onFinish: () => { bannerModal.value.saving = false; },
      });
    } else {
      // Create
      router.post('/dashboard-banners', data, {
        forceFormData: true,
        onSuccess: () => { bannerModal.value.open = false; },
        onFinish: () => { bannerModal.value.saving = false; },
      });
    }
  }

  function deleteBanner(id) {
    if (!confirm('Delete this banner slide?')) return;
    bannerModal.value.saving = true;
    router.delete(`/dashboard-banners/${id}`, {
      onSuccess: () => { bannerModal.value.open = false; },
      onFinish: () => { bannerModal.value.saving = false; },
    });
  }
  ```

  At the end of `onMounted`, after the existing chart setup, add:
  ```js
  // Start banner slider
  startSlider();
  ```

  Also add an `onUnmounted` hook to clear the timer:
  ```js
  import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
  // (update the existing vue import to include onUnmounted)
  ```
  ```js
  onUnmounted(() => {
    stopSlider();
  });
  ```

  Files: `resources/js/Pages/Dashboard.vue`

  Verify: `npm run build` — exits 0, no TypeScript/Vue errors in output.

---

- [ ] 9. **Add edit overlay hover group class to slide wrapper.**

  The edit button uses `group-hover:opacity-100` but the parent `<div>` for each slide does not have the `group` class yet. Add `group` to the per-slide wrapper div:

  ```html
  <div
    v-for="(banner, idx) in banners"
    :key="banner.id"
    class="absolute inset-0 transition-opacity duration-700 group"
    ...
  >
  ```

  This is a template-only fix, part of the `Dashboard.vue` changes.

  Files: `resources/js/Pages/Dashboard.vue`

  Verify: `npm run build` — exits 0.

---

- [ ] 10. **Run final build and smoke test.**

  1. `php artisan migrate` — confirm `dashboard_banners` table present (should already be from step 1; re-run is harmless).
  2. `php artisan storage:link` — confirm `public/storage` symlink exists.
  3. `npm run build` — Vite build exits 0.
  4. Start the app (`php artisan serve`) and open `/dashboard` in browser.
     - Page loads without 500 errors.
     - With zero banners: no slider shown, admin sees "Add banner slide" button.
     - After uploading a banner via the modal: slider appears with image, title, and caption.
     - The "Total Athletes per Sport Branch" chart renders as a curved line chart (not bars).
     - Non-admin users see no edit overlay and no add button.

  Verify: `php artisan migrate --pretend` — shows "Nothing to migrate" (all migrations already applied).

---

## Dependency order summary

| Step | Depends on |
|------|-----------|
| 1 (migration) | — |
| 2 (model) | 1 |
| 3 (controller) | 2 |
| 4 (routes) | 3 |
| 5 (DashboardController update) | 2 |
| 6 (Dashboard.vue — prop + line chart) | — (frontend only) |
| 7 (slider template) | 6 |
| 8 (slider JS logic) | 6, 7 |
| 9 (group class fix) | 7 |
| 10 (smoke test) | 1–9 |

Steps 1–5 (backend) and step 6 (chart conversion) are independent of each other and can be done in any interleaved order, but complete all backend steps before the smoke test.
