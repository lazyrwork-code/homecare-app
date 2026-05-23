<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'

const emit  = defineEmits(['edit', 'view-paket'])
const route = useRoute()

const caregiver = ref(null)
const allItems  = ref([])
const loading   = ref(false)

const fetchData = async () => {
  loading.value = true
  try {
    const res   = await axios.get(`/admin/layanan/rekap-caregiver/${route.params.id}`)
    const data  = res.data?.data ?? {}
    caregiver.value = data.caregiver ?? null
    allItems.value  = data.services  ?? []
  } catch (e) {
    console.error('Gagal load detail rekap caregiver', e)
  } finally {
    loading.value = false
  }
}

onMounted(() => { fetchData(); document.addEventListener('click', onClickOutside) })
onUnmounted(() => { document.removeEventListener('click', onClickOutside) })

// ── Filter ────────────────────────────────────────────────
const tipeOptions   = [{ value: 'Layanan Langsung', label: 'Langsung' }, { value: 'Layanan Paket', label: 'Paket' }]
const statusOptions = [{ value: 1, label: 'Aktif' }, { value: 0, label: 'Nonaktif' }]

const showFilter         = ref(false)
const filterRef          = ref(null)
const filter             = ref({ tipe: [], status: [] })
const showTipeDropdown   = ref(false)
const showStatusDropdown = ref(false)
const tipeSearch         = ref('')
const statusSearch       = ref('')

// ✅ FIX: gunakan ref reactive untuk input refs
const tipeInputRef   = ref(null)
const statusInputRef = ref(null)

const filteredTipeOptions   = computed(() => tipeOptions.filter(t => t.label.toLowerCase().includes(tipeSearch.value.toLowerCase()) && !filter.value.tipe.includes(t.value)))
const filteredStatusOptions = computed(() => statusOptions.filter(s => s.label.toLowerCase().includes(statusSearch.value.toLowerCase()) && !filter.value.status.includes(s.value)))

// ✅ FIX: fungsi open yang set dropdown true + focus input
const openTipeDropdown   = () => { showTipeDropdown.value = true; tipeInputRef.value?.focus() }
const openStatusDropdown = () => { showStatusDropdown.value = true; statusInputRef.value?.focus() }

const onTipeBlur   = () => setTimeout(() => { showTipeDropdown.value   = false }, 200)
const onStatusBlur = () => setTimeout(() => { showStatusDropdown.value = false }, 200)
const selectTipe   = (t) => { if (!filter.value.tipe.includes(t.value)) filter.value.tipe.push(t.value); tipeSearch.value = ''; showTipeDropdown.value = true }
const selectStatus = (s) => { if (!filter.value.status.includes(s.value)) filter.value.status.push(s.value); statusSearch.value = ''; showStatusDropdown.value = true }
const removeTag    = (key, val) => { filter.value[key] = filter.value[key].filter(v => v !== val) }

const getTipeLabel      = (v) => tipeOptions.find(t => t.value === v)?.label ?? v
const getStatusLabel    = (v) => statusOptions.find(s => s.value === v)?.label ?? v
const hasActiveFilter   = computed(() => Object.values(filter.value).some(v => v.length > 0))
const activeFilterCount = computed(() => Object.values(filter.value).filter(v => v.length > 0).length)
const resetFilter       = () => { filter.value = { tipe: [], status: [] } }
const onClickOutside    = (e) => { if (filterRef.value && !filterRef.value.contains(e.target)) showFilter.value = false }

const formatRupiah = (v) => v == null ? '—' : new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)

const getDetail = (item) => {
  if (item.type === 'Layanan Langsung') return item.custom_price ? `${formatRupiah(item.custom_price)} ${item.price_unit ?? ''}` : '—'
  if (item.type === 'Layanan Paket') return `${item.total_paket_aktif ?? 0}/${item.total_paket ?? 0} Paket Aktif`
  return '—'
}

const filteredItems = computed(() => allItems.value.filter(item => {
  if (search.value && !(item.name || '').toLowerCase().includes(search.value.toLowerCase())) return false
  if (filter.value.tipe.length && !filter.value.tipe.includes(item.type)) return false
  if (filter.value.status.length && !filter.value.status.includes(item.is_active ? 1 : 0)) return false
  return true
}))

