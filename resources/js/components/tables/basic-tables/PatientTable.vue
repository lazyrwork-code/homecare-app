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
        <option :value="50">50</option>
      </select>
      <span>data</span>
    </div>

    <!-- Kanan: Search + Filter + Tambah -->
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
          placeholder="Cari nama pasien / pengguna..."
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        />
      </div>

      <!-- Tombol Filter -->
      <button
        @click="showFilter = !showFilter"
        :class="hasActiveFilter
          ? 'bg-brand-50 border-brand-300 text-brand-600 dark:bg-brand-500/10 dark:border-brand-600 dark:text-brand-400'
          : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-400'"
        class="inline-flex items-center gap-1.5 h-7 rounded-lg border px-2.5 text-xs font-medium transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M7 8h10M10 12h4" />
        </svg>
        Filter
        <span v-if="activeFilterCount > 0" class="ml-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-brand-500 text-[10px] font-bold text-white">
          {{ activeFilterCount }}
        </span>
      </button>

      <!-- Tombol Tambah -->
      <button
        @click="$emit('add')"
        class="inline-flex shrink-0 items-center gap-2 px-2 py-1 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Pasien
      </button>
    </div>
  </div>

  <!-- Panel Filter -->
  <div v-if="showFilter" class="mx-5 mb-3 sm:mx-6 rounded-xl border border-gray-200 bg-gray-50 px-4 py-4 dark:border-gray-700 dark:bg-gray-800/50">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">

      <!-- Filter: Nama Pengguna -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Nama Pengguna</label>
        <input
          v-model="filter.nama_pengguna"
          type="text"
          placeholder="Ketik nama pengguna..."
          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        />
      </div>

      <!-- Filter: Jenis Kelamin -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Jenis Kelamin</label>
        <select
          v-model="filter.jenis_kelamin"
          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        >
          <option value="">Semua</option>
          <option value="Laki-laki">Laki-laki</option>
          <option value="Perempuan">Perempuan</option>
        </select>
      </div>

      <!-- Filter: Hubungan -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Hubungan dengan Pasien</label>
        <select
          v-model="filter.hubungan"
          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        >
          <option value="">Semua</option>
          <option v-for="h in hubunganOptions" :key="h" :value="h">{{ h }}</option>
        </select>
      </div>

      <!-- Filter: Status -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Status</label>
        <select
          v-model="filter.status"
          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        >
          <option value="">Semua</option>
          <option value="active">Aktif</option>
          <option value="inactive">Nonaktif</option>
        </select>
      </div>

      <!-- Filter: Wilayah -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-500 dark:text-gray-400">Wilayah Kerja</label>
        <select
          v-model="filter.wilayah_id"
          class="h-8 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:disabled:bg-gray-800"
        >
          <option value="">Semua Wilayah</option>
          <option v-for="w in wilayahList" :key="w.id" :value="w.id">{{ w.name }}</option>
        </select>
      </div>

    </div>

    <!-- Tombol Reset Filter -->
    <div class="mt-3 flex justify-end">
      <button
        @click="resetFilter"
        class="text-xs text-gray-500 hover:text-error-500 dark:text-gray-400 dark:hover:text-error-400 transition"
      >
        Reset Filter
      </button>
    </div>
  </div>

  <!-- Tabel -->
  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('user_name')">
                Pengguna <AppSortIcon field="user_name" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('nama')">
                Nama Pasien <AppSortIcon field="nama" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('tanggal_lahir')">
                Tanggal Lahir <AppSortIcon field="tanggal_lahir" :sort-key="sortKey" :sort-dir="sortDir" />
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

          <!-- Loading skeleton -->
          <tr v-if="loading">
            <td colspan="7" class="px-5 py-12 text-center text-sm text-gray-400">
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
              <!-- Pengguna -->
              <td class="px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 overflow-hidden rounded-full shrink-0">
                    <img
                      :src="p.user?.profile_photo_url || '/images/user/default.png'"
                      :alt="p.user?.name"
                      class="w-full h-full object-cover"
                    />
                  </div>
                  <div class="min-w-0">
                    <span class="block font-medium text-gray-800 text-theme-sm dark:text-white/90 truncate">{{ p.user?.name || '—' }}</span>
                    <span class="block text-xs text-gray-400 truncate">{{ p.user?.phone || '' }}</span>
                  </div>
                </div>
              </td>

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
                  <button
                    @click="$emit('view', p)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                    title="Lihat"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>

                  <template v-if="p.status !== 'inactive'">
                    <button
                      @click="$emit('edit', p)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                      title="Edit"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                      </svg>
                    </button>
                    <button
                      @click="openDeleteModal(p)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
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
              <td colspan="7" class="px-5 py-10 text-center text-gray-400 text-theme-sm">
                {{ search || hasActiveFilter ? 'Tidak ada hasil yang cocok.' : 'Belum ada data pasien.' }}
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
      :total="filteredItems.length"
      :visible-pages="visiblePages"
      @go="currentPage = $event"
      @update:per-page="perPage = $event"
    />
  </div>

  <!-- ══════════════════════════════════════════
       Modal Hapus Pasien
  ══════════════════════════════════════════ -->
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

        <!-- Konten berubah sesuai state -->
        <template v-if="deleteModal.checking">
          <div class="text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">Memeriksa data pasien...</p>
          </div>
        </template>

        <template v-else-if="deleteModal.hasActiveOrder">
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Tidak Dapat Dihapus</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Pasien <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.pasien?.nama }}</span>
              sedang memiliki order aktif dan tidak dapat dihapus.
            </p>
          </div>
          <div class="mt-6">
            <button
              type="button"
              @click="closeDeleteModal"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Tutup
            </button>
          </div>
        </template>

        <template v-else>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Pasien</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin menghapus pasien
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.pasien?.nama }}</span>?
              <template v-if="deleteModal.hasOrderHistory">
                <br/><span class="text-warning-500 dark:text-warning-400">Pasien memiliki riwayat order. Data akan dinonaktifkan (soft delete).</span>
              </template>
              <template v-else>
                <br/>Data akan dihapus permanen.
              </template>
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
              <span v-else>{{ deleteModal.hasOrderHistory ? 'Nonaktifkan' : 'Hapus Permanen' }}</span>
            </button>
          </div>
        </template>

      </div>
    </div>
  </Teleport>

