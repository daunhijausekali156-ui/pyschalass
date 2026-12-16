<template>
  <AppLayout>
    <div class="w-full space-y-6">
      <!-- Header Banner -->
      <div class="card bg-base-100 border border-base-200 text-base-content shadow-xs">
        <div class="card-body p-6 flex-row items-center justify-between flex-wrap gap-4">
          <div class="space-y-1">
            <div class="badge badge-primary badge-outline text-xs">
              <span class="uppercase tracking-widest font-black">Folder Management</span>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight">Data Folders</h1>
            <p class="text-xs opacity-75">Group athlete physical test batches into data folders</p>
          </div>
          <button v-if="can('manage', 'all')" @click="showModal = true" class="btn btn-primary btn-sm gap-2 cursor-pointer shadow-xs">
            <v-icon name="bi-folder-plus" class="size-[1.2em]" />
            <span>Create Data Folder</span>
          </button>
        </div>
      </div>

      <!-- Search & Filters -->
      <div class="card bg-base-100 border border-base-200 shadow-xs">
        <div class="card-body p-4 flex-row items-center justify-between gap-4 flex-wrap">
          <div class="relative w-full sm:w-80">
            <input
              type="text"
              v-model="searchQuery"
              @input="onSearchInput"
              placeholder="Search folder name..."
              class="input input-bordered input-sm w-full pl-8"
            />
            <v-icon name="co-magnifying-glass" class="w-4 h-4 text-base-content/50 absolute left-2.5 top-2.5" />
          </div>
          <div class="text-xs text-base-content/70 font-semibold">
            Total Folders: <span class="font-bold text-base-content">{{ folders.total || folders.data?.length || 0 }}</span>
          </div>
        </div>
      </div>

      <!-- Folders Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        <div v-for="folder in folders.data" :key="folder.id" class="card bg-base-100 border border-base-200 shadow-xs hover:shadow-lg hover:border-primary/60 transition-all">
          <div class="card-body p-5 space-y-4">
            <div class="flex items-start justify-between gap-3">
              <Link :href="'/folders/' + folder.id" class="flex items-center gap-3 group/link min-w-0">
                <div class="w-10 h-10 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0 group-hover/link:scale-105 transition-transform">
                  <v-icon name="hi-folder" class="w-6 h-6" />
                </div>
                <div class="min-w-0">
                  <h3 class="font-extrabold text-base-content leading-snug truncate group-hover/link:text-primary transition-colors tracking-tight">{{ folder.name }}</h3>
                  <p class="text-[11px] text-base-content/60 font-medium">Created: {{ formatDate(folder.created_at) }}</p>
                </div>
              </Link>
              <div v-if="can('manage', 'all')" class="flex items-center gap-1 shrink-0">
                <button @click.prevent="openEditModal(folder)" class="btn btn-outline btn-warning btn-square btn-xs">
                  <v-icon name="hi-pencil" class="size-[1.2em]" />
                </button>
                <button @click.prevent="deleteFolder(folder)" class="btn btn-outline btn-error btn-square btn-xs">
                  <v-icon name="hi-trash" class="size-[1.2em]" />
                </button>
              </div>
            </div>

            <div class="pt-2 border-t border-base-200 flex flex-col gap-1.5 text-xs w-full">
              <div class="flex items-center justify-between gap-2">
                <span class="text-base-content/70 font-semibold">
                  <span class="font-bold text-base-content">{{ folder.athletes_count || 0 }}</span>
                  <span> / </span>
                  <span class="font-bold" :class="folder.max_athletes ? 'text-warning' : 'text-success'">
                    {{ folder.max_athletes || 'Unlimited' }}
                  </span>
                  <span class="ml-1">Athletes</span>
                </span>
                <span v-if="!folder.max_athletes" class="badge badge-success badge-sm gap-1 font-bold">
                  <span class="text-[0.85em]">∞</span>
                  Unlimited
                </span>
                <span v-else class="badge badge-sm font-bold"
                  :class="{
                    'badge-error': (folder.athletes_count / folder.max_athletes) >= 0.9,
                    'badge-warning': (folder.athletes_count / folder.max_athletes) >= 0.6 && (folder.athletes_count / folder.max_athletes) < 0.9,
                    'badge-info': (folder.athletes_count / folder.max_athletes) < 0.6
                  }">
                  Limited
                </span>
              </div>
              <div v-if="folder.max_athletes" class="w-full bg-base-200 rounded-full h-1.5 overflow-hidden">
                <div class="h-1.5 rounded-full transition-all duration-500"
                  :class="{
                    'bg-error': (folder.athletes_count / folder.max_athletes) >= 0.9,
                    'bg-warning': (folder.athletes_count / folder.max_athletes) >= 0.6 && (folder.athletes_count / folder.max_athletes) < 0.9,
                    'bg-info': (folder.athletes_count / folder.max_athletes) < 0.6
                  }"
                  :style="{ width: Math.min((folder.athletes_count / folder.max_athletes) * 100, 100) + '%' }">
                </div>
              </div>

              <div class="flex items-center gap-1.5 flex-wrap">
                <Link :href="'/folders/' + folder.id" class="btn btn-primary btn-outline btn-xs gap-1 hover:-translate-y-0.5 transition-transform">
                  <v-icon name="hi-chart-pie" class="size-[1.2em]" />
                  <span>Dashboard</span>
                </Link>
                <button type="button" @click="openPdfModal(folder)" class="btn btn-success btn-outline btn-xs gap-1 cursor-pointer hover:-translate-y-0.5 transition-transform">
                  <v-icon name="hi-document-text" class="size-[1.2em]" />
                  <span>PDF</span>
                </button>
                <Link :href="'/athletes?folder_id=' + folder.id" class="btn btn-outline btn-xs gap-1 hover:-translate-y-0.5 transition-transform">
                  <v-icon name="hi-users" class="size-[1.2em]" />
                  <span>Athletes</span>
                </Link>
                <button
                  v-if="can('manage', 'all')"
                  type="button"
                  @click="duplicateFolder(folder)"
                  class="btn btn-info btn-outline btn-xs gap-1 cursor-pointer hover:-translate-y-0.5 transition-transform"
                >
                  <v-icon name="bi-files" class="size-[1.2em]" />
                  <span>Duplicate</span>
                </button>
                <button
                  v-if="can('manage', 'all')"
                  type="button"
                  @click="openAssignModal(folder)"
                  class="btn btn-warning btn-outline btn-xs gap-1 cursor-pointer hover:-translate-y-0.5 transition-transform"
                >
                  <v-icon name="bi-person-plus" class="size-[1.2em]" />
                  <span>Assign</span>
                </button>
              </div>
            </div>
          </div>
        </div>

        <div v-if="!folders.data || folders.data.length === 0" class="col-span-full card bg-base-100 border border-base-200 p-12 text-center text-base-content/50 font-medium">
          No data folders found matching search query.
        </div>
      </div>

      <!-- Pagination -->
      <Pagination :links="folders.links" :meta="folders" class="rounded-box border border-base-200" />

      <!-- Create Folder Modal -->
      <dialog :class="['modal', { 'modal-open': showModal }]">
        <div class="modal-box max-w-xs space-y-4">
          <div class="flex items-center justify-between pb-2 border-b border-base-200">
            <h3 class="font-extrabold text-base">Create Data Folder</h3>
            <button type="button" @click="showModal = false" class="btn btn-outline btn-square btn-xs">
              <v-icon name="hi-x" class="size-[1.2em]" />
            </button>
          </div>

          <form @submit.prevent="saveFolder" class="space-y-4">
            <div v-if="Object.keys(folderForm.errors).length > 0" class="alert alert-error text-xs p-3">
              <div class="flex flex-col gap-1">
                <div v-for="(err, field) in folderForm.errors" :key="field" class="flex items-center gap-2">
                  <v-icon name="hi-exclamation-circle" class="w-4 h-4 shrink-0" />
                  <span>{{ err }}</span>
                </div>
              </div>
            </div>
            <div class="form-control">
              <label class="label text-xs font-bold p-0 mb-1">Folder Name <span class="text-error">*</span></label>
              <input type="text" v-model="folderForm.name" required placeholder="e.g.: Phase I Physical Test 2026" class="input input-bordered input-sm w-full">
            </div>
            <div class="form-control">
              <label class="label text-xs font-bold p-0 mb-1">Max Athletes <span class="text-base-content/40 font-normal">(optional, leave empty for unlimited)</span></label>
              <input type="number" v-model="folderForm.max_athletes" min="1" placeholder="e.g. 100" class="input input-bordered input-sm w-full">
            </div>

            <div class="modal-action">
              <button type="button" @click="showModal = false" class="btn btn-outline btn-xs">Cancel</button>
              <button type="submit" :disabled="folderForm.processing" class="btn btn-primary btn-xs">
                Save Folder
              </button>
            </div>
          </form>
        </div>
        <form method="dialog" class="modal-backdrop" @click="showModal = false">
          <button>close</button>
        </form>
      </dialog>

      <!-- Edit Folder Modal -->
      <dialog :class="['modal', { 'modal-open': showEditModal }]">
        <div class="modal-box max-w-xs space-y-4">
          <div class="flex items-center justify-between pb-2 border-b border-base-200">
            <h3 class="font-extrabold text-base">Rename Folder</h3>
            <button type="button" @click="showEditModal = false" class="btn btn-outline btn-square btn-xs">
              <v-icon name="hi-x" class="size-[1.2em]" />
            </button>
          </div>
          <form @submit.prevent="saveEdit" class="space-y-4">
            <div v-if="Object.keys(editForm.errors).length > 0" class="alert alert-error text-xs p-3">
              <div class="flex flex-col gap-1">
                <div v-for="(err, field) in editForm.errors" :key="field" class="flex items-center gap-2">
                  <v-icon name="hi-exclamation-circle" class="w-4 h-4 shrink-0" />
                  <span>{{ err }}</span>
                </div>
              </div>
            </div>
            <div class="form-control">
              <label class="label text-xs font-bold p-0 mb-1">Folder Name <span class="text-error">*</span></label>
              <input type="text" v-model="editForm.name" required placeholder="Folder name..." class="input input-bordered input-sm w-full">
            </div>
            <div class="form-control">
              <label class="label text-xs font-bold p-0 mb-1">Max Athletes <span class="text-base-content/40 font-normal">(optional, leave empty for unlimited)</span></label>
              <input type="number" v-model="editForm.max_athletes" min="1" placeholder="e.g. 100" class="input input-bordered input-sm w-full">
            </div>
            <div class="modal-action">
              <button type="button" @click="showEditModal = false" class="btn btn-outline btn-xs">Cancel</button>
              <button type="submit" :disabled="editForm.processing" class="btn btn-warning btn-xs">
                Save Changes
              </button>
            </div>
          </form>
        </div>
        <form method="dialog" class="modal-backdrop" @click="showEditModal = false">
          <button>close</button>
        </form>
      </dialog>

      <!-- Export PDF Selection Modal -->
      <dialog :class="['modal', { 'modal-open': showPdfModal }]">
        <div class="modal-box max-w-sm space-y-4 !overflow-visible">
          <div class="flex items-center justify-between pb-2 border-b border-base-200">
            <h3 class="font-extrabold text-base">Export Folder PDF Report</h3>
            <button type="button" @click="showPdfModal = false" class="btn btn-outline btn-square btn-xs">
              <v-icon name="hi-x" class="size-[1.2em]" />
            </button>
          </div>

          <div v-if="selectedFolderForPdf" class="space-y-3">
            <div class="flex items-center gap-3 p-3 bg-base-200 rounded-lg">
              <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
                <v-icon name="hi-folder" class="w-6 h-6" />
              </div>
              <div class="min-w-0">
                <p class="font-bold text-sm truncate">{{ selectedFolderForPdf.name }}</p>
                <p class="text-xs text-base-content/60">{{ selectedFolderForPdf.athletes_count || 0 }} Athletes</p>
              </div>
            </div>

            <div class="form-control">
              <label class="label text-xs font-bold p-0 mb-1">Select Institution / Letterhead <span class="text-error">*</span></label>
              <Select
                v-model="selectedInstitutionId"
                :options="institutionOptions"
                :filter-by="() => true"
                @search="fetchInstitutionOptions"
                placeholder="Search or Select Institution..."
                class="w-full text-xs"
                :teleport="true"
              />
            </div>
          </div>

          <div class="modal-action">
            <button type="button" @click="showPdfModal = false" class="btn btn-outline btn-xs">Cancel</button>
            <button
              type="button"
              @click="generateFolderPdf"
              :disabled="!selectedFolderForPdf || !selectedInstitutionId"
              class="btn btn-success btn-xs gap-1"
            >
              <v-icon name="hi-document-text" class="size-[1.2em]" />
              <span>Generate PDF</span>
            </button>
          </div>
        </div>
        <form method="dialog" class="modal-backdrop" @click="showPdfModal = false">
          <button>close</button>
        </form>
      </dialog>

      <!-- Assign Users Modal -->
      <dialog :class="['modal', { 'modal-open': showAssignModal }]">
        <div class="modal-box max-w-md space-y-4">
          <!-- Header -->
          <div class="flex items-center justify-between pb-3 border-b border-base-200">
            <div class="flex items-center gap-2">
              <div class="w-8 h-8 rounded-lg bg-warning/10 text-warning flex items-center justify-center">
                <v-icon name="bi-person-plus" class="w-4 h-4" />
              </div>
              <h3 class="font-extrabold text-base">Assign Officers to Folder</h3>
            </div>
            <button type="button" @click="showAssignModal = false" class="btn btn-ghost btn-square btn-xs">
              <v-icon name="hi-x" class="size-[1.2em]" />
            </button>
          </div>

          <!-- Folder info -->
          <div v-if="selectedFolder" class="flex items-center gap-3 p-3 rounded-xl bg-base-200/60 border border-base-200">
            <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
              <v-icon name="hi-folder" class="w-5 h-5" />
            </div>
            <div class="min-w-0 flex-1">
              <p class="font-bold text-sm truncate">{{ selectedFolder.name }}</p>
              <p class="text-[11px] text-base-content/50 font-medium">{{ selectedFolder.athletes_count || 0 }} Athletes · Created {{ formatDate(selectedFolder.created_at) }}</p>
            </div>
          </div>

          <!-- Officer list -->
          <div class="space-y-2">
            <div class="flex items-center justify-between">
              <label class="text-xs font-bold text-base-content">Officers</label>
              <span class="text-[11px] text-base-content/40 font-medium">{{ assignForm.user_ids.length }} selected</span>
            </div>

            <div v-if="users.length === 0" class="flex flex-col items-center justify-center gap-2 py-8 border border-dashed border-base-200 rounded-xl bg-base-200/20">
              <v-icon name="hi-users" class="w-8 h-8 text-base-content/20" />
              <p class="text-xs text-base-content/40 font-medium">No officer accounts in Account Management</p>
            </div>

            <template v-else>
              <!-- Search box -->
              <div class="relative">
                <input
                  type="text"
                  v-model="officerSearch"
                  placeholder="Search officer name or username..."
                  class="input input-bordered input-sm w-full pl-8 text-xs"
                />
                <v-icon name="co-magnifying-glass" class="w-3.5 h-3.5 text-base-content/40 absolute left-2.5 top-2.5" />
                <button v-if="officerSearch" type="button" @click="officerSearch = ''" class="absolute right-2.5 top-2 text-base-content/40 hover:text-base-content">
                  <v-icon name="hi-x" class="w-3.5 h-3.5" />
                </button>
              </div>

              <!-- No search result -->
              <div v-if="filteredOfficers.length === 0" class="text-center py-4 text-xs text-base-content/40 italic border border-dashed border-base-200 rounded-xl">
                No officer matches "{{ officerSearch }}"
              </div>

              <!-- List -->
              <div v-else class="space-y-1 max-h-52 overflow-y-auto rounded-xl border border-base-200 p-1.5">
                <label
                  v-for="u in filteredOfficers"
                  :key="u.id"
                  class="flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer transition-all"
                  :class="assignForm.user_ids.includes(Number(u.id))
                    ? 'bg-primary/10 border border-primary/25 shadow-xs'
                    : 'hover:bg-base-200 border border-transparent'"
                >
                  <input
                    type="checkbox"
                    class="checkbox checkbox-primary checkbox-sm shrink-0"
                    :value="Number(u.id)"
                    v-model="assignForm.user_ids"
                  />
                  <div class="w-8 h-8 rounded-full bg-base-300 flex items-center justify-center shrink-0 text-xs font-bold text-base-content/60">
                    {{ u.name.charAt(0).toUpperCase() }}
                  </div>
                  <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold truncate leading-tight">{{ u.name }}</p>
                    <p class="text-[11px] text-base-content/50 truncate">
                      @{{ u.username }}<span v-if="u.instansi"> · {{ u.instansi }}</span>
                    </p>
                  </div>
                  <v-icon v-if="assignForm.user_ids.includes(Number(u.id))" name="hi-check-circle" class="w-4 h-4 text-primary shrink-0" />
                </label>
              </div>

              <!-- Summary: total visible vs total -->
              <p class="text-[11px] text-base-content/35 px-1">
                Showing {{ filteredOfficers.length }} of {{ users.length }} officer{{ users.length !== 1 ? 's' : '' }}
              </p>
            </template>

            <p v-if="assignForm.user_ids.length === 0" class="text-[11px] text-base-content/35 italic px-1">
              No officers selected — saving will clear all existing assignments for this folder.
            </p>
          </div>

          <!-- Actions -->
          <div class="flex items-center justify-between pt-1 border-t border-base-200">
            <button
              v-if="assignForm.user_ids.length > 0"
              type="button"
              @click="assignForm.user_ids = []"
              class="btn btn-ghost btn-xs text-base-content/50 gap-1"
            >
              <v-icon name="hi-x" class="size-[1em]" />
              Clear all
            </button>
            <span v-else></span>
            <div class="flex gap-2">
              <button type="button" @click="showAssignModal = false" class="btn btn-outline btn-sm">Cancel</button>
              <button
                type="button"
                @click="saveAssign"
                :disabled="assignForm.processing"
                class="btn btn-primary btn-sm gap-1.5"
              >
                <v-icon name="hi-check" class="size-[1.1em]" />
                Save Assignment
              </button>
            </div>
          </div>
        </div>
        <form method="dialog" class="modal-backdrop" @click="showAssignModal = false">
          <button>close</button>
        </form>
      </dialog>
    </div>

    <!-- Deleted folder toast (informational, no undo since folders don't soft-delete) -->
    <Transition name="toast">
      <div v-if="undoVisible" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 w-full max-w-sm px-4">
        <div class="bg-base-100 border border-base-300 shadow-xl rounded-xl overflow-hidden">
          <div class="flex items-center gap-3 px-4 py-3">
            <div class="w-8 h-8 rounded-full bg-error/10 text-error flex items-center justify-center shrink-0">
              <v-icon name="hi-trash" class="w-4 h-4" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-semibold text-base-content truncate">Folder deleted</p>
              <p class="text-xs text-base-content/50 truncate">{{ undoFolderName }}</p>
            </div>
            <button @click="dismissUndo" class="btn btn-ghost btn-xs text-base-content/40">
              <v-icon name="hi-x" class="w-3.5 h-3.5" />
            </button>
          </div>
          <div class="h-1 bg-base-200">
            <div class="h-1 bg-error transition-none" :style="{ width: undoProgress + '%' }"></div>
          </div>
        </div>
      </div>
    </Transition>
  </AppLayout>
</template>

<script setup>
import { ref, inject, onMounted, computed } from 'vue';
import { useForm, Link, router } from '@inertiajs/vue3';
import { Select } from 'vue3-select-component';
import 'vue3-select-component/styles';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { useAbility } from '@/Composables/useAbility';
import { useSelect2Options } from '@/Composables/useSelect2Options';

const { can } = useAbility();

const swal = inject('$swal');

const props = defineProps({
  folders:      { type: Object, required: true },
  filters:      { type: Object, default: () => ({}) },
  institutions: { type: Array,  default: () => [] },
  users:        { type: Array,  default: () => [] },
});

const searchQuery = ref(props.filters.search || '');
const showModal = ref(false);
const showPdfModal = ref(false);
const selectedFolderForPdf = ref(null);
const selectedInstitutionId = ref(props.institutions?.[0]?.id || '');

// Assign users modal state
const showAssignModal = ref(false);
const selectedFolder = ref(null);
const assignForm = useForm({ user_ids: [] });

// Edit folder modal state
const showEditModal = ref(false);
const editingFolder = ref(null);
const editForm = useForm({ name: '', max_athletes: '' });

// Officer search dalam assign modal
const officerSearch = ref('');
const filteredOfficers = computed(() => {
  if (!officerSearch.value) return props.users;
  const q = officerSearch.value.toLowerCase();
  return props.users.filter(u =>
    u.name.toLowerCase().includes(q) ||
    u.username.toLowerCase().includes(q) ||
    (u.instansi && u.instansi.toLowerCase().includes(q))
  );
});

function openEditModal(folder) {
  editingFolder.value = folder;
  editForm.name = folder.name;
  editForm.max_athletes = folder.max_athletes || '';
  showEditModal.value = true;
}

function saveEdit() {
  editForm.put(`/folders/${editingFolder.value.id}`, {
    onSuccess: () => {
      showEditModal.value = false;
      editForm.reset();
    },
  });
}

// Convert users prop to select options format
const officerOptions = computed(() =>
  props.users.map(u => ({
    label: u.instansi ? `${u.name} (@${u.username}) · ${u.instansi}` : `${u.name} (@${u.username})`,
    value: Number(u.id),
  }))
);

const { options: institutionOptions, fetchOptions: fetchInstitutionOptions } = useSelect2Options('institutions');

onMounted(() => {
  if (props.institutions && props.institutions.length > 0) {
    institutionOptions.value = props.institutions.map(inst => ({
      label: inst.name,
      value: Number(inst.id),
    }));
  } else {
    fetchInstitutionOptions();
  }
});

function openPdfModal(folder) {
  selectedFolderForPdf.value = folder;
  if (!selectedInstitutionId.value && props.institutions?.[0]?.id) {
    selectedInstitutionId.value = props.institutions[0].id;
  }
  showPdfModal.value = true;
}

function generateFolderPdf() {
  if (!selectedFolderForPdf.value || !selectedInstitutionId.value) return;
  const url = `/folders/${selectedFolderForPdf.value.id}/export-pdf?institution_id=${selectedInstitutionId.value}`;
  window.open(url, '_blank');
  showPdfModal.value = false;
}

function openAssignModal(folder) {
  selectedFolder.value = folder;
  assignForm.user_ids = (folder.assigned_users || []).map(u => Number(u.id));
  officerSearch.value = '';
  showAssignModal.value = true;
}

function saveAssign() {
  assignForm.post(`/folders/${selectedFolder.value.id}/assign-users`, {
    onSuccess: () => {
      showAssignModal.value = false;
      assignForm.reset();
    },
  });
}

async function duplicateFolder(folder) {
  const result = await swal.fire({
    icon: 'question',
    title: 'Duplicate Folder',
    text: `Duplicate folder "${folder.name}"?`,
    showCancelButton: true,
    confirmButtonColor: '#3b82f6',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, duplicate',
    cancelButtonText: 'Cancel',
  });
  if (result.isConfirmed) {
    router.post(`/folders/${folder.id}/duplicate`);
  }
}

const folderForm = useForm({
  name: '',
  max_athletes: '',
});

let searchTimeout = null;
function onSearchInput() {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    router.get('/folders', { search: searchQuery.value }, { preserveState: true, replace: true });
  }, 300);
}