const {
  search, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(filteredItems, ['name'])

watch(filter, () => { currentPage.value = 1 }, { deep: true })
</script>

<template>
  <!-- Info Caregiver -->
  <div v-if="caregiver" class="px-5 py-3 sm:px-6 border-b border-gray-100 dark:border-gray-800">
    <p class="text-base font-semibold text-gray-800 dark:text-white">{{ caregiver.name }}</p>
    <p class="text-sm text-gray-400 mt-0.5">Profesi : {{ caregiver.profession ?? '—' }}</p>
  </div>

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
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/></svg>
        </span>
        <input v-model="search" type="text" maxlength="250" placeholder="Cari berdasarkan layanan..."
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"/>
      </div>
      <!-- Filter -->
      <div class="relative" ref="filterRef">
        <button @click="showFilter = !showFilter"
          :class="hasActiveFilter ? 'bg-brand-50 border-brand-300 text-brand-600 dark:bg-brand-500/10 dark:border-brand-600 dark:text-brand-400' : 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-400'"
          class="inline-flex items-center gap-1.5 h-7 rounded-lg border px-2.5 text-xs font-medium transition">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h18M7 8h10M10 12h4"/></svg>
          Filter
          <span v-if="activeFilterCount > 0" class="ml-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-brand-500 text-[10px] font-bold text-white">{{ activeFilterCount }}</span>
        </button>
        <Transition enter-active-class="transition ease-out duration-150" enter-from-class="opacity-0 translate-y-1" enter-to-class="opacity-100 translate-y-0" leave-active-class="transition ease-in duration-100" leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 translate-y-1">
          <div v-if="showFilter" class="absolute right-0 top-full z-50 mt-2 w-72 rounded-xl border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Filter</span>
              <button @click="resetFilter" class="text-xs text-gray-400 hover:text-error-500 transition">Reset</button>
            </div>
            <!-- ✅ FIX: hapus max-h-[70vh] overflow-y-auto agar dropdown tidak ter-clip -->
            <div class="px-4 py-3 flex flex-col gap-4">
              <!-- Tipe -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Tipe</label>
                <!-- ✅ FIX: @click → openTipeDropdown -->
                <div class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="openTipeDropdown">
                  <span v-for="t in filter.tipe" :key="t" class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center">
                    {{ getTipeLabel(t) }}<button type="button" @mousedown.prevent="removeTag('tipe', t)" class="hover:text-error-500">✕</button>
                  </span>
                  <input ref="tipeInputRef" v-model="tipeSearch" type="text" placeholder="Cari..." autocomplete="off"
                    @focus="showTipeDropdown = true" @blur="onTipeBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"/>
                </div>
                <div class="relative">
                  <div v-if="showTipeDropdown && filteredTipeOptions.length" @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto">
                    <button v-for="t in filteredTipeOptions" :key="t.value" type="button" @mousedown.prevent="selectTipe(t)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">{{ t.label }}</button>
                  </div>
                </div>
              </div>
              <!-- Status -->
              <div>
                <label class="mb-1.5 block text-xs font-medium text-gray-500 dark:text-gray-400">Status</label>
                <!-- ✅ FIX: @click → openStatusDropdown -->
                <div class="flex flex-wrap gap-1 min-h-[32px] w-full rounded-lg border border-gray-300 bg-white px-2 py-1 focus-within:border-brand-300 focus-within:ring-2 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800 cursor-text"
                  @click="openStatusDropdown">
                  <span v-for="s in filter.status" :key="s" class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center">
                    {{ getStatusLabel(s) }}<button type="button" @mousedown.prevent="removeTag('status', s)" class="hover:text-error-500">✕</button>
                  </span>
                  <input ref="statusInputRef" v-model="statusSearch" type="text" placeholder="Cari..." autocomplete="off"
                    @focus="showStatusDropdown = true" @blur="onStatusBlur"
                    class="flex-1 min-w-[80px] bg-transparent text-xs text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"/>
                </div>
                <div class="relative">
                  <div v-if="showStatusDropdown && filteredStatusOptions.length" @mousedown.prevent
                    class="absolute left-0 top-0 z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-40 overflow-y-auto">
                    <button v-for="s in filteredStatusOptions" :key="s.value" type="button" @mousedown.prevent="selectStatus(s)"
                      class="flex w-full items-center px-3 py-2 text-xs text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">{{ s.label }}</button>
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
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400 cursor-pointer" @click="setSort('name')">Layanan</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tipe</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Detail</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Durasi</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p></th>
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
              <td class="px-5 py-4 sm:px-6">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="item.type === 'Layanan Langsung' ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400' : 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-400'">
                  {{ item.type === 'Layanan Langsung' ? 'Langsung' : 'Paket' }}
                </span>
              </td>
              <td class="px-5 py-4 sm:px-6"><span class="text-gray-600 text-theme-sm dark:text-gray-300">{{ getDetail(item) }}</span></td>
              <td class="px-5 py-4 sm:px-6"><span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ item.duration ? `${item.duration} ${item.duration_unit ?? ''}` : '—' }}</span></td>
              <td class="px-5 py-4 sm:px-6">
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  :class="item.is_active ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'">
                  {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td class="px-5 py-4 sm:px-6">
                <!-- ✅ FIX: Layanan Paket → tombol Lihat, Layanan Langsung → tombol Edit -->
                <button v-if="item.type === 'Layanan Paket'" @click="$emit('view-paket', item)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition" title="Lihat">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                  </svg>
                </button>
                <button v-else @click="$emit('edit', item)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition" title="Edit">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                  </svg>
                </button>
              </td>
            </tr>
            <tr v-if="paginatedItems.length === 0">
              <td colspan="6" class="px-5 py-10 text-center text-gray-400 text-theme-sm">{{ search || hasActiveFilter ? 'Tidak ada hasil yang cocok.' : 'Belum ada data layanan.' }}</td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <AppPagination :current-page="currentPage" :per-page="perPage" :total-pages="totalPages" :range-start="rangeStart" :range-end="rangeEnd" :total="filteredItems.length" :visible-pages="visiblePages" @go="currentPage = $event" @update:per-page="perPage = $event"/>
  </div>
</template>