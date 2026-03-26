<template>
  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

    <div class="flex items-center justify-between px-5 py-4 sm:px-6">
      <h2 class="text-sm font-semibold text-gray-700 dark:text-white/80">Daftar Shift</h2>
      <button
        @click="$emit('add')"
        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-brand-500 text-white hover:bg-brand-600 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Shift
      </button>
    </div>

    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama Shift</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Jam Kerja</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Durasi</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Label</p>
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
          <tr
            v-for="(shift, idx) in items"
            :key="idx"
            class="border-t border-gray-100 dark:border-gray-800"
          >
            <!-- Nama Shift -->
            <td class="px-5 py-4 sm:px-6">
              <p class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ shift.name }}</p>
              <p v-if="shift.is_overnight" class="text-xs text-purple-500 mt-0.5">Lintas tengah malam</p>
            </td>

            <!-- Jam Kerja -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-600 text-theme-sm dark:text-gray-300">
                {{ shift.start_time }} – {{ shift.end_time }}
              </p>
            </td>

            <!-- Durasi -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ getDuration(shift) }}</p>
            </td>

            <!-- Label Warna -->
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-2">
                <span
                  class="inline-block w-4 h-4 rounded-full border border-gray-200 dark:border-gray-600 shrink-0"
                  :style="{ backgroundColor: shift.color || '#ccc' }"
                />
                <span class="text-xs text-gray-400 font-mono">{{ shift.color }}</span>
              </div>
            </td>

            <!-- Status -->
            <td class="px-5 py-4 sm:px-6">
              <span :class="[
                'rounded-full px-2 py-0.5 text-theme-xs font-medium',
                shift.is_active
                  ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                  : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
              ]">
                {{ shift.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>

            <!-- Aksi -->
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-2">
                <button
                  @click="$emit('edit', shift)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                  title="Edit"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </button>
                <button
                  @click="$emit('delete', shift)"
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
            <td colspan="6" class="px-5 py-8 text-center text-gray-400 text-theme-sm">
              Belum ada data shift.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

  </div>
</template>

<script setup>
defineProps({
  items: {
    type: Array,
    default: () => [],
  },
})

defineEmits(['add', 'edit', 'delete'])

const getDuration = (shift) => {
  const [sh, sm] = shift.start_time.split(':').map(Number)
  const [eh, em] = shift.end_time.split(':').map(Number)
  let mins = (eh * 60 + em) - (sh * 60 + sm)
  if (mins < 0) mins += 24 * 60
  const h = Math.floor(mins / 60)
  const m = mins % 60
  return `${h} jam${m > 0 ? ' ' + m + ' menit' : ''}`
}
</script>