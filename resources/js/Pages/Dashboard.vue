<template>
  <AppLayout>
    <div class="dashboard-page w-full space-y-6 pb-6">
      <!-- Header Banner -->
      <div class="dashboard-hero relative overflow-hidden rounded-2xl p-6 sm:p-8 text-white shadow-md border border-slate-700/50">
        <!-- Background decorative ambient circles -->
        <div class="absolute -right-10 -bottom-10 w-64 h-64 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute right-1/3 -top-10 w-48 h-48 bg-teal-500/10 rounded-full blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
          <div class="space-y-2 max-w-2xl">
            <p class="dashboard-greeting">Welcome back, {{ dashboardUser }}</p>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/10 backdrop-blur-md border border-white/15 text-xs font-semibold text-indigo-200">
              <span class="w-2 h-2 rounded-full bg-cyan-300"></span>
              <span>Performance analytics overview</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white">
              Physical Performance Overview
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 font-medium leading-relaxed">
              Global statistics summary, athlete demographics, and physical test performance benchmarks.
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
              <Link href="/physical-assessment" class="btn btn-primary btn-sm gap-2">
                <v-icon name="bi-laptop" class="w-4 h-4" />
                Start assessment
              </Link>
              <Link href="/athletes/create" class="btn btn-outline btn-sm gap-2 border-white/20 text-white hover:bg-white/10">
                <v-icon name="hi-plus" class="w-4 h-4" />
                Add athlete
              </Link>
            </div>
          </div>

          <div class="flex items-center gap-3 bg-white/10 backdrop-blur-md border border-white/15 rounded-xl p-3.5 sm:p-4 text-xs font-bold shrink-0">
            <div class="w-10 h-10 rounded-lg bg-indigo-500/20 border border-indigo-400/30 flex items-center justify-center text-indigo-300">
              <v-icon name="hi-users" class="w-5 h-5" />
            </div>
            <div>
              <span class="text-xs uppercase tracking-wider text-slate-300 block font-semibold">Registered athletes</span>
              <span class="text-2xl font-black text-white"><span class="text-cyan-300">{{ kpi.total_athletes || 0 }}</span> athletes</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ─── Banner Slider ─────────────────────────────────────────── -->
      <div v-if="banners.length > 0" class="relative overflow-hidden rounded-2xl shadow-md" style="aspect-ratio: auto;">
        <!-- Invisible first image to set container height -->
        <img
          :src="banners[0].image_url"
          class="w-full h-auto block invisible"
          aria-hidden="true"
        />
        <!-- Slides (all absolute, overlapping) -->
        <div
          v-for="(banner, idx) in banners"
          :key="banner.id"
          class="absolute inset-0 transition-opacity duration-700 group overflow-hidden"
          :class="idx === activeSlide ? 'opacity-100 z-10' : 'opacity-0 z-0'"
          @mouseenter="pauseSlider"
          @mouseleave="resumeSlider"
        >
          <img
            :src="banner.image_url"
            :alt="banner.title || 'Banner'"
            class="w-full h-full block pointer-events-none"
            :style="{
              objectFit: 'cover',
              objectPosition: `${banner.crop_x ?? 50}% ${banner.crop_y ?? 50}%`,
              transform: `scale(${banner.crop_zoom || 1})`,
              transformOrigin: `${banner.crop_x ?? 50}% ${banner.crop_y ?? 50}%`,
            }"
          />
          <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/30 to-transparent"></div>
          <div class="absolute bottom-0 left-0 right-0 p-5 z-10">
            <p v-if="banner.caption" class="text-xs text-slate-300 font-medium mb-1">{{ banner.caption }}</p>
            <p v-if="banner.title" class="text-xl sm:text-2xl font-black text-white leading-tight drop-shadow">{{ banner.title }}</p>
          </div>
          <div v-if="isAdmin" class="absolute top-3 right-3 z-20 opacity-0 group-hover:opacity-100 transition-opacity">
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
            class="h-2 rounded-full transition-all duration-200"
            :class="idx === activeSlide ? 'bg-white w-4' : 'bg-white/50 w-2'"
            @click="goToSlide(idx)"
            :aria-label="`Go to slide ${idx + 1}`"
          />
        </div>
      </div>
      <!-- Admin: add slide button -->
      <div v-if="isAdmin && banners.length < 5" class="flex justify-end">
        <button
          type="button"
          class="btn btn-xs btn-outline gap-1"
          @click="openAddModal"
        >
          <v-icon name="hi-plus" class="w-3 h-3" />
          {{ banners.length === 0 ? 'Add banner slide' : 'Add slide' }}
        </button>
      </div>
      <!-- ─────────────────────────────────────────────────────────────── -->

      <section class="dashboard-lead grid grid-cols-1 lg:grid-cols-12 gap-5" aria-label="Performance overview and shortcuts">
        <div class="dashboard-lead-chart card bg-base-100 border border-base-200/80 overflow-hidden lg:col-span-8">
          <div class="dashboard-section-heading flex items-center justify-between gap-3 flex-wrap border-b border-base-200/60 bg-base-200/30 px-5 py-4">
            <div>
              <p class="dashboard-eyebrow uppercase tracking-widest">Performance snapshot</p>
              <h2 class="text-xl font-bold text-base-content">Average score by sport branch</h2>
            </div>
            <span class="text-xs font-semibold text-base-content/70">Average score · percent</span>
          </div>
          <div class="p-5">
            <div v-if="hasSportPerformanceData" class="h-64 sm:h-72">
              <canvas ref="chartCaborRef" role="img" aria-label="Average performance score for each sport branch, shown as a percentage." aria-describedby="sport-performance-summary"></canvas>
              <table id="sport-performance-summary" class="sr-only">
                <caption>Average performance score by sport branch</caption>
                <thead><tr><th scope="col">Sport branch</th><th scope="col">Average score, percent</th></tr></thead>
                <tbody>
                  <tr v-for="item in performanceBySport" :key="item.name">
                    <th scope="row">{{ item.name }}</th><td>{{ item.average_score }}%</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div v-else class="h-64 sm:h-72 flex flex-col items-center justify-center text-center p-6 border border-dashed border-base-content/15 rounded-xl bg-base-200/20">
              <p class="text-base font-bold text-base-content/80">No sport performance data yet</p>
              <p class="text-sm text-base-content/70 max-w-md mt-1">Average scores appear after physical assessment results are recorded.</p>
            </div>
          </div>
        </div>

        <aside class="dashboard-lead-summary lg:col-span-4 flex flex-col gap-4">
          <div class="dashboard-summary-primary card p-5 relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-0.5 bg-primary/60"></div>
            <p class="dashboard-eyebrow uppercase tracking-widest">Athlete registry</p>
            <p class="text-sm text-base-content/70">Registered athletes</p>
            <p class="text-4xl font-black tracking-tight text-white">{{ kpi.total_athletes || 0 }}</p>
            <div class="mt-2 flex items-center justify-between border-t border-white/10 pt-3 text-sm">
              <span class="text-base-content/70">Overall average score</span>
              <strong class="text-cyan-300">{{ kpi.average_score ? Number(kpi.average_score).toFixed(1) + '%' : '0%' }}</strong>
            </div>
          </div>
          <div class="dashboard-shortcuts card p-5">
            <p class="dashboard-eyebrow uppercase tracking-widest">Get started</p>
            <p class="text-sm font-semibold text-base-content">Choose a workflow</p>
            <Link href="/physical-assessment" class="dashboard-shortcut-link">
              <span class="dashboard-shortcut-icon"><v-icon name="bi-laptop" class="w-4 h-4" /></span>
              <span><strong>Start assessment</strong><small>Record a physical test</small></span>
              <v-icon name="hi-arrow-right" class="w-4 h-4 ml-auto" />
            </Link>
            <Link href="/athletes/create" class="dashboard-shortcut-link">
              <span class="dashboard-shortcut-icon"><v-icon name="hi-plus" class="w-4 h-4" /></span>
              <span><strong>Add athlete</strong><small>Create an athlete profile</small></span>
              <v-icon name="hi-arrow-right" class="w-4 h-4 ml-auto" />
            </Link>
          </div>
        </aside>
      </section>

      <!-- Compact overview metrics -->
      <div class="dashboard-kpis grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <!-- Card 1: Total Athletes -->
        <div class="group card bg-base-100 border border-base-200/80 rounded-lg shadow-xs p-4 hover:-translate-y-1 hover:shadow-md hover:border-emerald-500/40 transition-all duration-200 relative overflow-hidden">
          <div class="absolute top-0 left-0 right-0 h-1 bg-emerald-500"></div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-base-content/70">Total athletes</span>
            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center group-hover:scale-110 transition-transform">
              <v-icon name="hi-users" class="w-5 h-5" />
            </div>
          </div>
          <div class="text-2xl font-black text-emerald-600 dark:text-emerald-400 tracking-tight">{{ kpi.total_athletes || 0 }}</div>
          <div class="text-xs text-base-content/60 font-semibold mt-1">Registered profiles</div>
        </div>

        <!-- Card 2: Male Athletes -->
        <div class="group card bg-base-100 border border-base-200/80 rounded-lg shadow-xs p-4 hover:-translate-y-1 hover:shadow-md hover:border-sky-500/40 transition-all duration-200 relative overflow-hidden">
          <div class="absolute top-0 left-0 right-0 h-1 bg-sky-500"></div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-base-content/70">Male athletes</span>
            <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center group-hover:scale-110 transition-transform">
              <v-icon name="hi-user-group" class="w-5 h-5" />
            </div>
          </div>
          <div class="text-2xl font-black text-sky-600 dark:text-sky-400 tracking-tight">{{ kpi.male_athletes || 0 }}</div>
          <div class="inline-flex items-center gap-1 text-xs font-bold text-sky-400 mt-1">
            <span>Average score:</span>
            <span>{{ kpi.male_avg_score ? Number(kpi.male_avg_score).toFixed(1) + '%' : '-' }}</span>
          </div>
        </div>

        <!-- Card 3: Female Athletes -->
        <div class="group card bg-base-100 border border-base-200/80 rounded-lg shadow-xs p-4 hover:-translate-y-1 hover:shadow-md hover:border-pink-500/40 transition-all duration-200 relative overflow-hidden">
          <div class="absolute top-0 left-0 right-0 h-1 bg-pink-500"></div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-base-content/70">Female athletes</span>
            <div class="w-9 h-9 rounded-xl bg-pink-500/10 text-pink-600 dark:text-pink-400 flex items-center justify-center group-hover:scale-110 transition-transform">
              <v-icon name="hi-user-group" class="w-5 h-5" />
            </div>
          </div>
          <div class="text-2xl font-black text-pink-600 dark:text-pink-400 tracking-tight">{{ kpi.female_athletes || 0 }}</div>
          <div class="inline-flex items-center gap-1 text-xs font-bold text-pink-400 mt-1">
            <span>Average score:</span>
            <span>{{ kpi.female_avg_score ? Number(kpi.female_avg_score).toFixed(1) + '%' : '-' }}</span>
          </div>
        </div>

        <!-- Card 4: Overall Avg Score -->
        <div class="group card bg-base-100 border border-base-200/80 rounded-lg shadow-xs p-4 hover:-translate-y-1 hover:shadow-md hover:border-violet-500/40 transition-all duration-200 relative overflow-hidden">
          <div class="absolute top-0 left-0 right-0 h-1 bg-violet-500"></div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-base-content/70">Overall average</span>
            <div class="w-9 h-9 rounded-xl bg-violet-500/10 text-violet-600 dark:text-violet-400 flex items-center justify-center group-hover:scale-110 transition-transform">
              <v-icon name="hi-adjustments" class="w-5 h-5" />
            </div>
          </div>
          <div class="text-2xl font-black text-violet-600 dark:text-violet-400 tracking-tight">
            {{ kpi.average_score ? Number(kpi.average_score).toFixed(1) + '%' : '0%' }}
          </div>
          <div class="text-xs text-base-content/60 font-semibold mt-1">Mean performance score</div>
        </div>

        <!-- Card 5: Sport Branches -->
        <div class="group card bg-base-100 border border-base-200/80 rounded-lg shadow-xs p-4 hover:-translate-y-1 hover:shadow-md hover:border-amber-500/40 transition-all duration-200 relative overflow-hidden">
          <div class="absolute top-0 left-0 right-0 h-1 bg-amber-500"></div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-base-content/70">Sport branches</span>
            <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center group-hover:scale-110 transition-transform">
              <v-icon name="bi-trophy" class="w-5 h-5" />
            </div>
          </div>
          <div class="text-2xl font-black text-amber-600 dark:text-amber-400 tracking-tight">{{ kpi.total_sports || 0 }}</div>
          <div class="text-xs text-base-content/60 font-semibold mt-1">Registered branches</div>
        </div>

        <!-- Card 6: Data Folders -->
        <div class="group card bg-base-100 border border-base-200/80 rounded-lg shadow-xs p-4 hover:-translate-y-1 hover:shadow-md hover:border-cyan-500/40 transition-all duration-200 relative overflow-hidden">
          <div class="absolute top-0 left-0 right-0 h-1 bg-cyan-500"></div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <span class="text-xs font-extrabold uppercase tracking-wider text-base-content/70">Data folders</span>
            <div class="w-9 h-9 rounded-xl bg-cyan-500/10 text-cyan-600 dark:text-cyan-400 flex items-center justify-center group-hover:scale-110 transition-transform">
              <v-icon name="hi-folder" class="w-5 h-5" />
            </div>
          </div>
          <div class="text-2xl font-black text-cyan-600 dark:text-cyan-400 tracking-tight">{{ kpi.total_folders || 0 }}</div>
          <div class="text-xs text-base-content/60 font-semibold mt-1">Assessment groups</div>
        </div>
      </div>

      <div class="space-y-6">
        <!-- Chart 1: Total Athletes per Sport Branch -->
        <div class="card bg-base-100 border border-base-200/80 rounded-lg shadow-xs overflow-hidden">
          <div class="px-5 py-4 border-b border-base-200/60 bg-base-200/30 flex items-center justify-between gap-2 flex-wrap">
            <div class="flex items-center gap-2">
              <div class="w-2.5 h-2.5 rounded-full bg-emerald-500"></div>
              <h3 class="font-extrabold text-sm text-base-content uppercase tracking-widest">Total Athletes per Sport Branch</h3>
            </div>
            <span class="text-[10px] font-bold text-base-content/60 uppercase tracking-wider">Registered athletes</span>
          </div>
          <div class="p-5">
            <div v-if="hasSportCountData" class="h-64 sm:h-72">
              <canvas ref="chartCountRef" role="img" aria-label="Athlete count by sport branch." aria-describedby="athlete-count-summary"></canvas>
              <table id="athlete-count-summary" class="sr-only">
                <caption>Registered athlete count by sport branch</caption>
                <thead><tr><th scope="col">Sport branch</th><th scope="col">Athlete count</th></tr></thead>
                <tbody>
                  <tr v-for="item in athletesBySport" :key="item.name">
                    <th scope="row">{{ item.name }}</th><td>{{ item.athletes_count }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div v-else class="h-64 sm:h-72 flex flex-col items-center justify-center text-center p-6 border border-dashed border-base-content/15 rounded-xl bg-base-200/20">
              <div class="w-12 h-12 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-3">
                <v-icon name="hi-users" class="w-6 h-6" />
              </div>
              <p class="text-sm font-bold text-base-content/80">No Athletes Registered Yet</p>
              <p class="text-sm text-base-content/70 max-w-xs mt-1">Athlete counts will appear after athletes are assigned to sport branches.</p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Chart 3: Average Performance by Gender -->
          <div class="card bg-base-100 border border-base-200/80 rounded-lg shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-base-200/60 bg-base-200/30 flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-pink-500"></div>
                <h3 class="font-extrabold text-sm text-base-content uppercase tracking-widest">Average Performance by Gender</h3>
              </div>
              <span class="text-xs font-bold text-base-content/60 uppercase tracking-wider">By gender</span>
            </div>
            <div class="p-5">
              <div v-if="hasGenderData" class="h-64 sm:h-72">
                <canvas ref="chartGenderRef" role="img" aria-label="Average physical assessment score by gender." aria-describedby="gender-performance-summary"></canvas>
                <table id="gender-performance-summary" class="sr-only">
                  <caption>Average performance score by gender</caption>
                  <thead><tr><th scope="col">Gender</th><th scope="col">Average score, percent</th><th scope="col">Athlete count</th></tr></thead>
                  <tbody>
                    <tr v-for="item in performanceByGender" :key="item.gender">
                      <th scope="row">{{ item.gender }}</th><td>{{ item.average_score }}%</td><td>{{ item.athlete_count }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="h-64 sm:h-72 flex flex-col items-center justify-center text-center p-6 border border-dashed border-base-content/15 rounded-xl bg-base-200/20">
                <div class="w-12 h-12 rounded-full bg-pink-500/10 text-pink-600 dark:text-pink-400 flex items-center justify-center mb-3">
                  <v-icon name="hi-user-group" class="w-6 h-6" />
                </div>
                <p class="text-sm font-bold text-base-content/80">No Gender Assessment Data Available</p>
                <p class="text-xs text-base-content/50 max-w-xs mt-1">Assessment scores will be visualized once athletes complete their physical tests.</p>
              </div>
            </div>
          </div>

          <!-- Chart 4: Average Performance by Benchmark Age Group -->
          <div class="card bg-base-100 border border-base-200/80 rounded-lg shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-base-200/60 bg-base-200/30 flex items-center justify-between gap-2 flex-wrap">
              <div class="flex items-center gap-2">
                <div class="w-2.5 h-2.5 rounded-full bg-purple-600"></div>
                <h3 class="font-extrabold text-sm text-base-content uppercase tracking-widest">Average Performance by Benchmark Age Group</h3>
              </div>
              <span class="text-xs font-bold text-base-content/60 uppercase tracking-wider">Benchmark age categories</span>
            </div>
            <div class="p-5">
              <div v-if="hasAgeGroupData" class="h-64 sm:h-72">
                <canvas ref="chartAgeRef" role="img" aria-label="Average physical assessment score by benchmark age group." aria-describedby="age-performance-summary"></canvas>
                <table id="age-performance-summary" class="sr-only">
                  <caption>Average performance score by benchmark age group</caption>
                  <thead><tr><th scope="col">Age group</th><th scope="col">Average score, percent</th></tr></thead>
                  <tbody>
                    <tr v-for="item in performanceByAgeGroup" :key="item.age_group">
                      <th scope="row">{{ item.age_group }}</th><td>{{ item.average_score }}%</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else class="h-64 sm:h-72 flex flex-col items-center justify-center text-center p-6 border border-dashed border-base-content/15 rounded-xl bg-base-200/20">
                <div class="w-12 h-12 rounded-full bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-3">
                  <v-icon name="hi-adjustments" class="w-6 h-6" />
                </div>
                <p class="text-sm font-bold text-base-content/80">No Age Group Assessment Data Available</p>
                <p class="text-xs text-base-content/50 max-w-xs mt-1">Average benchmark scores by age group will appear here after physical test sessions.</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Per-Folder Statistics Section (admin only) -->
      <template v-if="folderStats.length > 0">
        <div class="mt-4 pt-4 border-t border-base-200/60">
          <div class="flex items-center gap-2 mb-4">
            <div class="w-2.5 h-2.5 rounded-full bg-cyan-500"></div>
            <h2 class="font-black text-base text-base-content tracking-tight">Statistics per Data Folder</h2>
            <span class="text-[10px] font-bold text-base-content/40 uppercase tracking-wider ml-1">({{ folderStats.length }} folder{{ folderStats.length !== 1 ? 's' : '' }})</span>
          </div>

          <div class="space-y-3">
            <div
              v-for="(folder, index) in folderStats"
              :key="folder.id"
              class="card bg-base-100 border border-base-200/80 rounded-lg shadow-xs overflow-hidden"
            >
              <!-- Card header (always visible, clickable) -->
              <button
                type="button"
                class="folder-disclosure w-full text-left px-5 py-4 border-b border-base-200/60 bg-base-200/30 flex items-center justify-between gap-2 flex-wrap cursor-pointer select-none"
                :id="`folder-toggle-${folder.id}`"
                :aria-expanded="expandedFolders.has(index)"
                :aria-controls="`folder-panel-${folder.id}`"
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
                  <div
                    class="w-6 h-6 rounded-full bg-base-200 flex items-center justify-center transition-transform duration-200"
                    :class="{ 'rotate-180': expandedFolders.has(index) }"
                  >
                    <v-icon name="hi-chevron-down" class="w-4 h-4 text-base-content/60" />
                  </div>
                </div>
              </button>

              <!-- Expanded content -->
              <div v-show="expandedFolders.has(index)" :id="`folder-panel-${folder.id}`" role="region" :aria-labelledby="`folder-toggle-${folder.id}`" class="p-5 space-y-5">
                <!-- 4 mini KPI cards -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                  <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                    <div class="absolute top-0 left-0 right-0 h-0.5 bg-emerald-500"></div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Total</p>
                    <p class="text-xl font-black text-emerald-600 dark:text-emerald-400">{{ folder.kpi.total_athletes ?? 0 }}</p>
                    <p class="text-[9px] text-base-content/40 font-semibold">athletes</p>
                  </div>
                  <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                    <div class="absolute top-0 left-0 right-0 h-0.5 bg-sky-500"></div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Male (L)</p>
                    <p class="text-xl font-black text-sky-600 dark:text-sky-400">{{ folder.kpi.male_athletes ?? 0 }}</p>
                    <p class="text-[9px] text-sky-500 font-bold">avg: {{ folder.kpi.male_avg_score ? Number(folder.kpi.male_avg_score).toFixed(1) + '%' : '-' }}</p>
                  </div>
                  <div class="card bg-base-200/40 border border-base-200/60 rounded-xl p-3 relative overflow-hidden">
                    <div class="absolute top-0 left-0 right-0 h-0.5 bg-pink-500"></div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-base-content/50 mb-1">Female (P)</p>
                    <p class="text-xl font-black text-pink-600 dark:text-pink-400">{{ folder.kpi.female_athletes ?? 0 }}</p>
                    <p class="text-[9px] text-pink-500 font-bold">avg: {{ folder.kpi.female_avg_score ? Number(folder.kpi.female_avg_score).toFixed(1) + '%' : '-' }}</p>
                  </div>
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
                  <div class="card bg-base-200/40 border border-base-200/60 rounded-xl overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-base-200/50 bg-base-200/50 flex items-center gap-1.5">
                      <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                      <span class="text-[11px] font-bold text-base-content">Athletes per Sport</span>
                    </div>
                    <div class="p-3">
                      <div v-if="folder.athletesBySport?.some(d => d.athletes_count > 0)" class="h-48">
                        <canvas :ref="el => { folderAthleteChartRefs[index] = el }" role="img" :aria-label="`Athlete count by sport in ${folder.name}.`" :aria-describedby="`folder-athletes-summary-${folder.id}`"></canvas>
                        <table :id="`folder-athletes-summary-${folder.id}`" class="sr-only">
                          <caption>Athlete count by sport in {{ folder.name }}</caption>
                          <thead><tr><th scope="col">Sport</th><th scope="col">Athletes</th></tr></thead>
                          <tbody><tr v-for="item in folder.athletesBySport" :key="item.name"><th scope="row">{{ item.name }}</th><td>{{ item.athletes_count }}</td></tr></tbody>
                        </table>
                      </div>
                      <div v-else class="h-48 flex items-center justify-center text-xs text-base-content/40 font-medium">No data</div>
                    </div>
                  </div>
                  <div class="card bg-base-200/40 border border-base-200/60 rounded-xl overflow-hidden">
                    <div class="px-4 py-2.5 border-b border-base-200/50 bg-base-200/50 flex items-center gap-1.5">
                      <div class="w-2 h-2 rounded-full bg-blue-600"></div>
                      <span class="text-[11px] font-bold text-base-content">Avg Performance per Sport</span>
                    </div>
                    <div class="p-3">
                      <div v-if="folder.performanceBySport?.some(d => d.average_score > 0)" class="h-48">
                        <canvas :ref="el => { folderPerfChartRefs[index] = el }" role="img" :aria-label="`Average performance score by sport in ${folder.name}.`" :aria-describedby="`folder-performance-summary-${folder.id}`"></canvas>
                        <table :id="`folder-performance-summary-${folder.id}`" class="sr-only">
                          <caption>Average performance score by sport in {{ folder.name }}</caption>
                          <thead><tr><th scope="col">Sport</th><th scope="col">Average score, percent</th></tr></thead>
                          <tbody><tr v-for="item in folder.performanceBySport" :key="item.name"><th scope="row">{{ item.name }}</th><td>{{ item.average_score }}%</td></tr></tbody>
                        </table>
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
    </div>

    <!-- ─── Admin Banner Modal ────────────────────────────────────────── -->
    <div
      v-if="isAdmin && bannerModal.open"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
      @click.self="closeBannerModal"
    >
      <div class="bg-base-100 rounded-2xl shadow-2xl w-full max-w-md p-6 space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-black text-base">{{ bannerModal.id ? 'Edit Slide' : 'Add Slide' }}</h3>
          <button type="button" class="btn btn-sm btn-circle btn-ghost" @click="closeBannerModal">✕</button>
        </div>

        <!-- Crop editor — same 16:5 aspect ratio as slider -->
        <div>
          <label class="text-xs font-bold uppercase tracking-wider text-base-content/60 block mb-1.5">
            {{ bannerModal.previewUrl ? 'Drag to reposition · Scroll to zoom' : 'Click to choose image' }}
          </label>
          <div
            ref="cropBoxRef"
            class="relative w-full overflow-hidden rounded-xl bg-base-200 cursor-crosshair select-none min-h-[120px]"
            @mousedown="onCropDragStart"
            @touchstart.prevent="onCropTouchStart"
            @wheel.prevent="onCropWheel"
            @click="!bannerModal.previewUrl && triggerImagePick()"
          >
            <img
              v-if="bannerModal.previewUrl"
              :src="bannerModal.previewUrl"
              class="w-full h-auto block pointer-events-none"
              :style="{
                transform: `scale(${bannerModal.crop_zoom})`,
                transformOrigin: `${bannerModal.crop_x}% ${bannerModal.crop_y}%`,
              }"
              draggable="false"
            />
            <div v-else class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-base-content/40">
              <v-icon name="hi-photograph" class="w-10 h-10" />
              <span class="text-xs font-medium">Click to choose image</span>
            </div>
            <!-- Change image button overlay -->
            <button
              v-if="bannerModal.previewUrl"
              type="button"
              class="absolute bottom-2 right-2 btn btn-xs bg-black/50 border-0 text-white hover:bg-black/70 gap-1"
              @click.stop="triggerImagePick"
            >
              <v-icon name="hi-photograph" class="w-3 h-3" />
              Change
            </button>
          </div>
          <input ref="bannerFileInput" type="file" accept="image/*" class="hidden" @change="onBannerFileChange" />
        </div>

        <!-- Zoom slider -->
        <div v-if="bannerModal.previewUrl">
          <div class="flex items-center gap-3">
            <span class="text-xs text-base-content/50 font-bold">－</span>
            <input
              type="range"
              min="1" max="3" step="0.05"
              v-model.number="bannerModal.crop_zoom"
              class="range range-xs range-primary flex-1"
            />
            <span class="text-xs text-base-content/50 font-bold">＋</span>
          </div>
          <p class="text-xs text-base-content/40 text-center mt-0.5">Zoom: {{ bannerModal.crop_zoom.toFixed(2) }}×</p>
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
          <button
            type="button"
            class="btn btn-primary flex-1 btn-sm"
            :disabled="bannerModal.saving"
            @click="saveBanner"
          >
            <span v-if="bannerModal.saving" class="loading loading-spinner loading-xs"></span>
            {{ bannerModal.id ? 'Save changes' : 'Upload & save' }}
          </button>
          <button
            v-if="bannerModal.id"
            type="button"
            class="btn btn-error btn-sm"
            :disabled="bannerModal.saving"
            @click="deleteBanner(bannerModal.id)"
          >
            Delete
          </button>
        </div>
      </div>
    </div>
    <!-- ──────────────────────────────────────────────────────────────── -->
  </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick, watch } from 'vue';