</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'
import AppSortIcon from '@/components/ui/AppSortIcon.vue'

const emit = defineEmits(['add', 'view', 'edit'])

// ── Role ──────────────────────────────────────────────────
// Sesuaikan dengan cara ambil role di project kamu
// Contoh: dari localStorage, atau bisa diganti dengan store Pinia
const currentUser  = JSON.parse(localStorage.getItem('user') || '{}')
const isSuperadmin = computed(() => currentUser?.role_id === 1)

// ── Wilayah ───────────────────────────────────────────────
const wilayahList = ref([])

const fetchWilayah = async () => {
  try {
    const res = await axios.get('/admin/regions')
    wilayahList.value = res.data?.data ?? res.data ?? []
  } catch (e) {
    console.error('Gagal load wilayah', e)
  }
}

// ── Data utama ────────────────────────────────────────────
const allItems = ref([])
const loading  = ref(false)

const fetchPasien = async () => {
  loading.value = true
  try {
    const res   = await axios.get('/admin/pasien')
    allItems.value = res.data?.data ?? []
  } catch (e) {
    console.error('Gagal load pasien', e)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchWilayah()
  fetchPasien()

  // Autofill wilayah untuk admin (bukan superadmin)
  if (!isSuperadmin.value && currentUser?.wilayah_id) {
    filter.value.wilayah_id = currentUser.wilayah_id
  }
})

// ── Filter ────────────────────────────────────────────────
const showFilter = ref(false)

const filter = ref({
  nama_pengguna: '',
  jenis_kelamin: '',
  hubungan:      '',
  status:        '',
  wilayah_id:    '',
})

