<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import AssignShiftTable from '@/components/tables/basic-tables/AssignShiftTable.vue'

const currentPageTitle = ref('Assign Shift CS')

// ── Data ──────────────────────────────────────────────────────────────────
const userShifts      = ref([])
const shifts          = ref([])
const assignableUsers = ref([])
const loading         = ref(true)
const pageError       = ref('')

// ── Filter ────────────────────────────────────────────────────────────────
const filters = ref({
  month:    new Date().toISOString().slice(0, 7), // default bulan ini
  shift_id: '',
  status:   '',
})

// ── Form Modal ────────────────────────────────────────────────────────────
const showFormModal = ref(false)
const formLoading   = ref(false)
const formError     = ref('')
const errors        = ref({})
const isEdit        = ref(false)
const editingId     = ref(null)

const defaultForm = () => ({
  user_id:  '',
  shift_id: '',
  date:     '',
  status:   'scheduled',
  note:     '',
})

const form = ref(defaultForm())

// ── Delete Modal ──────────────────────────────────────────────────────────
const deleteModal = ref({
  show:    false,
  item:    null,
  loading: false,
  error:   '',
})

// ── Computed ──────────────────────────────────────────────────────────────
// Hanya user dengan role cs
const csUsers = computed(() =>
  assignableUsers.value.filter(u => u.role_id === 2)
)

// ── Lifecycle ─────────────────────────────────────────────────────────────
onMounted(async () => {
  await Promise.all([fetchUserShifts(), fetchShifts(), fetchAssignableUsers()])
})

// ── Fetch ─────────────────────────────────────────────────────────────────
const fetchUserShifts = async () => {
  loading.value   = true
  pageError.value = ''
  try {
    const params = buildParams()
    const res    = await axios.get('/admin/user-shifts', { params })
    userShifts.value = res.data.data || []
  } catch (e) {
    pageError.value = e.response?.data?.message || 'Gagal memuat data penugasan shift.'
  } finally {
    loading.value = false
  }
}

const fetchShifts = async () => {
  try {
    const res  = await axios.get('/admin/shifts')
    shifts.value = res.data.data || []
  } catch (_) {}
}

const fetchAssignableUsers = async () => {
  try {
    const res = await axios.get('/admin/assignable-users')
    assignableUsers.value = res.data.data || []
  } catch (_) {}
}

const buildParams = () => {
  const p = { role: 'cs' }
  if (filters.value.month) {
    const [year, month] = filters.value.month.split('-')
    p.month = month
    p.year  = year
  }
  if (filters.value.shift_id) p.shift_id = filters.value.shift_id
  if (filters.value.status)   p.status   = filters.value.status
  return p
}

// ── Handler Filter ────────────────────────────────────────────────────────
const handleFilter = async (newFilters) => {
  filters.value = { ...filters.value, ...newFilters }
  await fetchUserShifts()
}

// ── Handler Add / Edit ────────────────────────────────────────────────────
const handleAdd = () => {
  isEdit.value        = false
  editingId.value     = null
  form.value          = defaultForm()
  errors.value        = {}
  formError.value     = ''
  showFormModal.value = true
}

const handleEdit = (item) => {
  isEdit.value    = true
  editingId.value = item.id
  form.value = {
    user_id:  item.user?.id  || '',
    shift_id: item.shift?.id || '',
    date:     item.date      || '',
    status:   item.status    || 'scheduled',
    note:     item.note      || '',
  }
  errors.value        = {}
  formError.value     = ''
  showFormModal.value = true
}

const closeFormModal = () => {
  if (formLoading.value) return
  showFormModal.value = false
}

