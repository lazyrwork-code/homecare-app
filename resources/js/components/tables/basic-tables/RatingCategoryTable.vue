<template>
  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
      <h2 class="text-sm font-semibold text-gray-700 dark:text-white/80">Daftar Penugasan Shift</h2>
      <button
        @click="$emit('add')"
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-brand-500 text-white hover:bg-brand-600 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Assign Shift
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="flex flex-wrap gap-3 border-t border-gray-100 px-5 py-3 dark:border-gray-800 sm:px-6">
      <input
        v-model="localFilters.month"
        type="month"
        class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-700 shadow-theme-xs focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:text-white/80"
        @change="$emit('filter', localFilters)"
      />
      <select
        v-model="localFilters.shift_id"
        class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-700 shadow-theme-xs focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/80"
        @change="$emit('filter', localFilters)"
      >
        <option value="">Semua Shift</option>
        <option v-for="s in shifts" :key="s.id" :value="s.id">{{ s.name }}</option>
      </select>
      <select
        v-model="localFilters.status"
        class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-700 shadow-theme-xs focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/80"
        @change="$emit('filter', localFilters)"
      >
        <option value="">Semua Status</option>
        <option value="scheduled">Dijadwalkan</option>
        <option value="active">Sedang Berjalan</option>
        <option value="completed">Selesai</option>
        <option value="absent">Tidak Hadir</option>
      </select>
    </div>

    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama CS</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Shift</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tanggal</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Jam Kerja</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Catatan</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          <tr
            v-for="(item, idx) in items"
            :key="idx"
            class="border-t border-gray-100 dark:border-gray-800"
          >
            <!-- Nama CS -->
            <td class="px-5 py-4 sm:px-6">
              <p class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ item.user?.name }}</p>
              <p class="text-xs text-gray-400 mt-0.5">{{ item.user?.phone }}</p>
            </td>

            <!-- Shift -->
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-2">
                <span
                  class="inline-block w-3 h-3 rounded-full shrink-0"
                  :style="{ backgroundColor: item.shift?.color || '#ccc' }"
                />
                <p class="text-gray-700 text-theme-sm dark:text-gray-300">{{ item.shift?.name }}</p>
              </div>
              <p v-if="item.shift?.is_overnight" class="text-xs text-purple-500 mt-0.5 ml-5">Lintas tengah malam</p>
            </td>

            <!-- Tanggal -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-600 text-theme-sm dark:text-gray-300">{{ formatDate(item.date) }}</p>
            </td>

            <!-- Jam Kerja -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-600 text-theme-sm dark:text-gray-300">
                {{ item.shift?.start_time }} – {{ item.shift?.end_time }}
              </p>
            </td>

            <!-- Status -->
            <td class="px-5 py-4 sm:px-6">
              <span :class="statusClass(item.status)">
                {{ item.status_label }}
              </span>
            </td>

            <!-- Catatan -->
            <td class="px-5 py-4 sm:px-6 max-w-[160px]">
              <p class="text-gray-500 text-theme-sm dark:text-gray-400 truncate">{{ item.note || '—' }}</p>
            </td>

            <!-- Aksi -->
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-2">
                <button
                  @click="$emit('edit', item)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                  title="Edit"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button
                  @click="$emit('delete', item)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                  title="Hapus"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            </td>
          </tr>

          <!-- Empty state -->
          <tr v-if="items.length === 0">
            <td colspan="7" class="px-5 py-8 text-center text-gray-400 text-theme-sm">
              Belum ada data penugasan shift.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

  </div>
</template>

<script setup>
import { reactive } from 'vue'

const props = defineProps({
  items:   { type: Array,  default: () => [] },
  shifts:  { type: Array,  default: () => [] },
  filters: { type: Object, default: () => ({}) },
})

defineEmits(['add', 'edit', 'delete', 'filter'])

const localFilters = reactive({
  month:    props.filters.month    || '',
  shift_id: props.filters.shift_id || '',
  status:   props.filters.status   || '',
})

const formatDate = (dateStr) => {
  if (!dateStr) return '—'
  const d = new Date(dateStr)
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
}

const statusClass = (status) => {
  const base = 'rounded-full px-2 py-0.5 text-theme-xs font-medium'
  const map = {
    scheduled: 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
    active:    'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
    completed: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
    absent:    'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400',
  }
  return `${base} ${map[status] || 'bg-gray-100 text-gray-500'}`
}
</script>