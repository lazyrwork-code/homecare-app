<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'
import { useRouter, useRoute } from 'vue-router'
const router = useRouter()
const route  = useRoute()
const emit = defineEmits(['add'])

// ── Data ──────────────────────────────────────────────────
const allItems = ref([])
const loading  = ref(false)

const fetchLayanan = async () => {
  loading.value = true
  try {
    const res = await axios.get('/admin/layanan')
    allItems.value = res.data?.data ?? []
  } catch (e) {
    console.error('Gagal load layanan', e)
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  fetchLayanan()
  document.addEventListener('click', onClickOutside)
})
onUnmounted(() => {
  document.removeEventListener('click', onClickOutside)
})
watch(() => route.query.refresh, (val) => {
  if (val) fetchLayanan()
})
// ── Options ───────────────────────────────────────────────
const tipeOptions = [
  { value: 'Layanan Langsung', label: 'Layanan Langsung' },
  { value: 'Layanan Paket',    label: 'Layanan Paket' },
]
const petugasOptions = [
  'Caregiver', 'Dokter', 'Perawat', 'Fisioterapis', 'Bidan', 'Terapis',
]
const statusOptions = [
  { value: 1, label: 'Aktif' },
  { value: 0, label: 'Nonaktif' },
]

// ── Filter state ──────────────────────────────────────────
const showFilter = ref(false)
const filterRef  = ref(null)

const filter = ref({
  tipe:    [],
  petugas: [],
  status:  [],
})

// ── Dropdown visibility ───────────────────────────────────
const showTipeDropdown    = ref(false)
const showPetugasDropdown = ref(false)
const showStatusDropdown  = ref(false)

// ── Search input per field ────────────────────────────────
const tipeSearch    = ref('')
const petugasSearch = ref('')
const statusSearch  = ref('')

// ── Filtered options ──────────────────────────────────────
const filteredTipe = computed(() => {
  const q = tipeSearch.value.toLowerCase()
  return tipeOptions.filter(t =>
    t.label.toLowerCase().includes(q) && !filter.value.tipe.includes(t.value)
  )
})
const filteredPetugas = computed(() => {
  const q = petugasSearch.value.toLowerCase()
  return petugasOptions.filter(p =>
    p.toLowerCase().includes(q) && !filter.value.petugas.includes(p)
  )
})
const filteredStatus = computed(() => {
  const q = statusSearch.value.toLowerCase()
  return statusOptions.filter(s =>
    s.label.toLowerCase().includes(q) && !filter.value.status.includes(s.value)
  )
})

// ── Blur handlers ─────────────────────────────────────────
const onTipeBlur    = () => setTimeout(() => { showTipeDropdown.value    = false }, 200)
const onPetugasBlur = () => setTimeout(() => { showPetugasDropdown.value = false }, 200)
const onStatusBlur  = () => setTimeout(() => { showStatusDropdown.value  = false }, 200)

// ── Select handlers ───────────────────────────────────────
const selectTipe = (t) => {
  if (!filter.value.tipe.includes(t.value)) filter.value.tipe.push(t.value)
  tipeSearch.value     = ''
  showTipeDropdown.value = true
}
const selectPetugas = (p) => {
  if (!filter.value.petugas.includes(p)) filter.value.petugas.push(p)
  petugasSearch.value     = ''
  showPetugasDropdown.value = true
}
const selectStatus = (s) => {
  if (!filter.value.status.includes(s.value)) filter.value.status.push(s.value)
  statusSearch.value     = ''
  showStatusDropdown.value = true
}

// ── Remove tag ────────────────────────────────────────────
const removeTag = (filterKey, value) => {
  filter.value[filterKey] = filter.value[filterKey].filter(v => v !== value)
}

// ── Helpers ───────────────────────────────────────────────
const getTipeLabel    = (v) => tipeOptions.find(t => t.value === v)?.label ?? v
const getStatusLabel  = (v) => statusOptions.find(s => s.value === v)?.label ?? v

// ── Filter meta ───────────────────────────────────────────
const hasActiveFilter = computed(() =>
  Object.values(filter.value).some(v => v.length > 0)
)
const activeFilterCount = computed(() =>
  Object.values(filter.value).filter(v => v.length > 0).length
)
const resetFilter = () => {
  filter.value = { tipe: [], petugas: [], status: [] }
}

// ── Click outside ─────────────────────────────────────────
const onClickOutside = (e) => {
  if (filterRef.value && !filterRef.value.contains(e.target)) {
    showFilter.value = false
  }
}

// ── Filtered items ────────────────────────────────────────
const filteredItems = computed(() => {
  return allItems.value.filter(s => {
    if (search.value) {
      const q = search.value.toLowerCase()
      if (!(s.name || '').toLowerCase().includes(q)) return false
    }
    if (filter.value.tipe.length && !filter.value.tipe.includes(s.type))
      return false
    if (filter.value.status.length && !filter.value.status.includes(s.is_active ? 1 : 0))
      return false
    if (filter.value.petugas.length) {
      const petugasStr = Array.isArray(s.caregivers)
        ? s.caregivers.join(', ')
        : (s.caregivers || '')
      if (!filter.value.petugas.some(p => petugasStr.includes(p))) return false
    }
    return true
  })
})

