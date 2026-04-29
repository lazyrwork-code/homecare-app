<script setup>
import { ref, computed, onMounted, onUnmounted, watch, nextTick } from 'vue'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'
import AppSortIcon from '@/components/ui/AppSortIcon.vue'

const emit = defineEmits(['add', 'view', 'edit'])

// ── Role ──────────────────────────────────────────────────
const currentUser  = JSON.parse(localStorage.getItem('user') || '{}')
const isSuperadmin = computed(() => currentUser?.role_id === 1)
const userInputRef = ref(null)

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

// ── Jenis Kelamin ───────────────────────────────────────────────
const jenisKelaminInput        = ref('')
const showJenisKelaminDropdown = ref(false)
const jenisKelaminOptions      = ['Laki-laki', 'Perempuan']
const filteredJenisKelamin = computed(() => {
  const q = jenisKelaminInput.value.toLowerCase()
  return jenisKelaminOptions.filter(jk =>
    jk.toLowerCase().includes(q) && !filter.value.jenis_kelamin.includes(jk)
  )
})
const onJenisKelaminBlur = () => {
  setTimeout(() => { showJenisKelaminDropdown.value = false }, 200)
}
const selectJenisKelamin = (jk) => {
  toggleTag('jenis_kelamin', jk)
  jenisKelaminInput.value        = ''
  showJenisKelaminDropdown.value = true
}

// ── Status ───────────────────────────────────────────────
const statusInput        = ref('')
const showStatusDropdown = ref(false)
const filteredStatus = computed(() => {
  const q = statusInput.value.toLowerCase()
  return statusOptions.filter(s =>
    s.label.toLowerCase().includes(q) && !filter.value.status.includes(s.value)
  )
})
const onStatusBlur = () => {
  setTimeout(() => { showStatusDropdown.value = false }, 200)
}
const selectStatus = (s) => {
  toggleTag('status', s.value)
  statusInput.value        = ''
  showStatusDropdown.value = true
}

