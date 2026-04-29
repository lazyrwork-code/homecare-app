<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import axios from 'axios'
import AppPagination from '@/components/ui/AppPagination.vue'

const emit = defineEmits(['view'])

// ── Constants ─────────────────────────────────────────────
const DAY_OPTIONS = [
  { value: 'senin',  label: 'Senin' },
  { value: 'selasa', label: 'Selasa' },
  { value: 'rabu',   label: 'Rabu' },
  { value: 'kamis',  label: 'Kamis' },
  { value: 'jumat',  label: 'Jumat' },
  { value: 'sabtu',  label: 'Sabtu' },
  { value: 'minggu', label: 'Minggu' },
]

const DAY_SHORT = {
  senin: 'Sen', selasa: 'Sel', rabu: 'Rab',
  kamis: 'Kam', jumat: 'Jum', sabtu: 'Sab', minggu: 'Min',
}

const DAY_LABEL = Object.fromEntries(DAY_OPTIONS.map(d => [d.value, d.label]))

const STATUS_OPTIONS = [
  { value: 'available',   label: 'Tersedia' },
  { value: 'unavailable', label: 'Tidak Tersedia' },
]

// ── State ─────────────────────────────────────────────────
const allItems    = ref([])
const loading     = ref(false)
const currentPage = ref(1)
const perPage     = ref(15)

// ── Search ────────────────────────────────────────────────
const search = ref('')

// ── Filter ────────────────────────────────────────────────
const showFilter = ref(false)
const filterRef  = ref(null)

const filter = ref({
  user_ids:     [],
  user_names:   [],
  profession:   [],
  day:          [],
  availability: [],
  region_id:    [],
})

const hasActiveFilter = computed(() =>
  filter.value.user_ids.length ||
  filter.value.profession.length ||
  filter.value.day.length ||
  filter.value.availability.length ||
  filter.value.region_id.length
)

const activeFilterCount = computed(() => {
  let c = 0
  if (filter.value.user_ids.length)        c++
  if (filter.value.profession.length)      c++
  if (filter.value.day.length)             c++
  if (filter.value.availability.length)    c++
  if (filter.value.region_id.length)       c++
  return c
})

const resetFilter = () => {
  filter.value = { user_ids: [], user_names: [], profession: [], day: [], availability: [], region_id: [] }
  caregiverSearch.value  = ''
  regionInput.value      = ''
  professionInput.value  = ''
  dayInput.value         = ''
  statusInput.value      = ''
}

const removeTag = (key, val) => {
  filter.value[key] = filter.value[key].filter(v => v !== val)
}

// ── Filter: Nama Caregiver (autocomplete multi-select) ────
const caregiverSearch       = ref('')
const caregiverOptions      = ref([])
const caregiverLoading      = ref(false)
const showCaregiverDropdown = ref(false)
let   caregiverDebounce     = null

const fetchCaregivers = async (q = '') => {
  caregiverLoading.value = true
  try {
    const res = await axios.get('/admin/caregivers', {
      params: { search: q, limit: 10 }
    })
    caregiverOptions.value = res.data?.data ?? []
  } catch (e) {
    caregiverOptions.value = []
  } finally {
    caregiverLoading.value = false
  }
}

const onCaregiverFocus = async () => {
  showCaregiverDropdown.value = true
  if (!caregiverOptions.value.length) await fetchCaregivers(caregiverSearch.value)
}

const onCaregiverInput = () => {
  showCaregiverDropdown.value = true
  clearTimeout(caregiverDebounce)
  caregiverDebounce = setTimeout(() => fetchCaregivers(caregiverSearch.value), 300)
}

const onCaregiverBlur = () => {
  setTimeout(() => { showCaregiverDropdown.value = false }, 200)
}

const selectCaregiver = (u) => {
  const key = u.user_id ?? u.id
  if (!filter.value.user_ids.includes(key)) {
    filter.value.user_ids.push(key)
    filter.value.user_names.push(u.name)
  }
  caregiverSearch.value = ''
}

const removeCaregiver = (id) => {
  const idx = filter.value.user_ids.indexOf(id)
  if (idx !== -1) {
    filter.value.user_ids.splice(idx, 1)
    filter.value.user_names.splice(idx, 1)
  }
}

// ── Filter: Profesi ───────────────────────────────────────
const professionOptions = [
  'Caregiver', 'Dokter', 'Perawat', 'Bidan', 'Fisioterapis', 'Terapis', 'Pendamping Lansia',
]

const professionInput        = ref('')
const showProfessionDropdown = ref(false)

const filteredProfessions = computed(() => {
  const q = professionInput.value.toLowerCase()
  return professionOptions.filter(p =>
    p.toLowerCase().includes(q) && !filter.value.profession.includes(p)
  )
})

const onProfessionBlur = () => {
  setTimeout(() => { showProfessionDropdown.value = false }, 200)
}