function formatDate(dStr) {
  if (!dStr) return '-';
  const d = new Date(dStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function saveFolder() {
  folderForm.post('/folders', {
    onSuccess: () => {
      showModal.value = false;
      folderForm.reset();
    },
  });
}

async function deleteFolder(folder) {
  const result = await swal.fire({
    icon: 'warning',
    title: 'Delete Data Folder',
    text: `Are you sure you want to delete data folder "${folder.name}"?`,
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, delete',
    cancelButtonText: 'Cancel',
  });
  if (result.isConfirmed) {
    router.delete('/folders/' + folder.id, {
      onSuccess: () => {
        showUndoToast(folder.id, folder.name);
      }
    });
  }
}

// Undo toast state
const undoToast = ref(null);
const undoVisible = ref(false);
const undoProgress = ref(100);
const undoFolderId = ref(null);
const undoFolderName = ref('');

function showUndoToast(folderId, folderName) {
  if (undoToast.value) {
    clearInterval(undoToast.value);
    undoToast.value = null;
  }
  undoFolderId.value = folderId;
  undoFolderName.value = folderName;
  undoProgress.value = 100;
  undoVisible.value = true;

  const duration = 5000;
  const interval = 50;
  const steps = duration / interval;
  let current = steps;

  undoToast.value = setInterval(() => {
    current--;
    undoProgress.value = (current / steps) * 100;
    if (current <= 0) {
      clearInterval(undoToast.value);
      undoToast.value = null;
      undoVisible.value = false;
    }
  }, interval);
}

// Folder undo is not possible (no soft delete on folders), 
// so we just dismiss the toast after timeout.
// This toast is informational only for folders.
function dismissUndo() {
  if (undoToast.value) {
    clearInterval(undoToast.value);
    undoToast.value = null;
  }
  undoVisible.value = false;
}
</script>

<style scoped>
.toast-enter-active, .toast-leave-active {
  transition: all 0.3s ease;
}
.toast-enter-from, .toast-leave-to {
  opacity: 0;
  transform: translate(-50%, 1rem);
}
</style>
