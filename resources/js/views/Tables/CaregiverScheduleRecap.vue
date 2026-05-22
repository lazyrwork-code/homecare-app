<script setup>
import { ref, onMounted, onUnmounted, computed, watch } from 'vue'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import { useRouter } from 'vue-router'
const router = useRouter()

// ── Data ──────────────────────────────────────────────────
const loading   = ref(false)
const error     = ref('')
const caregiver = ref({})

// ── Filter ────────────────────────────────────────────────
const showFilter  = ref(false)
const filterRef   = ref(null)

const filter = ref({
  start_time: '06:00',
  end_time:   '23:59',
  profession: [],
  region_id:  [],
})

const regionOptions      = ref([])
const regionInput        = ref('')
const showRegionDropdown = ref(false)

const professionOptions = [
  'Caregiver', 'Dokter', 'Perawat', 'Bidan', 'Fisioterapis', 'Terapis', 'Pendamping Lansia',
]

const hasActiveFilter = computed(() =>
  filter.value.start_time || filter.value.end_time ||
  filter.value.profession.length > 0 || filter.value.region_id.length > 0
)

const activeFilterCount = computed(() => {
  let count = 0
  if (filter.value.start_time || filter.value.end_time) count++
  if (filter.value.profession.length) count++
  if (filter.value.region_id.length) count++
  return count
})

const resetFilter = () => {
  filter.value = { start_time: '', end_time: '', profession: [], region_id: [] }
  regionInput.value = ''
}

const toggleProfession = (p) => {
  const idx = filter.value.profession.indexOf(p)
  if (idx === -1) filter.value.profession.push(p)
  else filter.value.profession.splice(idx, 1)
}

const removeTag = (key, val) => {
  filter.value[key] = filter.value[key].filter(v => v !== val)
}

const onClickOutside = (e) => {
  if (filterRef.value && !filterRef.value.contains(e.target)) {
    showFilter.value = false
  }
}

