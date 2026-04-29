<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import { useRouter } from 'vue-router'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'
import AppSortIcon from '@/components/ui/AppSortIcon.vue'

const props = defineProps({
  userId: { type: [Number, String], required: true },
})

const router = useRouter()

// ── Data ──────────────────────────────────────────────────
const allItems = ref([])
const loading  = ref(false)

const fetchPasien = async () => {
  loading.value = true
  try {
    const res = await axios.get(`/admin/users/${props.userId}/patient-data`)
    allItems.value = res.data?.data ?? []
  } catch (e) {
    console.error('Gagal load pasien', e)
  } finally {
    loading.value = false
  }
}

onMounted(() => fetchPasien())

// ── useDataTable ──────────────────────────────────────────
const {
  search, sortKey, sortDir, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(allItems, ['nama', 'tanggal_lahir'])

// ── Delete Modal ──────────────────────────────────────────
const deleteModal = ref({
  show: false, pasien: null, loading: false, error: '',
  hasOrderHistory: false,
})

const openDeleteModal = (p) => {
  deleteModal.value = {
    show: true, pasien: p, loading: false, error: '',
    hasOrderHistory: false,
    // TODO: cek order history setelah endpoint tersedia
  }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    if (deleteModal.value.hasOrderHistory) {
      await axios.patch(`/admin/patient-data/${deleteModal.value.pasien.id}/deactivate`)
      const idx = allItems.value.findIndex(x => x.id === deleteModal.value.pasien.id)
      if (idx !== -1) allItems.value[idx] = { ...allItems.value[idx], status: 'inactive' }
    } else {
      await axios.delete(`/admin/patient-data/${deleteModal.value.pasien.id}`)
      allItems.value = allItems.value.filter(x => x.id !== deleteModal.value.pasien.id)
    }
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus pasien, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

// ── Activate Modal ────────────────────────────────────────
const activateModal = ref({
  show: false, pasien: null, loading: false, error: '',
})

const openActivateModal = (p) => {
  activateModal.value = { show: true, pasien: p, loading: false, error: '' }
}

const closeActivateModal = () => {
  if (activateModal.value.loading) return
  activateModal.value.show = false
}

const confirmActivate = async () => {
  activateModal.value.loading = true
  activateModal.value.error   = ''
  try {
    await axios.patch(`/admin/patient-data/${activateModal.value.pasien.id}/activate`)
    const idx = allItems.value.findIndex(x => x.id === activateModal.value.pasien.id)
    if (idx !== -1) allItems.value[idx] = { ...allItems.value[idx], status: 'active' }
    activateModal.value.show = false
  } catch (err) {
    activateModal.value.error = err.response?.data?.message || 'Gagal mengaktifkan pasien, coba lagi.'
  } finally {
    activateModal.value.loading = false
  }
}

// ── Helpers ───────────────────────────────────────────────
const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>

<template>
  <!-- Toolbar -->
  <div class="flex flex-wrap items-center justify-between px-5 py-3 sm:px-6 gap-3">

    <!-- Kiri: Per Page -->
    <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 shrink-0">
      <span>Tampilkan</span>
      <select
        :value="perPage"
        @change="perPage = Number($event.target.value); currentPage = 1"
        class="h-7 rounded-lg border border-gray-300 bg-transparent px-2 text-sm text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
      >
        <option :value="5">5</option>
        <option :value="10">10</option>
        <option :value="25">25</option>
      </select>
      <span>data</span>
    </div>

    <!-- Kanan: Search + Tambah -->
    <div class="flex flex-wrap items-center gap-2">

      <!-- Search -->
      <div class="relative w-full sm:w-64">
        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z" />
          </svg>
        </span>
        <input
          v-model="search"
          type="text"
          maxlength="250"
          placeholder="Cari nama / tanggal lahir..."
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        />
      </div>

      <!-- Tombol Tambah -->
      <button
        @click="router.push({ path: '/patient/add', query: { user_id: userId } })"
        class="inline-flex shrink-0 items-center gap-2 px-2 py-1 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Pasien
      </button>
    </div>
  </div>

  <!-- Tabel -->
  <div class="overflow-hidden border-t border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('nama')">
                Nama Pasien <AppSortIcon field="nama" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('tanggal_lahir')">
                Tgl Lahir <AppSortIcon field="tanggal_lahir" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Jenis Kelamin</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Hubungan</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">

          <!-- Loading -->
          <tr v-if="loading">
            <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-400">
              <div class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-5 w-5 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Memuat data...
              </div>
            </td>
          </tr>

          <template v-else>
            <tr
              v-for="(p, idx) in paginatedItems"
              :key="p.id ?? idx"
              class="border-t border-gray-100 dark:border-gray-800"
            >
              <!-- Nama Pasien -->
              <td class="px-5 py-4 sm:px-6">
                <span class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ p.nama }}</span>
              </td>

              <!-- Tanggal Lahir -->
              <td class="px-5 py-4 sm:px-6">
                <span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ formatDate(p.tanggal_lahir) }}</span>
              </td>

              <!-- Jenis Kelamin -->
              <td class="px-5 py-4 sm:px-6">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="p.jenis_kelamin === 'Laki-laki'
                    ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                    : 'bg-pink-50 text-pink-700 dark:bg-pink-500/15 dark:text-pink-400'"
                >
                  {{ p.jenis_kelamin }}
                </span>
              </td>

              <!-- Hubungan -->
              <td class="px-5 py-4 sm:px-6">
                <span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ p.hubungan_pasien || '—' }}</span>
              </td>

              <!-- Status -->
              <td class="px-5 py-4 sm:px-6">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="p.status === 'active'
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'"
                >
                  {{ p.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>

              <!-- Aksi -->
              <td class="px-5 py-4 sm:px-6">
                <div class="flex items-center gap-2">

                  <!-- Lihat -->
                  <button
                    @click="router.push(`/patient/${p.id}`)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                    title="Lihat"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>

                  <!-- Ubah -->
                  <button
                    @click="router.push(`/patient/${p.id}/edit`)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                    title="Ubah"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>

                  <!-- Aktifkan -->
                  <template v-if="p.status === 'inactive'">
                    <button
                      @click="openActivateModal(p)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-green-50 text-green-600 hover:bg-green-100 dark:bg-green-500/10 dark:text-green-400 transition"
                      title="Aktifkan"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                    </button>
                  </template>

                  <!-- Hapus -->
                  <template v-else>
                    <button
                      @click="openDeleteModal(p)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-500 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                      title="Hapus"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                    </button>
                  </template>

                </div>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-if="paginatedItems.length === 0">
              <td colspan="6" class="px-5 py-10 text-center text-gray-400 text-theme-sm">
                {{ search ? 'Tidak ada hasil yang cocok.' : 'Belum ada data pasien.' }}
              </td>
            </tr>
          </template>

        </tbody>
      </table>
    </div>

    <AppPagination
      :current-page="currentPage"
      :per-page="perPage"
      :total-pages="totalPages"
      :range-start="rangeStart"
      :range-end="rangeEnd"
      :total="allItems.length"
      :visible-pages="visiblePages"
      @go="currentPage = $event"
      @update:per-page="perPage = $event"
    />
  </div>

  <!-- Modal Hapus -->
  <Teleport to="body">
    <div v-if="deleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
      <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-center">
          <div class="flex h-14 w-14 items-center justify-center rounded-full bg-red-50 dark:bg-red-500/10">
            <svg class="h-7 w-7 text-red-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </div>
        </div>
        <div class="text-center">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Pasien</h3>
          <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            Apakah Anda yakin ingin menghapus pasien
            <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.pasien?.nama }}</span>?
            <br />Data akan dihapus permanen.
          </p>
        </div>
        <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-400">
          {{ deleteModal.error }}
        </div>
        <div class="mt-6 flex gap-3">
          <button type="button" @click="closeDeleteModal" :disabled="deleteModal.loading"
            class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
            Batal
          </button>
          <button type="button" @click="confirmDelete" :disabled="deleteModal.loading"
            class="flex-1 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-600 disabled:opacity-50 transition">
            <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
              <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
              </svg>
              Menghapus...
            </span>
            <span v-else>Hapus Permanen</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>

  <!-- Modal Aktifkan -->
  <Teleport to="body">
    <div v-if="activateModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeActivateModal" />
      <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-center">
          <div class="flex h-14 w-14 items-center justify-center rounded-full bg-green-50 dark:bg-green-500/10">
            <svg class="h-7 w-7 text-green-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
          </div>
        </div>
        <div class="text-center">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Aktifkan Pasien</h3>
          <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            Apakah Anda yakin ingin mengaktifkan kembali pasien ini?
            <br />Pasien dapat kembali menggunakan layanan seperti biasa.
          </p>
        </div>
        <div v-if="activateModal.error" class="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-600 dark:bg-green-500/10 dark:text-green-400">
          {{ activateModal.error }}
        </div>
        <div class="mt-6 flex gap-3">
          <button type="button" @click="closeActivateModal" :disabled="activateModal.loading"
            class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
            Batal
          </button>
          <button type="button" @click="confirmActivate" :disabled="activateModal.loading"
            class="flex-1 rounded-lg bg-green-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-green-600 disabled:opacity-50 transition">
            <span v-if="activateModal.loading" class="flex items-center justify-center gap-2">
              <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
              </svg>
              Mengaktifkan...
            </span>
            <span v-else>Aktifkan</span>
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>