import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import AppLayout from '@/Layouts/AppLayout.vue';
import { router, Link, usePage } from '@inertiajs/vue3';

const props = defineProps({
  kpi: { type: Object, default: () => ({}) },
  performanceBySport: { type: Array, default: () => [] },
  performanceByGender: { type: Array, default: () => [] },
  athletesBySport: { type: Array, default: () => [] },
  performanceByAgeGroup: { type: Array, default: () => [] },
  folderStats: { type: Array, default: () => [] },
  banners: { type: Array, default: () => [] },
});

const page = usePage();
const dashboardUser = computed(() => page.props.auth?.user?.name || 'there');

const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');

// ─── Banner slider state ──────────────────────────────────────────────────────
const activeSlide = ref(0);
let sliderTimer = null;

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

// ─── Admin banner modal ───────────────────────────────────────────────────────
const bannerFileInput = ref(null);
const cropBoxRef = ref(null);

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
  bannerModal.value = {
    open: true,
    id: null,
    previewUrl: null,
    file: null,
    title: '',
    caption: '',
    sort_order: props.banners.length,
    crop_x: 50,
    crop_y: 50,
    crop_zoom: 1,
    saving: false,
  };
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
    crop_x: banner.crop_x ?? 50,
    crop_y: banner.crop_y ?? 50,
    crop_zoom: banner.crop_zoom ?? 1,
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
  data.append('crop_x',    String(bannerModal.value.crop_x    ?? 50));
  data.append('crop_y',    String(bannerModal.value.crop_y    ?? 50));
  data.append('crop_zoom', String(bannerModal.value.crop_zoom ?? 1));

  if (bannerModal.value.id) {
    router.post(`/dashboard-banners/${bannerModal.value.id}`, data, {
      forceFormData: true,
      onSuccess: () => { bannerModal.value.open = false; },
      onFinish: () => { bannerModal.value.saving = false; },
    });
  } else {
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

// ─── Crop drag logic ──────────────────────────────────────────────────────────
let _cropDragging = false;
let _cropLastX = 0;
let _cropLastY = 0;

function onCropDragStart(e) {
  if (!bannerModal.value.previewUrl) return;
  _cropDragging = true;
  _cropLastX = e.clientX;
  _cropLastY = e.clientY;
  window.addEventListener('mousemove', onCropDragMove);
  window.addEventListener('mouseup', onCropDragEnd);
}

function onCropDragMove(e) {
  if (!_cropDragging) return;
  const box = cropBoxRef.value;
  if (!box) return;
  const rect = box.getBoundingClientRect();
  const sensitivity = 50 / bannerModal.value.crop_zoom;
  const dx = ((e.clientX - _cropLastX) / rect.width)  * sensitivity;
  const dy = ((e.clientY - _cropLastY) / rect.height) * sensitivity;
  _cropLastX = e.clientX;
  _cropLastY = e.clientY;
  // drag right → show more right side → increase crop_x
  bannerModal.value.crop_x = Math.max(0, Math.min(100, bannerModal.value.crop_x - dx));
  bannerModal.value.crop_y = Math.max(0, Math.min(100, bannerModal.value.crop_y - dy));
}

function onCropDragEnd() {
  _cropDragging = false;
  window.removeEventListener('mousemove', onCropDragMove);
  window.removeEventListener('mouseup', onCropDragEnd);
}

function onCropTouchStart(e) {
  if (!bannerModal.value.previewUrl) return;
  const t = e.touches[0];
  _cropDragging = true;
  _cropLastX = t.clientX;
  _cropLastY = t.clientY;
  window.addEventListener('touchmove', onCropTouchMove, { passive: false });
  window.addEventListener('touchend', onCropTouchEnd);
}

function onCropTouchMove(e) {
  e.preventDefault();
  if (!_cropDragging) return;
  const box = cropBoxRef.value;
  if (!box) return;
  const t = e.touches[0];
  const rect = box.getBoundingClientRect();
  const sensitivity = 50 / bannerModal.value.crop_zoom;
  const dx = ((t.clientX - _cropLastX) / rect.width)  * sensitivity;
  const dy = ((t.clientY - _cropLastY) / rect.height) * sensitivity;
  _cropLastX = t.clientX;
  _cropLastY = t.clientY;
  bannerModal.value.crop_x = Math.max(0, Math.min(100, bannerModal.value.crop_x - dx));
  bannerModal.value.crop_y = Math.max(0, Math.min(100, bannerModal.value.crop_y - dy));
}

function onCropTouchEnd() {
  _cropDragging = false;
  window.removeEventListener('touchmove', onCropTouchMove);
  window.removeEventListener('touchend', onCropTouchEnd);
}

function onCropWheel(e) {
  if (!bannerModal.value.previewUrl) return;
  const delta = e.deltaY > 0 ? -0.1 : 0.1;
  bannerModal.value.crop_zoom = Math.max(1, Math.min(3, +(bannerModal.value.crop_zoom + delta).toFixed(2)));
}
// ─────────────────────────────────────────────────────────────────────────────

const chartCaborRef = ref(null);
const chartGenderRef = ref(null);
const chartCountRef = ref(null);
const chartAgeRef = ref(null);

// Per-folder chart refs and instances
const folderAthleteChartRefs = ref([]);
const folderPerfChartRefs    = ref([]);
const folderChartInstances   = ref({});

// Expand/collapse state — first folder open by default
const expandedFolders = ref(new Set([0]));

function toggleFolder(index) {
  if (expandedFolders.value.has(index)) {
    expandedFolders.value.delete(index);
  } else {
    expandedFolders.value.add(index);
  }
  expandedFolders.value = new Set(expandedFolders.value);
}

const hasGenderData = computed(() => {
  return props.performanceByGender?.some(d => Number(d.average_score) > 0 && Number(d.athlete_count) > 0);
});

const hasSportPerformanceData = computed(() => {
  return props.performanceBySport?.some(d => Number(d.average_score) > 0);
});

const hasSportCountData = computed(() => {
  return props.athletesBySport?.some(d => Number(d.athletes_count) > 0);
});

const hasAgeGroupData = computed(() => {
  return props.performanceByAgeGroup?.some(d => Number(d.average_score) > 0);
});

function wrapLabel(label, maxLen = 12) {
  if (Array.isArray(label)) return label;
  if (!label || typeof label !== 'string') return label || '';
  if (label.length <= maxLen) return label;

  const words = label.trim().split(/\s+/);
  if (words.length <= 1) {
    return [label.slice(0, maxLen), label.slice(maxLen)];
  }

  const line1 = [];
  const line2 = [];
  let currentLen = 0;

  for (let i = 0; i < words.length; i++) {
    if (i === 0 || (currentLen + words[i].length + 1 <= maxLen && line2.length === 0)) {
      line1.push(words[i]);
      currentLen += words[i].length + (i > 0 ? 1 : 0);
    } else {
      line2.push(words[i]);
    }
  }

  if (line2.length === 0) return label;
  return [line1.join(' '), line2.join(' ')];
}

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

function initChartsForIndex(index) {
  const folder = props.folderStats[index];
  if (!folder) return;

  const key = `folder_${index}`;

  if (folderChartInstances.value[key + '_athletes']) {
    folderChartInstances.value[key + '_athletes'].destroy();
    folderChartInstances.value[key + '_athletes'] = null;
  }
  if (folderChartInstances.value[key + '_perf']) {
    folderChartInstances.value[key + '_perf'].destroy();
    folderChartInstances.value[key + '_perf'] = null;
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
}

watch(expandedFolders, async (newSet) => {
  await nextTick();
  newSet.forEach(index => {
    initChartsForIndex(index);
  });
}, { deep: false });

onMounted(async () => {
  await nextTick();

  if (chartCaborRef.value && hasSportPerformanceData.value) {
    new Chart(chartCaborRef.value, {
      type: 'bar',
      plugins: [ChartDataLabels],
      data: {
        labels: props.performanceBySport.map(d => wrapLabel(d.name)),
        datasets: [{
          label: 'Average Score (%)',
          data: props.performanceBySport.map(d => d.average_score),
          backgroundColor: '#10b981',
          borderRadius: 8,
          borderSkipped: false,
          maxBarThickness: 45,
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
            formatter: (v) => v !== null && v !== undefined ? Number(v).toFixed(1) + '%' : '',
            font: { weight: 'bold', size: 10 },
            color: '#ffffff'
          }
        },
        scales: {
          y: { 
            min: 0, 
            max: 100,
            grid: { color: 'rgba(248, 250, 252, 0.08)' },
            ticks: { color: '#cbd5e1', font: { size: 10 } }
          },
          x: {
            grid: { display: false },
            ticks: { 
              color: '#cbd5e1',
              font: { size: 9.5 },
              maxTicksLimit: 10,
              maxRotation: 45,
              minRotation: 0
            }
          }
        }
      }
    });
  }

  if (chartGenderRef.value && hasGenderData.value) {
    new Chart(chartGenderRef.value, {
      type: 'doughnut',
      plugins: [ChartDataLabels],
      data: {
        labels: props.performanceByGender.map(d => d.gender),
        datasets: [{
          data: props.performanceByGender.map(d => d.average_score),
          backgroundColor: ['#0284c7', '#ec4899'],
          borderWidth: 2,
          borderColor: '#0d2545',
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            labels: { color: '#f8fafc' }
          },
          datalabels: {
            formatter: (v, ctx) => {
              const label = ctx.chart.data.labels[ctx.dataIndex];
              const score = v !== null && v !== undefined ? Number(v).toFixed(1) + '%' : '';
              return `${label}\n${score}`;
            },
            textAlign: 'center',
            font: { weight: 'bold', size: 11 },
            color: '#ffffff'
          }
        }
      }
    });
  }

  if (chartCountRef.value && hasSportCountData.value) {
    new Chart(chartCountRef.value, {
      type: 'line',
      plugins: [ChartDataLabels],
      data: {
        labels: props.athletesBySport.map(d => wrapLabel(d.name)),
        datasets: [{
          label: 'Athlete Count',
          data: props.athletesBySport.map(d => d.athletes_count),
          borderColor: '#10b981',
          backgroundColor: 'rgba(16,185,129,0.1)',
          pointBackgroundColor: '#10b981',
          pointRadius: 4,
          pointHoverRadius: 6,
          tension: 0,
          fill: true,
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
              maxRotation: 45,
              minRotation: 0,
              maxTicksLimit: 10
            }
          }
        }
      }
    });
  }

  if (chartAgeRef.value && hasAgeGroupData.value) {
    new Chart(chartAgeRef.value, {
      type: 'bar',
      plugins: [ChartDataLabels],
      data: {
        labels: props.performanceByAgeGroup.map(d => wrapLabel(d.age_group)),
        datasets: [{
          label: 'Average Score (%)',
          data: props.performanceByAgeGroup.map(d => d.average_score),
          backgroundColor: '#8b5cf6',
          borderRadius: 6,
          maxBarThickness: 45,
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
            formatter: (v) => v !== null && v !== undefined ? Number(v).toFixed(1) + '%' : '',
            font: { weight: 'bold', size: 10 },
            color: '#ffffff'
          }
        },
        scales: {
          y: { 
            min: 0, 
            max: 100,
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
              minRotation: 0
            }
          }
        }
      }
    });
  }

  // Initialise charts for the first folder (expanded by default)
  if (props.folderStats.length > 0) {
    await nextTick();
    initChartsForIndex(0);
  }

  // Start banner slider
  startSlider();
});

onUnmounted(() => {
  stopSlider();
});
</script>