const handleSubmit = async () => {
  errors.value      = {}
  formError.value   = ''
  formLoading.value = true
  try {
    if (isEdit.value) {
      const res = await axios.put(`/admin/user-shifts/${editingId.value}`, form.value)
      const idx = userShifts.value.findIndex(s => s.id === editingId.value)
      if (idx !== -1) userShifts.value[idx] = res.data.data
    } else {
      const res = await axios.post('/admin/user-shifts', form.value)
      userShifts.value.push(res.data.data)
    }
    showFormModal.value = false
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else formError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    formLoading.value = false
  }
}

// ── Handler Delete ────────────────────────────────────────────────────────
const handleDeleteClick = (item) => {
  deleteModal.value = { show: true, item, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/user-shifts/${deleteModal.value.item.id}`)
    userShifts.value       = userShifts.value.filter(s => s.id !== deleteModal.value.item.id)
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus data, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="loading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error -->
      <div v-else-if="pageError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ pageError }}
      </div>

      <!-- Table -->
      <template v-else>
        <ComponentCard title="Assign Shift CS">
          <AssignShiftTable
            :items="userShifts"
            :shifts="shifts"
            :filters="filters"
            @add="handleAdd"
            @edit="handleEdit"
            @delete="handleDeleteClick"
            @filter="handleFilter"
          />
        </ComponentCard>
      </template>

    </div>

    <!-- ── Modal Tambah / Edit ── -->
    <Teleport to="body">
      <div v-if="showFormModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeFormModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-5">
            {{ isEdit ? 'Edit Penugasan Shift' : 'Assign Shift ke CS' }}
          </h3>

          <form @submit.prevent="handleSubmit" class="space-y-4">

            <!-- Pilih CS -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Customer Service <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.user_id"
                :class="errors.user_id
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih CS...</option>
                <option v-for="u in csUsers" :key="u.id" :value="u.id">{{ u.name }}</option>
              </select>
              <p v-if="errors.user_id" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(errors.user_id) ? errors.user_id[0] : errors.user_id }}
              </p>
            </div>

            <!-- Pilih Shift -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Shift <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.shift_id"
                :class="errors.shift_id
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih shift...</option>
                <option v-for="s in shifts" :key="s.id" :value="s.id">
                  {{ s.name }} ({{ s.start_time }} – {{ s.end_time }})
                </option>
              </select>
              <p v-if="errors.shift_id" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(errors.shift_id) ? errors.shift_id[0] : errors.shift_id }}
              </p>
            </div>

            <!-- Tanggal -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tanggal <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.date"
                type="date"
                :class="errors.date
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="errors.date" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(errors.date) ? errors.date[0] : errors.date }}
              </p>
            </div>

            <!-- Status -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status</label>
              <select
                v-model="form.status"
                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="scheduled">Dijadwalkan</option>
                <option value="active">Sedang Berjalan</option>
                <option value="completed">Selesai</option>
                <option value="absent">Tidak Hadir</option>
              </select>
            </div>

            <!-- Catatan -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Catatan</label>
              <textarea
                v-model="form.note"
                rows="3"
                placeholder="Catatan tambahan (opsional)"
                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.note" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(errors.note) ? errors.note[0] : errors.note }}
              </p>
            </div>

            <!-- Error Umum -->
            <div v-if="formError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ formError }}
            </div>

            <!-- Tombol -->
            <div class="flex justify-end gap-3 pt-2">
              <button
                type="button"
                @click="closeFormModal"
                :disabled="formLoading"
                class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="formLoading"
                class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                <span v-if="formLoading" class="flex items-center gap-2">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  Menyimpan...
                </span>
                <span v-else>{{ isEdit ? 'Simpan Perubahan' : 'Assign Shift' }}</span>
              </button>
            </div>

          </form>
        </div>
      </div>
    </Teleport>

    <!-- ── Modal Hapus ── -->
    <Teleport to="body">
      <div v-if="deleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>

          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Penugasan</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus penugasan shift
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.item?.user?.name }}</span>
              pada tanggal
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.item?.date }}</span>?
              <br />Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>

          <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteModal.error }}
          </div>

          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="closeDeleteModal"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmDelete"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>