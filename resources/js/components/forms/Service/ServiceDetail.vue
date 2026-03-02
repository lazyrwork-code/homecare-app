<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">

      <!-- Info Layanan -->
      <ComponentCard title="Detail Layanan">
        <div v-if="loading" class="py-10 text-center text-sm text-gray-400">Memuat data...</div>
        <div v-else class="space-y-5">

          <!-- Foto -->
          <div class="flex items-start gap-5">
            <div
              class="w-32 h-32 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-gray-100 dark:bg-gray-800 flex items-center justify-center flex-shrink-0 cursor-zoom-in"
              @click="showZoom = true"
            >
              <img
                v-if="service.photo"
                :src="`/storage/${service.photo}`"
                :alt="service.name"
                class="w-full h-full object-cover"
              />
              <svg v-else class="h-8 w-8 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
            </div>

            <!-- Info -->
            <div class="flex-1 space-y-3">
              <div>
                <p class="text-xs text-gray-400 mb-0.5">Nama Layanan</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ service.name }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-400 mb-0.5">Deskripsi</p>
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ service.description || '-' }}</p>
              </div>
              <div class="flex items-center gap-4">
                <div>
                  <p class="text-xs text-gray-400 mb-1">Status Aktif</p>
                  <span :class="[
                    'rounded-full px-2 py-0.5 text-theme-xs font-medium',
                    service.is_active
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                  ]">
                    {{ service.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </div>
                <div>
                  <p class="text-xs text-gray-400 mb-1">Status Diaktifkan</p>
                  <span :class="[
                    'rounded-full px-2 py-0.5 text-theme-xs font-medium',
                    service.is_status_active
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
                  ]">
                    {{ service.is_status_active ? 'Diaktifkan' : 'Dinonaktifkan' }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Tombol Edit -->
            <button
              @click="$router.push(`/layanan/${service.id}/edit`)"
              class="inline-flex items-center gap-2 rounded-lg bg-yellow-50 px-3 py-2 text-sm font-medium text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
              </svg>
              Edit
            </button>
            <!-- Tambah ini -->
            <button
              @click="$router.push('/layanan')"
              class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
              </svg>
              Kembali
            </button>
          </div>
        </div>
      </ComponentCard>

      <!-- Opsi Layanan -->
      <ComponentCard title="Opsi Layanan">
        <!-- Tombol Tambah -->
        <div class="flex justify-end mb-4">
          <button
            @click="openAddOption"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Opsi
          </button>
        </div>

        <!-- Tabel Opsi -->
        <div class="max-w-full overflow-x-auto">
          <table class="min-w-full">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-700">
                <th class="px-4 py-3 text-left">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama Opsi</p>
                </th>
                <th class="px-4 py-3 text-left">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tipe</p>
                </th>
                <th class="px-4 py-3 text-left">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Durasi</p>
                </th>
                <th class="px-4 py-3 text-left">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Harga Dasar</p>
                </th>
                <th class="px-4 py-3 text-left">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
                </th>
                <th class="px-4 py-3 text-left">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Action</p>
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
              <tr v-for="(opt, i) in options" :key="i" class="border-t border-gray-100 dark:border-gray-800">
                <td class="px-4 py-4">
                  <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ opt.option_name }}</p>
                </td>
                <td class="px-4 py-4">
                  <span :class="[
                    'rounded-full px-2 py-0.5 text-theme-xs font-medium',
                    opt.type === 'flat'
                      ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                      : 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-400'
                  ]">
                    {{ opt.type === 'flat' ? 'Flat' : 'Waktu' }}
                  </span>
                </td>
                <td class="px-4 py-4">
                  <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ opt.duration ? `${opt.duration} ${opt.duration_unit}` : '-' }}
                  </p>
                </td>
                <td class="px-4 py-4">
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ formatPrice(opt.base_price) }}</p>
                </td>
                <td class="px-4 py-4">
                  <span :class="[
                    'rounded-full px-2 py-0.5 text-theme-xs font-medium',
                    opt.is_active
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                  ]">
                    {{ opt.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </td>
                <td class="px-4 py-4">
                  <div class="flex items-center gap-2">
                    <!-- Edit -->
                    <button
                      @click="openEditOption(opt)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                      title="Edit"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                      </svg>
                    </button>
                    <!-- Delete -->
                    <button
                      @click="openDeleteOption(opt)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                      title="Delete"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>

              <!-- Empty state -->
              <tr v-if="options.length === 0">
                <td colspan="6" class="px-4 py-6 text-center text-gray-400 text-theme-sm">
                  Belum ada opsi layanan.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </ComponentCard>
    </div>

    <!-- Modal Tambah/Edit Opsi -->
    <Teleport to="body">
      <div
        v-if="optionModal.show"
        class="fixed inset-0 z-50 flex items-center justify-center"
      >
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeOptionModal" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-5">
            {{ optionModal.isEdit ? 'Edit Opsi Layanan' : 'Tambah Opsi Layanan' }}
          </h3>

          <form @submit.prevent="submitOption" class="space-y-4">

            <!-- Nama Opsi -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Opsi <span class="text-red-500">*</span></label>
              <input
                v-model="optionForm.option_name"
                type="text"
                placeholder="Contoh: 2 Jam, Harian"
                class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="optionErrors.option_name" class="mt-1.5 text-theme-xs text-error-500">{{ optionErrors.option_name }}</p>
            </div>

            <!-- Tipe -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tipe <span class="text-red-500">*</span></label>
              <div class="relative z-20">
                <select
                  v-model="optionForm.type"
                  class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="" disabled>Pilih tipe</option>
                  <option value="flat">Flat</option>
                  <option value="waktu">Waktu</option>
                </select>
                <span class="absolute z-30 text-gray-700 -translate-y-1/2 pointer-events-none right-4 top-1/2 dark:text-gray-400">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
              <p v-if="optionErrors.type" class="mt-1.5 text-theme-xs text-error-500">{{ optionErrors.type }}</p>
            </div>

            <!-- Durasi -->
            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Durasi</label>
                <input
                  v-model="optionForm.duration"
                  type="number"
                  min="0"
                  placeholder="Contoh: 2"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Satuan</label>
                <div class="relative z-20">
                  <select
                    v-model="optionForm.duration_unit"
                    class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="">Pilih satuan</option>
                    <option value="jam">Jam</option>
                    <option value="hari">Hari</option>
                  </select>
                  <span class="absolute z-30 text-gray-700 -translate-y-1/2 pointer-events-none right-4 top-1/2 dark:text-gray-400">
                    <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </span>
                </div>
              </div>
            </div>

            <!-- Harga Dasar -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Harga Dasar <span class="text-red-500">*</span></label>
              <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500">Rp</span>
                <input
                  v-model="optionForm.base_price"
                  type="number"
                  min="0"
                  placeholder="0"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent pl-10 pr-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
              </div>
              <p v-if="optionErrors.base_price" class="mt-1.5 text-theme-xs text-error-500">{{ optionErrors.base_price }}</p>
            </div>

            <!-- is_active -->
            <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
              <div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Aktif</p>
                <p class="text-xs text-gray-400 mt-0.5">Tampilkan opsi ini</p>
              </div>
              <button
                type="button"
                @click="optionForm.is_active = !optionForm.is_active"
                :class="optionForm.is_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 items-center rounded-full transition"
              >
                <span
                  :class="optionForm.is_active ? 'translate-x-6' : 'translate-x-1'"
                  class="inline-block h-4 w-4 transform rounded-full bg-white transition"
                />
              </button>
            </div>

            <!-- Error umum -->
            <div v-if="optionModal.error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ optionModal.error }}
            </div>

            <!-- Tombol -->
            <div class="flex justify-end gap-3 pt-2">
              <button
                type="button"
                @click="closeOptionModal"
                :disabled="optionModal.loading"
                class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="optionModal.loading"
                class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                {{ optionModal.loading ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Modal Konfirmasi Hapus Opsi -->
    <Teleport to="body">
      <div
        v-if="deleteModal.show"
        class="fixed inset-0 z-50 flex items-center justify-center"
      >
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
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Opsi Layanan</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus opsi
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.option?.option_name }}</span>?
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
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmDeleteOption"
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

    <!-- Modal Zoom Foto -->
    <Teleport to="body">
      <div
        v-if="showZoom && service.photo"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80"
        @click="showZoom = false"
      >
        <img
          :src="`/storage/${service.photo}`"
          :alt="service.name"
          class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain shadow-2xl"
        />
        <button class="absolute top-4 right-4 text-white hover:text-gray-300 transition" @click="showZoom = false">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </Teleport>

  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route  = useRoute()
const currentPageTitle = ref('Detail Layanan')
const loading = ref(false)
const showZoom = ref(false)

const service = ref({})
const options = ref([])

// -----------------------------------------------------------------------
// Format harga
// -----------------------------------------------------------------------
const formatPrice = (val) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)

// -----------------------------------------------------------------------
// Option Modal State
// -----------------------------------------------------------------------
const optionModal = ref({ show: false, isEdit: false, loading: false, error: '' })
const optionErrors = ref({})
const optionForm = ref({
  option_name: '',
  type: '',
  duration: '',
  duration_unit: '',
  base_price: '',
  is_active: true,
})
const editingOptionId = ref(null)

const resetOptionForm = () => {
  optionForm.value = { option_name: '', type: '', duration: '', duration_unit: '', base_price: '', is_active: true }
  optionErrors.value = {}
  editingOptionId.value = null
}

const openAddOption = () => {
  resetOptionForm()
  optionModal.value = { show: true, isEdit: false, loading: false, error: '' }
}

const openEditOption = (opt) => {
  optionForm.value = {
    option_name:   opt.option_name,
    type:          opt.type,
    duration:      opt.duration || '',
    duration_unit: opt.duration_unit || '',
    base_price:    opt.base_price,
    is_active:     !!opt.is_active,
  }
  editingOptionId.value = opt.id
  optionModal.value = { show: true, isEdit: true, loading: false, error: '' }
}

const closeOptionModal = () => {
  if (optionModal.value.loading) return
  optionModal.value.show = false
}

const validateOptionForm = () => {
  optionErrors.value = {}
  if (!optionForm.value.option_name) optionErrors.value.option_name = 'Nama opsi wajib diisi.'
  if (!optionForm.value.type) optionErrors.value.type = 'Tipe wajib dipilih.'
  if (!optionForm.value.base_price && optionForm.value.base_price !== 0) optionErrors.value.base_price = 'Harga dasar wajib diisi.'
  return Object.keys(optionErrors.value).length === 0
}

const submitOption = async () => {
  if (!validateOptionForm()) return
  optionModal.value.loading = true
  optionModal.value.error   = ''

  try {
    const serviceId = route.params.id
    const payload = { ...optionForm.value }

    if (optionModal.value.isEdit) {
      const res = await axios.put(`/api/admin/layanan/${serviceId}/options/${editingOptionId.value}`, payload)
      const idx = options.value.findIndex((o) => o.id === editingOptionId.value)
      if (idx !== -1) options.value[idx] = res.data
    } else {
      const res = await axios.post(`/api/admin/layanan/${serviceId}/options`, payload)
      options.value.push(res.data)
    }

    optionModal.value.show = false
  } catch (err) {
    if (err.response?.status === 422) {
      optionErrors.value = err.response.data.errors || {}
    } else {
      optionModal.value.error = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    optionModal.value.loading = false
  }
}

// -----------------------------------------------------------------------
// Delete Modal State
// -----------------------------------------------------------------------
const deleteModal = ref({ show: false, option: null, loading: false, error: '' })

const openDeleteOption = (opt) => {
  deleteModal.value = { show: true, option: opt, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDeleteOption = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    const serviceId = route.params.id
    await axios.delete(`/api/admin/layanan/${serviceId}/options/${deleteModal.value.option.id}`)
    options.value = options.value.filter((o) => o.id !== deleteModal.value.option.id)
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus opsi, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

// -----------------------------------------------------------------------
// Load data
// -----------------------------------------------------------------------
onMounted(async () => {
  loading.value = true
  try {
    const serviceId = route.params.id
    const [serviceRes, optionsRes] = await Promise.all([
      axios.get(`/api/admin/layanan/${serviceId}`),
      axios.get(`/api/admin/layanan/${serviceId}/options`),
    ])
    service.value = serviceRes.data
    options.value = optionsRes.data || []
  } catch (e) {
    console.error('Failed to load data', e)
  } finally {
    loading.value = false
  }
})
</script>