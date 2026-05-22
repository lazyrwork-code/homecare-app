<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import ShiftTable from '@/components/tables/basic-tables/ShiftTable.vue'

const currentPageTitle = ref('Master Data Shift')
const shifts           = ref([])
const loading          = ref(true)
const pageError        = ref('')

const showFormModal = ref(false)
const formLoading   = ref(false)
const formError     = ref('')
const successMessage = ref('')
const errors        = ref({})
const isEdit        = ref(false)
const editingId     = ref(null)

const defaultForm = () => ({
  name:      '',
  start_time:'08:00',
  end_time:  '16:00',
  color:     '#3B82F6',
  is_active: true,
})

const form = ref(defaultForm())

const isOvernightPreview = computed(() =>
  form.value.start_time &&
  form.value.end_time &&
  form.value.start_time > form.value.end_time
)

const deleteModal = ref({
  show:    false,
  shift:   null,
  loading: false,
  error:   '',
})

onMounted(async () => {
  await fetchShifts()
})

const fetchShifts = async () => {
  loading.value   = true
  pageError.value = ''
  try {
    const res    = await axios.get('/admin/shifts')
    shifts.value = res.data.data || []
  } catch (e) {
    pageError.value = e.response?.data?.message || 'Gagal memuat data shift.'
  } finally {
    loading.value = false
  }
}

const handleAdd = () => {
  isEdit.value     = false
  editingId.value  = null
  form.value       = defaultForm()
  errors.value     = {}
  formError.value  = ''
  successMessage.value = ''
  showFormModal.value = true
}

const handleEdit = (shift) => {
  isEdit.value    = true
  editingId.value = shift.id
  form.value      = {
    name:       shift.name,
    start_time: shift.start_time,
    end_time:   shift.end_time,
    color:      shift.color,
    is_active:  shift.is_active,
  }
  errors.value    = {}
  formError.value = ''
  successMessage.value = ''
  showFormModal.value = true
}

const closeFormModal = () => {
  if (formLoading.value) return
  showFormModal.value = false
}

const handleSubmit = async () => {
  errors.value    = {}
  formError.value = ''
  formLoading.value = true

  try {
    if (isEdit.value) {
      const res = await axios.put(`/admin/shifts/${editingId.value}`, form.value)
      const idx = shifts.value.findIndex((s) => s.id === editingId.value)
      if (idx !== -1) shifts.value[idx] = res.data.data
      successMessage.value = 'Shift berhasil diperbarui.'   // ← tambah ini
    } else {
      const res = await axios.post('/admin/shifts', form.value)
      shifts.value.push(res.data.data)
      successMessage.value = 'Shift berhasil ditambahkan.'  // ← tambah ini
    }
    setTimeout(() => { successMessage.value = '' }, 4000)  // ← tambah ini
    showFormModal.value = false
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else formError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    formLoading.value = false
  }
}

const handleDeleteClick = (shift) => {
  deleteModal.value = { show: true, shift, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/shifts/${deleteModal.value.shift.id}`)
    shifts.value           = shifts.value.filter((s) => s.id !== deleteModal.value.shift.id)
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus shift, coba lagi.'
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

        <div
          v-if="successMessage"
          class="flex items-center gap-3 rounded-lg bg-success-50 px-4 py-3 text-sm text-success-700 dark:bg-success-500/10 dark:text-success-400"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
          </svg>
          <span>{{ successMessage }}</span>
          <button @click="successMessage = ''" class="ml-auto text-success-500 hover:text-success-700">✕</button>
        </div>

        <ComponentCard title="Master Data Shift">
          <ShiftTable
            :items="shifts"
            @add="handleAdd"
            @edit="handleEdit"
            @delete="handleDeleteClick"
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
            {{ isEdit ? 'Edit Shift' : 'Tambah Shift' }}
          </h3>

          <form @submit.prevent="handleSubmit" class="space-y-4">

            <!-- Nama Shift -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Nama Shift <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.name"
                type="text"
                placeholder="Contoh: Shift Pagi"
                :class="errors.name
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.name" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}
              </p>
            </div>

            <!-- Jam Mulai & Selesai -->
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Jam Mulai <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.start_time"
                  type="time"
                  :class="errors.start_time
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <p v-if="errors.start_time" class="mt-1.5 text-xs text-error-500">
                  {{ Array.isArray(errors.start_time) ? errors.start_time[0] : errors.start_time }}
                </p>
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Jam Selesai <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="form.end_time"
                  type="time"
                  :class="errors.end_time
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <p v-if="errors.end_time" class="mt-1.5 text-xs text-error-500">
                  {{ Array.isArray(errors.end_time) ? errors.end_time[0] : errors.end_time }}
                </p>
              </div>
            </div>

            <!-- Overnight indicator -->
            <p v-if="isOvernightPreview" class="text-xs text-purple-600 dark:text-purple-400 font-medium">
              ⚠️ Shift ini akan melewati tengah malam (lintas hari)
            </p>

            <!-- Warna Label -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Warna Label</label>
              <div class="flex items-center gap-3">
                <input
                  v-model="form.color"
                  type="color"
                  class="w-10 h-10 rounded-lg cursor-pointer border border-gray-300 dark:border-gray-700 p-0.5"
                />
                <span class="text-sm text-gray-500 font-mono dark:text-gray-400">{{ form.color }}</span>
              </div>
              <p v-if="errors.color" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(errors.color) ? errors.color[0] : errors.color }}
              </p>
            </div>

            <!-- Status Aktif -->
            <div class="flex items-center justify-between">
              <label class="text-sm font-medium text-gray-700 dark:text-gray-400">Status Shift</label>
              <button
                type="button"
                @click="form.is_active = !form.is_active"
                :class="form.is_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200"
              >
                <span
                  :class="form.is_active ? 'translate-x-6' : 'translate-x-1'"
                  class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200"
                />
              </button>
              <span class="text-sm ml-2" :class="form.is_active ? 'text-success-600 dark:text-success-400' : 'text-gray-400'">
                {{ form.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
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
                <span v-else>{{ isEdit ? 'Simpan Perubahan' : 'Tambah Shift' }}</span>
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
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Shift</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus shift
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.shift?.name }}</span>?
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