const allItems = ref([])
const loading  = ref(false)
const fetchPasien = async () => {
  loading.value = true
  try {
    const res = await axios.get('/admin/patient-data')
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
  if (!isSuperadmin.value && currentUser?.wilayah_id) {
    filter.value.wilayah_id = [currentUser.wilayah_id]
  }
  document.addEventListener('click', onClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', onClickOutside)
})

// ── Filter state ──────────────────────────────────────────
const showFilter = ref(false)
const filterRef  = ref(null)

const filter = ref({
  nama_pengguna: [],
  jenis_kelamin: [],
  hubungan:      [],
  status:        [],
  wilayah_id:    [],
})

const hasActiveFilter = computed(() =>
  Object.values(filter.value).some(v => v.length > 0)
)
const activeFilterCount = computed(() =>
  Object.values(filter.value).filter(v => v.length > 0).length
)
const resetFilter = () => {
  filter.value = { nama_pengguna: [], jenis_kelamin: [], hubungan: [], status: [], wilayah_id: [] }
  if (!isSuperadmin.value && currentUser?.wilayah_id) {
    filter.value.wilayah_id = [currentUser.wilayah_id]
  }
}

// ── Autocomplete: User ────────────────────────────────────
const userSearch       = ref('')
const userOptions      = ref([])
const userLoading      = ref(false)
const showUserDropdown = ref(false)
let   userDebounce     = null

const fetchUsers = async (q = '') => {
  userLoading.value = true
  try {
    const res = await axios.get('/admin/users/search', {
      params: { search: q, limit: 10 },
    })
    userOptions.value = res.data?.users ?? []
  } catch (e) {
    console.error('Gagal load users', e)
    userOptions.value = []
  } finally {
    userLoading.value = false
  }
}

const onUserFocus = async () => {
  showUserDropdown.value = true
  if (userOptions.value.length === 0) {
    await fetchUsers(userSearch.value)
  }
}

const onUserInput = () => {
  showUserDropdown.value = true
  clearTimeout(userDebounce)
  userDebounce = setTimeout(() => fetchUsers(userSearch.value), 300)
}

const selectUser = (user) => {
  if (!filter.value.nama_pengguna.includes(user.name)) {
    filter.value.nama_pengguna.push(user.name)
  }
  userSearch.value = ''
  fetchUsers('')
  nextTick(() => {
    if (userInputRef.value) userInputRef.value.focus()
  })
}

const onUserBlur = () => {
  setTimeout(() => { showUserDropdown.value = false }, 200)
}
const removeUser = (name) => {
  filter.value.nama_pengguna = filter.value.nama_pengguna.filter(n => n !== name)
}

// ── Tag helpers ───────────────────────────────────────────
const toggleTag = (filterKey, value) => {
  const arr = filter.value[filterKey]
  const idx = arr.indexOf(value)
  if (idx === -1) arr.push(value)
  else arr.splice(idx, 1)
}
const removeTag = (filterKey, value) => {
  filter.value[filterKey] = filter.value[filterKey].filter(v => v !== value)
}

// ── Autocomplete: Hubungan ────────────────────────────────
const hubunganInput        = ref('')
const showHubunganDropdown = ref(false)
const hubunganOptions = [
  'Diri Sendiri', 'Ayah', 'Ibu', 'Anak',
  'Saudara Kandung', 'Kakek', 'Nenek',
  'Cucu', 'Paman', 'Bibi', 'Lainnya',
]
const filteredHubungan = computed(() => {
  const q = hubunganInput.value.toLowerCase()
  return hubunganOptions.filter(h =>
    h.toLowerCase().includes(q) && !filter.value.hubungan.includes(h)
  )
})
const onHubunganBlur = () => {
  setTimeout(() => { showHubunganDropdown.value = false }, 200)
}
const selectHubungan = (h) => {
  toggleTag('hubungan', h)
  hubunganInput.value        = ''
  showHubunganDropdown.value = true
}

// ── Status ────────────────────────────────────────────────
const statusOptions = [
  { value: 'active',   label: 'Aktif' },
  { value: 'inactive', label: 'Nonaktif' },
]

// ── Autocomplete: Wilayah ─────────────────────────────────
const wilayahInput        = ref('')
const showWilayahDropdown = ref(false)
const filteredWilayah = computed(() => {
  const q = wilayahInput.value.toLowerCase()
  return wilayahList.value.filter(w =>
    w.name.toLowerCase().includes(q) && !filter.value.wilayah_id.includes(w.id)
  )
})
const onWilayahBlur = () => {
  setTimeout(() => { showWilayahDropdown.value = false }, 200)
}
const selectWilayah = (w) => {
  toggleTag('wilayah_id', w.id)
  wilayahInput.value        = ''
  showWilayahDropdown.value = true
}
const getWilayahName = (id) => wilayahList.value.find(w => w.id === id)?.name ?? id

// ── Click outside ─────────────────────────────────────────
const onClickOutside = (e) => {
  if (filterRef.value && !filterRef.value.contains(e.target)) {
    console.log('outside click target:', e.target)
    showFilter.value = false
  }
}

// ── Filtered items ────────────────────────────────────────
const filteredItems = computed(() => {
  return allItems.value.filter(p => {
    const namaP    = (p.nama || '').toLowerCase()
    const namaU    = (p.user?.name || '').toLowerCase()
    const tglLahir = p.tanggal_lahir || ''

    if (search.value) {
      const q = search.value.toLowerCase()
      if (!namaP.includes(q) && !namaU.includes(q) && !tglLahir.includes(q)) return false
    }

    if (filter.value.nama_pengguna.length && !filter.value.nama_pengguna.includes(p.user?.name))                  return false
    if (filter.value.jenis_kelamin.length && !filter.value.jenis_kelamin.includes(p.jenis_kelamin))               return false
    if (filter.value.hubungan.length      && !filter.value.hubungan.includes(p.hubungan_pasien))                  return false
    if (filter.value.status.length        && !filter.value.status.includes(p.status))                             return false
    if (filter.value.wilayah_id.length    && !filter.value.wilayah_id.map(String).includes(String(p.wilayah_id))) return false

    return true
  })
})

// ── useDataTable ──────────────────────────────────────────
const {
  search, sortKey, sortDir, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(filteredItems, ['nama', 'user_name', 'tanggal_lahir'])

watch(filter, () => { currentPage.value = 1 }, { deep: true })

// ── Delete Modal ──────────────────────────────────────────
const deleteModal = ref({
  show: false, pasien: null, checking: false,
  hasActiveOrder: false, hasOrderHistory: false,
  loading: false, error: '',
})

// Modal Aktifkan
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
    await axios.patch(`/admin/pasien/${activateModal.value.pasien.id}/activate`)
    const idx = allItems.value.findIndex(x => x.id === activateModal.value.pasien.id)
    if (idx !== -1) allItems.value[idx] = { ...allItems.value[idx], status: 'active' }
    activateModal.value.show = false
  } catch (err) {
    activateModal.value.error = err.response?.data?.message || 'Gagal mengaktifkan pasien, coba lagi.'
  } finally {
    activateModal.value.loading = false
  }
}

// openDeleteModal tetap sama, tapi hapus cek hasOrderHistory sementara
// confirmDelete sudah handle soft delete & hard delete

