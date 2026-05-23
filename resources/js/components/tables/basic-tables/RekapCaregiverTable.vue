<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'

const emit = defineEmits(['view'])

const allItems = ref([])
const loading  = ref(false)

const fetchData = async () => {
  loading.value = true
  try {
    const res = await axios.get('/admin/layanan/rekap-caregiver')
    allItems.value = res.data?.data ?? []
  } catch (e) {
    console.error('Gagal load rekap caregiver', e)
  } finally {
    loading.value = false
  }
}

onMounted(() => { fetchData(); document.addEventListener('click', onClickOutside) })
onUnmounted(() => { document.removeEventListener('click', onClickOutside) })

// ── Filter ────────────────────────────────────────────────
const profesiOptions = ['Caregiver', 'Dokter', 'Perawat', 'Fisioterapis', 'Bidan', 'Terapis']
const showFilter     = ref(false)
const filterRef      = ref(null)
const filter         = ref({ profesi: [] })
const showProfesiDropdown = ref(false)
const profesiSearch       = ref('')

const filteredProfesiOptions = computed(() => {
  const q = profesiSearch.value.toLowerCase()
  return profesiOptions.filter(p => p.toLowerCase().includes(q) && !filter.value.profesi.includes(p))
})

// ✅ FIX: focus + buka dropdown sekaligus
const openProfesiDropdown = () => {
  showProfesiDropdown.value = true
  profesiInputRef.value?.focus()
}

const profesiInputRef = ref(null)
const onProfesiBlur = () => setTimeout(() => { showProfesiDropdown.value = false }, 200)
const selectProfesi = (p) => {
  if (!filter.value.profesi.includes(p)) filter.value.profesi.push(p)
  profesiSearch.value = ''
  showProfesiDropdown.value = true
}
const removeTag         = (val) => { filter.value.profesi = filter.value.profesi.filter(v => v !== val) }
const hasActiveFilter   = computed(() => filter.value.profesi.length > 0)
const activeFilterCount = computed(() => filter.value.profesi.length > 0 ? 1 : 0)
const resetFilter       = () => { filter.value = { profesi: [] } }
const onClickOutside    = (e) => { if (filterRef.value && !filterRef.value.contains(e.target)) showFilter.value = false }

const filteredItems = computed(() => allItems.value.filter(item => {
  if (search.value && !(item.name || '').toLowerCase().includes(search.value.toLowerCase())) return false
  if (filter.value.profesi.length && !filter.value.profesi.includes(item.profession)) return false
  return true
}))

const {
  search, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(filteredItems, ['name'])

watch(filter, () => { currentPage.value = 1 }, { deep: true })
</script>

<template>
  <!-- Toolbar -->
  <div class="flex flex-wrap items-center justify-between px-5 py-3 sm:px-6 gap-3">
    <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 shrink-0">
      <span>Tampilkan</span>
      <select :value="perPage" @change="perPage = Number($event.target.value); currentPage = 1"
        class="h-7 rounded-lg border border-gray-300 bg-transparent px-2 text-sm text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
        <option :value="5">5</option><option :value="10">10</option>
        <option :value="25">25</option><option :value="50">50</option>
      </select>
      <span>data</span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <!-- Search -->
      <div class="relative w-full sm:w-64">
        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
          </svg>
        </span>
        <input v-model="search" type="text" maxlength="250" placeholder="Cari berdasarkan nama..."
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"/>
      </div>

      <!-- Filter -->
      <div class="relative" ref="filterRef">
        <button @click="showFilter = !showFilter"
          :class="hasActiveFilter ? 'bg-brand-50 border-brand-300 text-brand-600 dark:bg-brand-500/10 dark:border-brand-600 dark:text-brand-400' : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-400'"
          class="inline-flex items-center gap-1.5 h-7 rounded-lg border px-2.5 text-xs font-medium transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M7 8h10M10 12h4"/>
          </svg>
          Filter
          <span v-if="activeFilterCount > 0" class="ml-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-brand-500 text-[10px] font-bold text-white">{{ activeFilterCount }}</span>
        </button>

        <Transition enter-active-class="transition ease-out duration-150" enter-from-class="opacity-0 translate-y-1" enter-to-class="opacity-100 translate-y-0" leave-active-class="transition ease-in duration-100" leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 translate-y-1">
          <div v-if="showFilter" class="absolute right-0 top-full z-50 mt-2 w-72 rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Filter</span>
              <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset</button>
            </div>
            <div class="px-4 py-3 flex flex-col gap-4">
              <!-- ✅ FIX: hapus max-h + overflow-y-auto agar dropdown tidak ter-clip -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Profesi</label>
                <!-- ✅ FIX: @click memanggil openProfesiDropdown() bukan $refs langsung -->
                <div class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="openProfesiDropdown">
                  <span v-for="p in filter.profesi" :key="p" class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center">
                    {{ p }}
                    <button type="button" @mousedown.prevent="removeTag(p)" class="hover:text-error-500">✕</button>
                  </span>
                  <!-- ✅ FIX: gunakan ref reactive bukan $refs string -->
                  <input ref="profesiInputRef" v-model="profesiSearch" type="text" placeholder="Cari..." autocomplete="off"
                    @focus="showProfesiDropdown = true" @blur="onProfesiBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"/>
                </div>
                <!-- ✅ FIX: posisi relative di sini agar dropdown tidak ter-clip oleh overflow -->
                <div class="relative">
                  <div v-if="showProfesiDropdown && filteredProfesiOptions.length" @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto">
                    <button v-for="p in filteredProfesiOptions" :key="p" type="button" @mousedown.prevent="selectProfesi(p)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">{{ p }}</button>
                  </div>
                </div>
              </div>
            </div>
            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
              <span class="text-xs text-gray-400">{{ activeFilterCount }} filter aktif</span>
              <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset semua</button>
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
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('name')">Nama</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Profesi</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Total Layanan</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aktif</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nonaktif</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          <tr v-if="loading">
            <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-400">
              <div class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-5 w-5 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Memuat data...
              </div>
            </td>
          </tr>
          <template v-else>
            <tr v-for="(item, idx) in paginatedItems" :key="item.id ?? idx" class="border-t border-gray-100 dark:border-gray-800">
              <td class="px-5 py-4 sm:px-6"><span class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ item.name }}</span></td>
              <td class="px-5 py-4 sm:px-6"><span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ item.profession ?? '—' }}</span></td>
              <td class="px-5 py-4 sm:px-6"><span class="text-gray-600 text-theme-sm dark:text-gray-300">{{ item.total_layanan ?? 0 }}</span></td>
              <td class="px-5 py-4 sm:px-6">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500">{{ item.aktif ?? 0 }}</span>
              </td>
              <td class="px-5 py-4 sm:px-6">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400">{{ item.nonaktif ?? 0 }}</span>
              </td>
              <td class="px-5 py-4 sm:px-6">
                <button @click="$emit('view', item)" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition" title="Lihat">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </button>
              </td>
            </tr>
            <tr v-if="paginatedItems.length === 0">
              <td colspan="6" class="px-5 py-10 text-center text-gray-400 text-theme-sm">{{ search || hasActiveFilter ? 'Tidak ada hasil yang cocok.' : 'Belum ada data.' }}</td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <AppPagination :current-page="currentPage" :per-page="perPage" :total-pages="totalPages" :range-start="rangeStart" :range-end="rangeEnd" :total="filteredItems.length" :visible-pages="visiblePages" @go="currentPage = $event" @update:per-page="perPage = $event"/>
  </div>
</template>