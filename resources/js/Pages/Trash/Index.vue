<template>
  <AppLayout>
    <div class="w-full space-y-6">
      <!-- Header -->
      <div class="card bg-base-100 border border-base-200 shadow-xs">
        <div class="card-body p-6 flex-row items-center justify-between flex-wrap gap-4">
          <div class="space-y-1">
            <div class="badge badge-error badge-outline text-xs">Trash</div>
            <h1 class="text-2xl font-extrabold tracking-tight">Athlete Trash</h1>
            <p class="text-xs opacity-75">Deleted athletes are kept here for 7 days before being permanently removed.</p>
          </div>
          <div class="flex items-center gap-2 flex-wrap">
            <button
              v-if="athletes.length > 0"
              @click="confirmRestoreAll"
              class="btn btn-success btn-outline btn-sm gap-2 cursor-pointer"
            >
              <v-icon name="hi-arrow-uturn-left" class="size-[1.2em]" />
              Restore All
            </button>
            <button
              v-if="athletes.length > 0"
              @click="confirmEmptyTrash"
              class="btn btn-error btn-sm gap-2 cursor-pointer"
            >
              <v-icon name="hi-trash" class="size-[1.2em]" />
              Empty Trash
            </button>
          </div>
        </div>
      </div>

      <!-- Stats bar -->
      <div v-if="athletes.length > 0" class="flex items-center gap-3 text-sm text-base-content/60 px-1">
        <v-icon name="hi-trash" class="w-4 h-4" />
        <span><span class="font-bold text-base-content">{{ athletes.length }}</span> athlete{{ athletes.length !== 1 ? 's' : '' }} in trash</span>
        <span class="text-base-content/30">·</span>
        <span>Auto-deleted after 7 days</span>
      </div>

      <!-- Empty state -->
      <div v-if="athletes.length === 0" class="card bg-base-100 border border-base-200 shadow-xs">
        <div class="card-body items-center justify-center py-20 gap-4">
          <div class="w-16 h-16 rounded-2xl bg-base-200 flex items-center justify-center">
            <v-icon name="hi-trash" class="w-8 h-8 text-base-content/20" />
          </div>
          <div class="text-center space-y-1">
            <p class="font-bold text-base-content/60">Trash is empty</p>
            <p class="text-xs text-base-content/40">Deleted athletes will appear here</p>
          </div>
        </div>
      </div>

      <!-- Athlete list -->
      <div v-else class="card bg-base-100 border border-base-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="table table-sm w-full">
            <thead>
              <tr class="bg-base-200 text-xs text-base-content/60 uppercase tracking-wider">
                <th class="font-bold py-3">Athlete</th>
                <th class="font-bold py-3">Sport Branch</th>
                <th class="font-bold py-3">Gender</th>
                <th class="font-bold py-3">Deleted</th>
                <th class="font-bold py-3">Expires</th>
                <th class="font-bold py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="athlete in athletes"
                :key="athlete.id"
                class="border-b border-base-200 hover:bg-base-50 transition-colors"
              >
                <!-- Athlete name + photo -->
                <td class="py-3">
                  <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl overflow-hidden shrink-0 bg-base-200 flex items-center justify-center">
                      <img
                        v-if="athlete.photo_path"
                        :src="'/storage/' + athlete.photo_path"
                        class="w-full h-full object-cover opacity-50"
                        alt=""
                      />
                      <v-icon v-else name="hi-user" class="w-5 h-5 text-base-content/20" />
                    </div>
                    <div>
                      <p class="font-bold text-sm text-base-content/70">{{ athlete.name }}</p>
                    </div>
                  </div>
                </td>
                <td class="py-3 text-xs text-base-content/60">{{ athlete.sport_branch || '—' }}</td>
                <td class="py-3 text-xs text-base-content/60 capitalize">{{ athlete.gender || '—' }}</td>
                <td class="py-3 text-xs text-base-content/60">{{ formatDate(athlete.deleted_at) }}</td>

                <!-- Expires column with urgency badge -->
                <td class="py-3">
                  <span class="badge badge-sm font-semibold"
                    :class="{
                      'badge-error':   athlete.days_left <= 1,
                      'badge-warning': athlete.days_left <= 3 && athlete.days_left > 1,
                      'badge-ghost':   athlete.days_left > 3,
                    }"
                  >
                    {{ athlete.days_left === 0 ? 'Today' : athlete.days_left + 'd left' }}
                  </span>
                </td>

                <!-- Actions -->
                <td class="py-3">
                  <div class="flex items-center gap-1.5 justify-end">
                    <button
                      @click="restoreAthlete(athlete)"
                      class="btn btn-success btn-outline btn-xs gap-1 cursor-pointer"
                      title="Restore"
                    >
                      <v-icon name="hi-arrow-uturn-left" class="size-[1em]" />
                      Restore
                    </button>
                    <button
                      @click="permanentDelete(athlete)"
                      class="btn btn-error btn-outline btn-xs gap-1 cursor-pointer"
                      title="Delete Permanently"
                    >
                      <v-icon name="hi-trash" class="size-[1em]" />
                      Delete
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup>
import { inject } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const swal = inject('$swal');

const props = defineProps({
  athletes: { type: Array, default: () => [] },
});

function formatDate(dateStr) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleDateString('id-ID', {
    day: '2-digit', month: 'short', year: 'numeric',
  });
}

async function restoreAthlete(athlete) {
  router.post(`/trash/${athlete.id}/restore`);
}

async function confirmRestoreAll() {
  const result = await swal.fire({
    icon: 'question',
    title: 'Restore All?',
    text: `Restore all ${props.athletes.length} athletes from trash?`,
    showCancelButton: true,
    confirmButtonColor: '#22c55e',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, restore all',
    cancelButtonText: 'Cancel',
  });
  if (result.isConfirmed) {
    router.post('/trash/restore-all');
  }
}

async function permanentDelete(athlete) {
  const result = await swal.fire({
    icon: 'warning',
    title: 'Delete Permanently?',
    text: `"${athlete.name}" will be deleted forever. This cannot be undone.`,
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, delete forever',
    cancelButtonText: 'Cancel',
  });
  if (result.isConfirmed) {
    router.delete(`/trash/${athlete.id}`);
  }
}

async function confirmEmptyTrash() {
  const result = await swal.fire({
    icon: 'warning',
    title: 'Empty Trash?',
    text: `All ${props.athletes.length} athletes will be permanently deleted. This cannot be undone.`,
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, empty trash',
    cancelButtonText: 'Cancel',
  });
  if (result.isConfirmed) {
    router.delete('/trash');
  }
}
</script>