const openDeleteModal = async (p) => {
  deleteModal.value = {
    show: true, pasien: p, checking: false,
    hasActiveOrder: false, hasOrderHistory: false,
    loading: false, error: '',
  }
  // TODO: uncomment kalau endpoint order-check sudah ada
  // try {
  //   const res = await axios.get(`/admin/patient-data/${p.id}/order-check`)
  //   deleteModal.value.hasActiveOrder  = res.data?.has_active_order  ?? false
  //   deleteModal.value.hasOrderHistory = res.data?.has_order_history ?? false
  // } catch {
  //   deleteModal.value.hasActiveOrder  = false
  //   deleteModal.value.hasOrderHistory = false
  // } finally {
  //   deleteModal.value.checking = false
  // }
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
      // Soft delete → nonaktifkan
      await axios.patch(`/admin/patient-data/${deleteModal.value.pasien.id}/deactivate`)
      const idx = allItems.value.findIndex(x => x.id === deleteModal.value.pasien.id)
      if (idx !== -1) allItems.value[idx] = { ...allItems.value[idx], status: 'inactive' }
    } else {
      // Hard delete → hapus permanen
      await axios.delete(`/admin/patient-data/${deleteModal.value.pasien.id}`)
      allItems.value = allItems.value.filter(x => x.id !== deleteModal.value.pasien.id)
    }
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal memproses data pasien, coba lagi.'
  } finally {
    deleteModal.value.loading = false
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
          maxlength="250"
          placeholder="Cari nama pasien / pengguna..."
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        />
      </div>

      <!-- Tombol Filter + Popover -->
      <div class="relative" ref="filterRef">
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

        <Transition
          enter-active-class="transition ease-out duration-150"
          enter-from-class="opacity-0 translate-y-1"
          enter-to-class="opacity-100 translate-y-0"
          leave-active-class="transition ease-in duration-100"
          leave-from-class="opacity-100 translate-y-0"
          leave-to-class="opacity-0 translate-y-1"
        >
          <div
            v-if="showFilter"
            class="absolute right-0 top-full z-50 mt-2 w-80 sm:w-96 rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
          >
            <!-- Header -->
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Filter</span>
              <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset</button>
            </div>

            <div class="px-4 py-3 flex flex-col gap-4 max-h-[70vh] overflow-y-auto">

              <!-- ── Nama Pengguna ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Nama Pengguna</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.userInputRef.focus()"
                >
                  <span
                    v-for="name in filter.nama_pengguna" :key="name"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ name }}
                    <button type="button" @mousedown.prevent="removeUser(name)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="userInputRef"
                    v-model="userSearch"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @input="onUserInput"
                    @focus="onUserFocus"
                    @blur="onUserBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showUserDropdown && (userOptions.length > 0 || userLoading)"
                    @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <div v-if="userLoading" class="px-3 py-2.5 text-xs text-gray-400 text-center">
                      <div class="flex items-center justify-center gap-1.5">
                        <svg class="animate-spin h-3.5 w-3.5 text-brand-400" fill="none" viewBox="0 0 24 24">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                        </svg>
                        Memuat...
                      </div>
                    </div>
                    <template v-else>
                      <button
                        v-for="u in userOptions" :key="u.id"
                        type="button"
                        @mousedown.prevent="selectUser(u)"
                        :class="filter.nama_pengguna.includes(u.name)
                          ? 'bg-brand-50 dark:bg-brand-500/10'
                          : 'hover:bg-gray-50 dark:hover:bg-gray-800'"
                        class="flex w-full items-center gap-2 px-3 py-2 text-xs text-gray-700 dark:text-gray-300"
                      >
                        <img :src="u.profile_photo_url || '/images/user/default.png'" class="w-5 h-5 rounded-full object-cover shrink-0" />
                        <span class="flex-1 truncate text-left">{{ u.name }}</span>
                        <span class="text-gray-400 shrink-0 text-[10px]">{{ u.phone }}</span>
                        <svg v-if="filter.nama_pengguna.includes(u.name)" class="h-3.5 w-3.5 text-brand-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                      </button>
                    </template>
                  </div>
                </div>
              </div>

              <!-- ── Jenis Kelamin ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Jenis Kelamin</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.jenisKelaminInputRef.focus()"
                >
                  <span
                    v-for="jk in filter.jenis_kelamin" :key="jk"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ jk }}
                    <button type="button" @mousedown.prevent="removeTag('jenis_kelamin', jk)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="jenisKelaminInputRef"
                    v-model="jenisKelaminInput"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showJenisKelaminDropdown = true"
                    @blur="onJenisKelaminBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showJenisKelaminDropdown && filteredJenisKelamin.length"
                    @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="jk in filteredJenisKelamin" :key="jk"
                      type="button"
                      @mousedown.prevent="selectJenisKelamin(jk)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ jk }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- ── Hubungan ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Hubungan dengan Pasien</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.hubunganInputRef.focus()"
                >
                  <span
                    v-for="h in filter.hubungan" :key="h"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ h }}
                    <button type="button" @mousedown.prevent="removeTag('hubungan', h)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="hubunganInputRef"
                    v-model="hubunganInput"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showHubunganDropdown = true"
                    @blur="onHubunganBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div>
                  <div
                    v-if="showHubunganDropdown && filteredHubungan.length"
                    @mousedown.prevent
                    class="mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="h in filteredHubungan" :key="h"
                      type="button"
                      @mousedown.prevent="selectHubungan(h)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ h }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- ── Status ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Status</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.statusInputRef.focus()"
                >
                  <span
                    v-for="s in filter.status" :key="s"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ statusOptions.find(o => o.value === s)?.label }}
                    <button type="button" @mousedown.prevent="removeTag('status', s)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="statusInputRef"
                    v-model="statusInput"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showStatusDropdown = true"
                    @blur="onStatusBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showStatusDropdown && filteredStatus.length"
                    @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="s in filteredStatus" :key="s.value"
                      type="button"
                      @mousedown.prevent="selectStatus(s)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ s.label }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- ── Wilayah ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Wilayah Kerja</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.wilayahInputRef.focus()"
                >
                  <span
                    v-for="id in filter.wilayah_id" :key="id"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ getWilayahName(id) }}
                    <button type="button" @mousedown.prevent="removeTag('wilayah_id', id)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="wilayahInputRef"
                    v-model="wilayahInput"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showWilayahDropdown = true"
                    @blur="onWilayahBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div
                  v-if="showWilayahDropdown && filteredWilayah.length"
                  @mousedown.prevent
                  class="mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                >
                  <button
                    v-for="w in filteredWilayah" :key="w.id"
                    type="button"
                    @mousedown.prevent="selectWilayah(w)"
                    class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                  >
                    {{ w.name }}
                  </button>
                </div>
              </div>

            </div>

            <!-- Footer -->
            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
              <span class="text-xs text-gray-400">{{ activeFilterCount }} filter aktif</span>
              <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset semua</button>
            </div>
          </div>
        </Transition>
      </div>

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

          <!-- Loading -->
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

                  <!-- Lihat -->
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

                  <!-- Ubah -->
                  <button
                    @click="$emit('edit', p)"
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

                  <!-- Hapus / Nonaktifkan -->
                  <template v-else>
                    <button
                      @click="openDeleteModal(p)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-500/10 dark:text-gray-400 transition"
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