const selectProfession = (p) => {
  filter.value.profession.push(p)
  professionInput.value        = ''
  showProfessionDropdown.value = true
}

// ── Filter: Hari Aktif ────────────────────────────────────
const dayInput        = ref('')
const showDayDropdown = ref(false)

const filteredDays = computed(() => {
  const q = dayInput.value.toLowerCase()
  return DAY_OPTIONS.filter(d =>
    d.label.toLowerCase().includes(q) && !filter.value.day.includes(d.value)
  )
})

const onDayBlur = () => {
  setTimeout(() => { showDayDropdown.value = false }, 200)
}

const selectDay = (d) => {
  filter.value.day.push(d.value)
  dayInput.value        = ''
  showDayDropdown.value = true
}

// ── Filter: Status ────────────────────────────────────────
const statusInput        = ref('')
const showStatusDropdown = ref(false)

const filteredStatus = computed(() => {
  const q = statusInput.value.toLowerCase()
  return STATUS_OPTIONS.filter(s =>
    s.label.toLowerCase().includes(q) && !filter.value.availability.includes(s.value)
  )
})

const onStatusBlur = () => {
  setTimeout(() => { showStatusDropdown.value = false }, 200)
}

const selectStatus = (s) => {
  filter.value.availability.push(s.value)
  statusInput.value        = ''
  showStatusDropdown.value = true
}

// ── Filter: Wilayah ───────────────────────────────────────
const regionInput        = ref('')
const regionOptions      = ref([])
const showRegionDropdown = ref(false)

const fetchRegions = async () => {
  try {
    const res = await axios.get('/admin/regions')
    regionOptions.value = res.data?.data ?? res.data ?? []
  } catch {
    regionOptions.value = []
  }
}

const filteredRegions = computed(() => {
  const q = regionInput.value.toLowerCase()
  return regionOptions.value.filter(r =>
    r.name.toLowerCase().includes(q) && !filter.value.region_id.includes(r.id)
  )
})

const onRegionBlur = () => {
  setTimeout(() => { showRegionDropdown.value = false }, 200)
}

const selectRegion = (r) => {
  filter.value.region_id.push(r.id)
  regionInput.value        = ''
  showRegionDropdown.value = true
}

const getRegionName = (id) => regionOptions.value.find(r => r.id === id)?.name ?? id

// ── Fetch semua data ──────────────────────────────────────
const fetchData = async () => {
  loading.value = true
  try {
    const res = await axios.get('/admin/caregiver-schedules', {
      params: { per_page: 9999 }
    })
    const d = res.data?.data ?? {}
    allItems.value = d.data ?? []
  } catch (e) {
    console.error('Gagal memuat jadwal caregiver', e)
  } finally {
    loading.value = false
  }
}

// ── Filtered items (client-side) ──────────────────────────
const today = (() => {
  const days = ['minggu','senin','selasa','rabu','kamis','jumat','sabtu']
  return days[new Date().getDay()]
})()

const filteredItems = computed(() => {

  return allItems.value.filter(item => {
    
    // Filter caregiver
    if (filter.value.user_ids.length && !filter.value.user_ids.includes(item.id))
    return false
  
    // Search
    if (search.value) {
      const q = search.value.toLowerCase()
      if (!item.name?.toLowerCase().includes(q)) return false
    }

    // Filter profesi
    if (filter.value.profession.length && !filter.value.profession.includes(item.profession))
      return false

    // Filter hari aktif
    if (filter.value.day.length) {
      const hasDay = filter.value.day.some(d => item.active_days?.includes(d))
      if (!hasDay) return false
    }

    // Filter availability
    if (filter.value.availability.length === 1) {
      const isAvailable = item.is_available
      if (filter.value.availability[0] === 'available' && !isAvailable) return false
      if (filter.value.availability[0] === 'unavailable' && isAvailable) return false
    }

    // Filter wilayah
    if (filter.value.region_id.length) {
      const itemRegions = item.regions?.map(r => r.id) ?? []
      const hasRegion = filter.value.region_id.some(id => itemRegions.includes(id))
      if (!hasRegion) return false
    }

    return true
  })
})

// ── Pagination client-side ────────────────────────────────
const total      = computed(() => filteredItems.value.length)
const totalPages = computed(() => Math.max(1, Math.ceil(total.value / perPage.value)))
const rangeStart = computed(() => total.value === 0 ? 0 : (currentPage.value - 1) * perPage.value + 1)
const rangeEnd   = computed(() => Math.min(currentPage.value * perPage.value, total.value))

const paginatedItems = computed(() => {
  const start = (currentPage.value - 1) * perPage.value
  return filteredItems.value.slice(start, start + perPage.value)
})