onMounted(() => {
  fetchCaregiver()
  fetchRegions()
  document.addEventListener('mousedown', onClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('mousedown', onClickOutside)
})

// ── Days & Slots ──────────────────────────────────────────
const DAY_LABELS = {
  senin:   'Senin',
  selasa:  'Selasa',
  rabu:    'Rabu',
  kamis:   'Kamis',
  jumat:   'Jumat',
  sabtu:   'Sabtu',
  minggu:  'Minggu',
}

const DAYS = Object.keys(DAY_LABELS)

const slots = computed(() => {
  const firstDay = caregiver.value[DAYS.find(d => caregiver.value[d])]
  if (!firstDay) return []
  return Object.keys(firstDay)
})

// ── Fetch ─────────────────────────────────────────────────
const fetchCaregiver = async () => {
  loading.value = true
  error.value   = ''
  try {
    const params = {}
    if (filter.value.start_time)        params.start_time = filter.value.start_time
    if (filter.value.end_time)          params.end_time   = filter.value.end_time
    if (filter.value.profession.length) params.profession = filter.value.profession
    if (filter.value.region_id.length)  params.region_id  = filter.value.region_id

    const res       = await axios.get('/admin/caregiver-schedules/recap', { params })
    caregiver.value = res.data?.data ?? {}
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat rekap jadwal.'
  } finally {
    loading.value = false
  }
}

// ── Regions ───────────────────────────────────────────────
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

// ── Popup ─────────────────────────────────────────────────
const popup     = ref({ show: false, day: '', slot: '', data: null })
const popupPage = ref(1)
const PER_PAGE  = 3

const popupCaregivers = computed(() => popup.value.data?.caregivers ?? [])
const popupTotal      = computed(() => popupCaregivers.value.length)
const popupTotalPages = computed(() => Math.ceil(popupTotal.value / PER_PAGE))
const popupPaginated  = computed(() => {
  const start = (popupPage.value - 1) * PER_PAGE
  return popupCaregivers.value.slice(start, start + PER_PAGE)
})

const popupVisiblePages = computed(() => {
  const total   = popupTotalPages.value
  const current = popupPage.value
  const pages   = []

  if (total <= 5) {
    for (let i = 1; i <= total; i++) pages.push(i)
    return pages
  }

  pages.push(1)
  if (current > 3) pages.push('...')
  for (let i = Math.max(2, current - 1); i <= Math.min(total - 1, current + 1); i++) {
    pages.push(i)
  }
  if (current < total - 2) pages.push('...')
  pages.push(total)

  return pages
})

const openPopup = (day, slot, data) => {
  if (!data || data.count === 0) return
  popupPage.value = 1
  popup.value     = { show: true, day, slot, data }
}

const closePopup = () => { popup.value.show = false }

// ── Helpers ───────────────────────────────────────────────
const cellBgClass = (status) => ({
  available: 'bg-success-50 hover:bg-success-100 dark:bg-success-500/10 dark:hover:bg-success-500/20 cursor-pointer',
  limited:   'bg-warning-50 hover:bg-warning-100 dark:bg-warning-500/10 dark:hover:bg-warning-500/20 cursor-pointer',
  empty:     'bg-error-50 dark:bg-error-500/10',
}[status] ?? 'bg-gray-50 dark:bg-gray-800')

const countClass = (status) => ({
  available: 'text-success-700 dark:text-success-400',
  limited:   'text-warning-700 dark:text-warning-400',
  empty:     'text-error-600 dark:text-error-400',
}[status] ?? 'text-gray-400')

const formatSlotRange = (slot) => {
  if (!slot) return slot
  if (slot.includes('-') || slot.includes('–')) return slot
  const [h, m] = slot.split(':').map(Number)
  const endH = (h + 1) % 24
  const pad = (n) => String(n).padStart(2, '0')
  return `${pad(h)}:${pad(m)} - ${pad(endH)}:${pad(m)}`
}

// ── Show/Hide ─────────────────────────────────────────────
const hiddenSlots = ref(new Set())
const hiddenDays  = ref(new Set())

const visibleSlots = computed(() => slots.value.filter(s => !hiddenSlots.value.has(s)))
const visibleDays  = computed(() => DAYS.filter(d => !hiddenDays.value.has(d)))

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

// ── Watcher ───────────────────────────────────────────────
watch(filter, () => {
  fetchCaregiver()
}, { deep: true })
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      pageTitle="Jadwal Caregiver"
      parent="Jadwal Caregiver"
      currentPageTitle="Rekap Jadwal"
    />

    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Rekap Jadwal">

        <!-- Legend di header (tengah) -->
        <template #headerExtra>
          <div class="flex flex-1 items-center justify-between gap-4">

            <!-- Spacer kiri (sama lebar dengan filter button) -->
            <div class="w-[72px]"></div>

            <!-- Legend (tengah) -->
            <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-success-500 inline-block"></span>
                Tersedia
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-warning-400 inline-block"></span>
                Terbatas
              </div>
              <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-error-400 inline-block"></span>
                Kosong
              </div>
            </div>

            <!-- Filter Button -->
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
                  class="absolute right-0 top-full z-50 mt-2 w-80 rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
                >
                  <!-- Header -->
                  <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Filter</span>
                    <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset</button>
                  </div>

                  <div class="px-4 py-3 flex flex-col gap-4 max-h-[70vh] overflow-y-auto">

                    <!-- Rentang Jam -->
                    <div>
                      <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Rentang Jam</label>
                      <div class="flex items-center gap-2">
                        <input
                          v-model="filter.start_time"
                          type="time"
                          class="flex-1 h-8 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                        />
                        <span class="text-xs text-gray-400">–</span>
                        <input
                          v-model="filter.end_time"
                          type="time"
                          class="flex-1 h-8 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                        />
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
                          class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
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
                          placeholder="Cari..."
                          autocomplete="off"
                          @focus="showRegionDropdown = true"
                          @blur="onRegionBlur"
                          class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                        />
                      </div>
                      <div
                        v-if="showRegionDropdown && filteredRegions.length"
                        @mousedown.prevent
                        class="mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto"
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
              </Transition>
            </div>

          </div>
        </template>

        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-16">
          <svg class="animate-spin h-7 w-7 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
          </svg>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
          {{ error }}
        </div>

        <!-- Grid -->
        <div v-else class="overflow-x-auto custom-scrollbar">
          <table class="min-w-full border-collapse text-xs">
            <thead>
              <tr>
                <th class="sticky left-0 z-10 bg-white dark:bg-gray-900 w-24 px-3 py-2.5 text-left font-medium text-gray-500 dark:text-gray-400 border-b border-r border-gray-200 dark:border-gray-700">
                  Jam
                </th>
                <th
                  v-for="day in visibleDays" :key="day"
                  class="px-3 py-2.5 text-center font-medium text-gray-500 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700 min-w-[90px]"
                >
                  {{ DAY_LABELS[day] }}
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="slot in visibleSlots" :key="slot" class="border-b border-gray-100 dark:border-gray-800">
                <td class="sticky left-0 z-10 bg-white dark:bg-gray-900 px-3 py-2 font-medium text-gray-600 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700 whitespace-nowrap">
                  {{ formatSlotRange(slot) }}
                </td>
                <td
                  v-for="day in visibleDays" :key="day"
                  class="px-2 py-2 text-center transition"
                  :class="cellBgClass(caregiver[day]?.[slot]?.status)"
                  @click="openPopup(day, slot, caregiver[day]?.[slot])"
                >
                  <div v-if="caregiver[day]?.[slot]">
                    <span :class="['font-semibold text-xs', countClass(caregiver[day][slot].status)]">
                      {{ caregiver[day][slot].count }}
                    </span>
                  </div>
                  <span v-else class="text-gray-300">—</span>
                </td>
              </tr>

              <tr v-if="!visibleSlots.length">
                <td :colspan="visibleDays.length + 1" class="py-10 text-center text-gray-400">
                  Tidak ada data jadwal.
                </td>
              </tr>
            </tbody>
          </table>
        </div>

      </ComponentCard>
    </div>

    <!-- Popup Detail -->
    <Teleport to="body">
      <div v-if="popup.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closePopup" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[80vh]">

          <!-- Header -->
          <div class="px-6 pt-5 pb-4 shrink-0">
            <div class="flex items-start justify-between gap-3">
              <div>
                <h3 class="text-xl font-bold text-gray-800 dark:text-white/90">Ketersediaan Jadwal</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                  {{ DAY_LABELS[popup.day] }} : {{ formatSlotRange(popup.data?.slot) }}
                </p>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                  Total tersedia : {{ popupTotal }} orang
                </p>
              </div>
              <button
                @click="closePopup"
                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition shrink-0"
              >
                <svg class="fill-current" width="14" height="14" viewBox="0 0 24 24">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
                </svg>
              </button>
            </div>
          </div>

          <!-- Tabel -->
          <div class="overflow-y-auto flex-1 px-6">
            <table class="min-w-full border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden text-sm">
              <thead>
                <tr class="bg-gray-50 dark:bg-gray-800">
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 border-b border-r border-gray-200 dark:border-gray-700">Nama Pengguna</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 border-b border-r border-gray-200 dark:border-gray-700">Profesi</th>
                  <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 border-b border-gray-200 dark:border-gray-700">Kecamatan</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr
                  v-for="c in popupPaginated" :key="c.id"
                  @click="router.push(`/jadwal-caregiver/${c.id}`); closePopup()"
                  class="hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition"
                >
                  <td class="px-4 py-3 text-sm text-gray-800 dark:text-white/90 border-r border-gray-200 dark:border-gray-700">{{ c.name }}</td>
                  <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 border-r border-gray-200 dark:border-gray-700">{{ c.profession || '—' }}</td>
                  <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ c.region || '—' }}</td>
                </tr>
                <tr v-if="popupPaginated.length === 0">
                  <td colspan="3" class="px-4 py-8 text-center text-sm text-gray-400">Tidak ada data.</td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <div class="px-6 py-4 flex items-center justify-center gap-1 shrink-0">
            <button
              @click="popupPage--"
              :disabled="popupPage === 1"
              class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-300 text-gray-500 disabled:opacity-40 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
              </svg>
            </button>

            <template v-for="p in popupVisiblePages" :key="p">
              <span v-if="p === '...'" class="inline-flex items-center justify-center w-8 h-8 text-sm text-gray-400">...</span>
              <button
                v-else
                @click="popupPage = p"
                :class="popupPage === p
                  ? 'bg-brand-50 text-brand-600 border-brand-300 dark:bg-brand-500/10 dark:border-brand-600 dark:text-brand-400'
                  : 'border-gray-300 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400'"
                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border text-sm transition"
              >
                {{ p }}
              </button>
            </template>

            <button
              @click="popupPage++"
              :disabled="popupPage === popupTotalPages"
              class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-300 text-gray-500 disabled:opacity-40 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>