<Teleport to="body">

  <!-- ── Modal Hapus ── -->
  <div v-if="deleteModal.show && !deleteModal.hasOrderHistory" class="fixed inset-0 z-[99999] flex items-center justify-center">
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
          class="flex-1 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-600 disabled:opacity-50 transition"
        >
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

  <!-- ── Modal Nonaktifkan ── -->
  <div v-if="deleteModal.show && deleteModal.hasOrderHistory" class="fixed inset-0 z-[99999] flex items-center justify-center">
    <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
    <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

      <div class="mb-4 flex items-center justify-center">
        <div class="flex h-14 w-14 items-center justify-center rounded-full bg-yellow-50 dark:bg-yellow-500/10">
          <svg class="h-7 w-7 text-yellow-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
          </svg>
        </div>
      </div>

      <div class="text-center">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Nonaktifkan Pasien</h3>
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
          Apakah Anda yakin ingin menonaktifkan pasien ini?
          <br />Pasien tidak dapat melakukan pemesanan layanan selama akun dinonaktifkan.
        </p>
      </div>

      <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-yellow-50 px-4 py-3 text-sm text-yellow-600 dark:bg-yellow-500/10 dark:text-yellow-400">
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
          class="flex-1 rounded-lg bg-yellow-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-yellow-600 disabled:opacity-50 transition"
        >
          <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
            Menonaktifkan...
          </span>
          <span v-else>Nonaktifkan</span>
        </button>
      </div>

    </div>
  </div>

  <!-- ── Modal Aktifkan ── -->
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
        <button
          type="button"
          @click="closeActivateModal"
          :disabled="activateModal.loading"
          class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
        >
          Batal
        </button>
        <button
          type="button"
          @click="confirmActivate"
          :disabled="activateModal.loading"
          class="flex-1 rounded-lg bg-green-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-green-600 disabled:opacity-50 transition"
        >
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