// ── useDataTable ──────────────────────────────────────────
const {
  search, sortKey, sortDir, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(filteredItems, ['name'])

watch(filter, () => { currentPage.value = 1 }, { deep: true })

// ── Format ────────────────────────────────────────────────
const formatRupiah = (value) => {
  if (value == null) return '—'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', minimumFractionDigits: 0,
  }).format(value)
}

const getHargaMinimum = (s) => {
  if (s.type === 'Layanan Langsung') {
    if (!s.base_price) return '—'
    return `${formatRupiah(s.base_price)} ${s.price_unit ?? ''}`
  }
  if (s.type === 'Layanan Paket') {
    const options = s.options ?? []
    if (!options.length) return '—'
    const min = Math.min(...options.map(o => o.base_price ?? Infinity))
    const minOption = options.find(o => o.base_price === min)
    if (!minOption) return '—'
    return `${formatRupiah(min)} ${minOption.price_unit ?? ''}`
  }
  return '—'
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
          placeholder="Cari nama layanan..."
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

              <!-- ── Tipe Layanan ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Tipe Layanan</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.tipeInputRef.focus()"
                >
                  <span
                    v-for="t in filter.tipe" :key="t"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ getTipeLabel(t) }}
                    <button type="button" @mousedown.prevent="removeTag('tipe', t)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="tipeInputRef"
                    v-model="tipeSearch"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showTipeDropdown = true"
                    @blur="onTipeBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showTipeDropdown && filteredTipe.length"
                    @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="t in filteredTipe" :key="t.value"
                      type="button"
                      @mousedown.prevent="selectTipe(t)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ t.label }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- ── Petugas ── -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Petugas</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.petugasInputRef.focus()"
                >
                  <span
                    v-for="p in filter.petugas" :key="p"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ p }}
                    <button type="button" @mousedown.prevent="removeTag('petugas', p)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="petugasInputRef"
                    v-model="petugasSearch"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showPetugasDropdown = true"
                    @blur="onPetugasBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showPetugasDropdown && filteredPetugas.length"
                    @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="p in filteredPetugas" :key="p"
                      type="button"
                      @mousedown.prevent="selectPetugas(p)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ p }}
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
                    {{ getStatusLabel(s) }}
                    <button type="button" @mousedown.prevent="removeTag('status', s)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="statusInputRef"
                    v-model="statusSearch"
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
        class="inline-flex shrink-0 items-center gap-1.5 h-7 rounded-lg bg-brand-500 px-3 text-xs font-medium text-white hover:bg-brand-600 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Layanan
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
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('name')">
                Nama Layanan
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tipe Layanan</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Petugas</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Harga Minimum</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Urutan</p>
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
              v-for="(s, idx) in paginatedItems"
              :key="s.id ?? idx"
              class="border-t border-gray-100 dark:border-gray-800"
            >
              <!-- Nama Layanan -->
              <td class="px-5 py-4 sm:px-6">
                <span class="block font-medium text-gray-800 text-theme-sm dark:text-white/90">
                  {{ s.name }}
                </span>
              </td>

              <!-- Tipe Layanan -->
              <td class="px-5 py-4 sm:px-6">
                <span
                  class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="s.type === 'Layanan Langsung'
                    ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                    : 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-400'"
                >
                  {{ s.type === 'Layanan Langsung' ? 'Langsung' : s.type === 'Layanan Paket' ? 'Paket' : (s.type || '—') }}
                </span>
              </td>

              <!-- Petugas -->
              <td class="px-5 py-4 sm:px-6 max-w-xs">
                <p class="text-gray-500 text-theme-sm dark:text-gray-400 line-clamp-2">
                  {{ Array.isArray(s.caregivers) ? s.caregivers.join(', ') : (s.caregivers || '—') }}
                </p>
              </td>

              <!-- Harga Minimum -->
              <td class="px-5 py-4 sm:px-6">
                <span class="text-gray-600 text-theme-sm dark:text-gray-300">
                  {{ getHargaMinimum(s) }}
                </span>
              </td>

              <!-- Urutan -->
              <td class="px-5 py-4 sm:px-6">
                <span class="text-gray-600 text-theme-sm dark:text-gray-300">
                  {{ s.order ?? '—' }}
                </span>
              </td>

              <!-- Status -->
              <td class="px-5 py-4 sm:px-6">
                <span :class="[
                  'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                  s.is_active
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                ]">
                  {{ s.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>

              <!-- Aksi -->
              <td class="px-5 py-4 sm:px-6">
                <button
                  @click="router.push(`/layanan/${s.id}`)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                  title="Lihat"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-if="paginatedItems.length === 0">
              <td colspan="7" class="px-5 py-10 text-center text-gray-400 text-theme-sm">
                {{ search || hasActiveFilter ? 'Tidak ada hasil yang cocok.' : 'Belum ada layanan.' }}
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

</template>