const visiblePages = computed(() => {
  const pages = []
  const delta = 2
  for (let i = Math.max(1, currentPage.value - delta); i <= Math.min(totalPages.value, currentPage.value + delta); i++) {
    pages.push(i)
  }
  return pages
})

watch([search, filter], () => { currentPage.value = 1 }, { deep: true })

// ── Helpers ───────────────────────────────────────────────
const formatShifts = (shifts) => {
  if (!shifts?.length) return null
  return shifts.map(s => `${s.start_time.slice(0,5)}–${s.end_time.slice(0,5)}`)
}

const formatActiveDays = (days) => {
  if (!days?.length) return []
  return days.map(d => DAY_SHORT[d] ?? d)
}

// ── Click outside ─────────────────────────────────────────
const onClickOutside = (e) => {
  if (filterRef.value && !filterRef.value.contains(e.target)) {
    const dropdowns = document.querySelectorAll('[data-filter-dropdown]')
    for (const el of dropdowns) {
      if (el.contains(e.target)) return
    }
    showFilter.value = false
  }
}

// ── Lifecycle ─────────────────────────────────────────────
onMounted(() => {
  fetchData()
  fetchRegions()
  document.addEventListener('mousedown', onClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('mousedown', onClickOutside)
})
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
        <option :value="10">10</option>
        <option :value="15">15</option>
        <option :value="25">25</option>
        <option :value="50">50</option>
      </select>
      <span>data</span>
    </div>

    <!-- Kanan: Search + Filter -->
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
          placeholder="Cari nama caregiver..."
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        />
      </div>

      <!-- Filter -->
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
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Filter</span>
              <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset</button>
            </div>

            <div class="px-4 py-3 flex flex-col gap-4 max-h-[70vh] overflow-y-auto">

              <!-- Nama Caregiver -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Nama Caregiver</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.caregiverInputRef.focus()"
                >
                  <span
                    v-for="(id, i) in filter.user_ids" :key="id"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ filter.user_names[i] }}
                    <button type="button" @mousedown.prevent="removeCaregiver(id)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="caregiverInputRef"
                    v-model="caregiverSearch"
                    type="text"
                    placeholder="Cari nama caregiver..."
                    autocomplete="off"
                    @input="onCaregiverInput"
                    @focus="onCaregiverFocus"
                    @blur="onCaregiverBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showCaregiverDropdown && (caregiverOptions.length || caregiverLoading)"
                    @mousedown.prevent
                    data-filter-dropdown
                    class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <div v-if="caregiverLoading" class="flex items-center justify-center gap-1.5 px-3 py-2.5 text-xs text-gray-400">
                      <svg class="animate-spin h-3.5 w-3.5 text-brand-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                      </svg>
                      Memuat...
                    </div>
                    <template v-else>
                      <button
                        v-for="u in caregiverOptions" :key="u.id"
                        type="button"
                        @mousedown.prevent="selectCaregiver(u)"
                        :class="filter.user_ids.includes(u.id)
                          ? 'bg-brand-50 dark:bg-brand-500/10'
                          : 'hover:bg-gray-50 dark:hover:bg-gray-800'"
                        class="flex w-full items-center gap-2 px-3 py-2 text-xs text-gray-700 dark:text-gray-300"
                      >
                        <div class="w-5 h-5 rounded-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 dark:text-brand-400 font-semibold text-[10px] shrink-0">
                          {{ u.name?.charAt(0).toUpperCase() }}
                        </div>
                        <span class="flex-1 truncate text-left">{{ u.name }}</span>
                        <svg v-if="filter.user_ids.includes(u.id)" class="h-3.5 w-3.5 text-brand-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                      </button>
                    </template>
                  </div>
                </div>
              </div>

              <!-- Profesi -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Profesi</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.profesiInputRef.focus()"
                >
                  <span
                    v-for="p in filter.profession" :key="p"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ p }}
                    <button type="button" @mousedown.prevent="removeTag('profession', p)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="profesiInputRef"
                    v-model="professionInput"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showProfessionDropdown = true"
                    @blur="onProfessionBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showProfessionDropdown && filteredProfessions.length"
                    @mousedown.prevent
                    data-filter-dropdown
                    class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="p in filteredProfessions" :key="p"
                      type="button"
                      @mousedown.prevent="selectProfession(p)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ p }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- Hari Aktif -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Hari Aktif</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.hariInputRef.focus()"
                >
                  <span
                    v-for="d in filter.day" :key="d"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ DAY_LABEL[d] }}
                    <button type="button" @mousedown.prevent="removeTag('day', d)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="hariInputRef"
                    v-model="dayInput"
                    type="text"
                    placeholder="Cari..."
                    autocomplete="off"
                    @focus="showDayDropdown = true"
                    @blur="onDayBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showDayDropdown && filteredDays.length"
                    @mousedown.prevent
                    data-filter-dropdown
                    class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="d in filteredDays" :key="d.value"
                      type="button"
                      @mousedown.prevent="selectDay(d)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ d.label }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- Status Saat Ini -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Status Saat Ini</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.statusInputRef.focus()"
                >
                  <span
                    v-for="s in filter.availability" :key="s"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ STATUS_OPTIONS.find(o => o.value === s)?.label }}
                    <button type="button" @mousedown.prevent="removeTag('availability', s)" class="hover:text-error-500">✕</button>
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
                    data-filter-dropdown
                    class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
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

              <!-- Wilayah -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Wilayah</label>
                <div
                  class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="$refs.wilayahInputRef.focus()"
                >
                  <span
                    v-for="id in filter.region_id" :key="id"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ getRegionName(id) }}
                    <button type="button" @mousedown.prevent="removeTag('region_id', id)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="wilayahInputRef"
                    v-model="regionInput"
                    type="text"
                    placeholder="Cari wilayah..."
                    autocomplete="off"
                    @focus="showRegionDropdown = true"
                    @blur="onRegionBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                </div>
                <div class="relative">
                  <div
                    v-if="showRegionDropdown && filteredRegions.length"
                    @mousedown.prevent
                    data-filter-dropdown
                    class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
                  >
                    <button
                      v-for="r in filteredRegions" :key="r.id"
                      type="button"
                      @mousedown.prevent="selectRegion(r)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                      {{ r.name }}
                    </button>
                  </div>
                </div>
              </div>

            </div>
          </div>
        </Transition>
      </div>
    </div>
  </div>

  <!-- Tabel -->
  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama Pengguna</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Profesi</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                {{ filter.day.length === 1 ? `Hari Aktif (${DAY_LABEL[filter.day[0]]})` : 'Hari Aktif' }}
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                {{ filter.day.length === 1 ? `Shift (${DAY_LABEL[filter.day[0]]})` : 'Shift Hari Ini' }}
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Kecamatan</p>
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
              v-for="(item, idx) in paginatedItems"
              :key="item.id ?? idx"
              class="border-t border-gray-100 dark:border-gray-800"
            >
              <!-- Nama Pengguna -->
              <td class="px-5 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                  <img
                    v-if="item.photo_profile"
                    :src="item.photo_profile"
                    class="w-8 h-8 rounded-full object-cover shrink-0"
                  />
                  <span class="font-medium text-gray-800 text-theme-sm dark:text-white/90 truncate">{{ item.name }}</span>
                </div>
              </td>

              <!-- Profesi -->
              <td class="px-5 py-4 sm:px-6">
                <span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ item.profession ?? '—' }}</span>
              </td>

              <!-- Hari Aktif -->
              <td class="px-5 py-4 sm:px-6">
                <template v-if="item.active_days?.length">
                  <span class="text-gray-700 dark:text-gray-300 text-theme-sm">
                    {{ formatActiveDays(item.active_days).slice(0, 3).join(', ') }}
                  </span>
                  <span v-if="item.active_days.length > 3" class="text-brand-500 text-xs font-medium ml-1">
                    +{{ item.active_days.length - 3 }}
                  </span>
                </template>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Shift -->
              <td class="px-5 py-4 sm:px-6">
                <template v-if="item.shifts_for_day?.length">
                  <span class="text-gray-700 dark:text-gray-300 text-theme-sm">
                    {{ formatShifts(item.shifts_for_day).slice(0, 2).join(', ') }}
                  </span>
                  <span v-if="item.shifts_for_day.length > 2" class="text-brand-500 text-xs font-medium ml-1">
                    +{{ item.shifts_for_day.length - 2 }}
                  </span>
                </template>
                <span v-else class="text-gray-400">—</span>
              </td>

              <!-- Status -->
              <td class="px-5 py-4 sm:px-6">
                <span
                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="item.is_available
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'"
                >
                  <span
                    class="w-1.5 h-1.5 rounded-full shrink-0"
                    :class="item.is_available ? 'bg-success-500' : 'bg-gray-400'"
                  ></span>
                  {{ item.status }}
                </span>
              </td>

              <!-- Kecamatan -->
              <td class="px-5 py-4 sm:px-6">
                <span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ item.district ?? '—' }}</span>
              </td>

              <!-- Aksi -->
              <td class="px-5 py-4 sm:px-6">
                <button
                  @click="$emit('view', item)"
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
            <tr v-if="!paginatedItems.length">
              <td colspan="7" class="px-5 py-10 text-center text-gray-400 text-theme-sm">
                {{ search || hasActiveFilter ? 'Tidak ada hasil yang cocok.' : 'Belum ada data jadwal caregiver.' }}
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
      :total="total"
      :visible-pages="visiblePages"
      @go="currentPage = $event"
      @update:per-page="perPage = $event; currentPage = 1"
    />
  </div>
</template>