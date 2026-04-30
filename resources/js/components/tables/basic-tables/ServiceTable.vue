<template>
  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
    <!-- Tombol Tambah -->
    <div class="flex justify-end px-5 py-4 sm:px-6">
      <button
        @click="$emit('add')"
        class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Layanan
      </button>
    </div>

    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama Layanan</p>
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
          <tr v-for="(s, i) in items" :key="s.id" class="border-t border-gray-100 dark:border-gray-800">

            <!-- Nama Layanan -->
            <td class="px-5 py-4 sm:px-6">
              <span class="block font-medium text-gray-800 text-theme-sm dark:text-white/90">
                {{ s.name }}
              </span>
            </td>

            <!-- Tipe Layanan -->
            <td class="px-5 py-4 sm:px-6">
              <span class="text-gray-600 text-theme-sm dark:text-gray-300">
                {{ s.type || '-' }}
              </span>
            </td>

            <!-- Petugas -->
            <td class="px-5 py-4 sm:px-6 max-w-xs">
              <p class="text-gray-500 text-theme-sm dark:text-gray-400 line-clamp-2">
                {{ s.caregivers || '-' }}
              </p>
            </td>

            <!-- Harga Minimum -->
            <td class="px-5 py-4 sm:px-6">
              <span class="text-gray-600 text-theme-sm dark:text-gray-300">
                {{ s.price != null ? formatRupiah(s.price) : '-' }}
              </span>
            </td>

            <!-- Urutan -->
            <td class="px-5 py-4 sm:px-6">
              <span class="text-gray-600 text-theme-sm dark:text-gray-300">
                {{ s.order ?? '-' }}
              </span>
            </td>

            <!-- Status -->
            <td class="px-5 py-4 sm:px-6">
              <span :class="[
                'rounded-full px-2 py-0.5 text-theme-xs font-medium',
                s.is_active
                  ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                  : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
              ]">
                {{ s.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>

            <!-- Aksi: hanya Lihat -->
            <td class="px-5 py-4 sm:px-6">
              <button
                @click="$emit('view', s)"
                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium text-brand-600 hover:text-brand-700 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10 transition"
                title="Detail"
              >
                Lihat
              </button>
            </td>
          </tr>

          <!-- Empty state -->
          <tr v-if="items.length === 0">
            <td colspan="7" class="px-5 py-6 text-center text-gray-400 text-theme-sm">
              Belum ada layanan.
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

defineEmits(['add', 'view'])

const formatRupiah = (value) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(value)
}
</script>