const hubunganOptions = [
  'Diri sendiri', 'Ayah', 'Ibu', 'Anak',
  'Saudara kandung', 'Kakek', 'Nenek',
  'Cucu', 'Paman', 'Bibi', 'Lainnya',
]

const hasActiveFilter = computed(() =>
  Object.values(filter.value).some(v => v !== '')
)

const activeFilterCount = computed(() =>
  Object.values(filter.value).filter(v => v !== '').length
)

const resetFilter = () => {
  filter.value = { nama_pengguna: '', jenis_kelamin: '', hubungan: '', status: '', wilayah_id: '' }
  // Kembalikan autofill wilayah untuk admin
  if (!isSuperadmin.value && currentUser?.wilayah_id) {
    filter.value.wilayah_id = currentUser.wilayah_id
  }
}

// ── Filtered source (sebelum masuk useDataTable) ──────────
const filteredItems = computed(() => {
  return allItems.value.filter(p => {
    const namaP = (p.nama || '').toLowerCase()
    const namaU = (p.user?.name || '').toLowerCase()
    const tglLahir = p.tanggal_lahir || ''

    // Search global: nama pasien, nama pengguna, tanggal lahir
    if (search.value) {
      const q = search.value.toLowerCase()
      const matchNamaP  = namaP.includes(q)
      const matchNamaU  = namaU.includes(q)
      const matchTgl    = tglLahir.includes(q)
      if (!matchNamaP && !matchNamaU && !matchTgl) return false
    }

    // Filter nama pengguna
    if (filter.value.nama_pengguna) {
      if (!namaU.includes(filter.value.nama_pengguna.toLowerCase())) return false
    }

    // Filter jenis kelamin
    if (filter.value.jenis_kelamin && p.jenis_kelamin !== filter.value.jenis_kelamin) return false

    // Filter hubungan
    if (filter.value.hubungan && p.hubungan_pasien !== filter.value.hubungan) return false

    // Filter status
    if (filter.value.status && p.status !== filter.value.status) return false

    // Filter wilayah
    if (filter.value.wilayah_id && String(p.wilayah_id) !== String(filter.value.wilayah_id)) return false

    return true
  })
})

// ── useDataTable (sort + paginate) ────────────────────────
const {
  search, sortKey, sortDir, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(filteredItems, ['nama', 'user_name', 'tanggal_lahir'])

// reset page saat filter berubah
watch(filter, () => { currentPage.value = 1 }, { deep: true })

// ── Delete Modal ──────────────────────────────────────────
const deleteModal = ref({
  show:           false,
  pasien:         null,
  checking:       false,
  hasActiveOrder: false,
  hasOrderHistory: false,
  loading:        false,
  error:          '',
})

const openDeleteModal = async (p) => {
  deleteModal.value = {
    show:           true,
    pasien:         p,
    checking:       true,
    hasActiveOrder: false,
    hasOrderHistory: false,
    loading:        false,
    error:          '',
  }

  try {
    const res = await axios.get(`/admin/pasien/${p.id}/order-check`)
    deleteModal.value.hasActiveOrder  = res.data?.has_active_order  ?? false
    deleteModal.value.hasOrderHistory = res.data?.has_order_history ?? false
  } catch {
    // Jika endpoint belum ada, lanjutkan tanpa info order
    deleteModal.value.hasActiveOrder  = false
    deleteModal.value.hasOrderHistory = false
  } finally {
    deleteModal.value.checking = false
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
    await axios.delete(`/admin/pasien/${deleteModal.value.pasien.id}`)
    // Soft delete → update status; hard delete → hapus dari list
    if (deleteModal.value.hasOrderHistory) {
      const idx = allItems.value.findIndex(x => x.id === deleteModal.value.pasien.id)
      if (idx !== -1) allItems.value[idx] = { ...allItems.value[idx], status: 'inactive' }
    } else {
      allItems.value = allItems.value.filter(x => x.id !== deleteModal.value.pasien.id)
    }
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus pasien, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

// ── Helpers ───────────────────────────────────────────────
const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('id-ID', {
    day: 'numeric', month: 'long', year: 'numeric',
  })
}
</script>