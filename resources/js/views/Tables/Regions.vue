<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Wilayah Operasional">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

          <!-- Tombol Tambah -->
          <div class="flex justify-end px-5 py-4 sm:px-6">
            <button
              @click="router.push('/regions/add')"
              class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Tambah Wilayah
            </button>
          </div>

          <!-- Table -->
          <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
              <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-xs dark:text-gray-400">Nama Wilayah</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-xs dark:text-gray-400">Kabupaten / Kota</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-xs dark:text-gray-400">Deskripsi</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-xs dark:text-gray-400">Status</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-xs dark:text-gray-400">Aksi</p>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="(region, i) in regions" :key="i" class="border-t border-gray-100 dark:border-gray-800">
                  <td class="px-5 py-4">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ region.name }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ region.kabupaten?.name ?? '-' }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400 max-w-[200px] truncate">{{ region.description ?? '-' }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <span :class="[
                      'rounded-full px-2 py-0.5 text-xs font-medium',
                      region.is_active
                        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                        : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'
                    ]">
                      {{ region.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td class="px-5 py-4">
                    <div class="flex items-center gap-2">
                      <button
                        @click="router.push(`/regions/${region.id}/edit`)"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                        title="Edit"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                      </button>
                      <button
                        @click="handleDeleteClick(region)"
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
                <tr v-if="regions.length === 0">
                  <td colspan="5" class="px-5 py-6 text-center text-gray-400 text-sm">
                    Belum ada data wilayah.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

        </div>
      </ComponentCard>
    </div>

    <!-- Modal Hapus -->
    <Teleport to="body">
      <div v-if="deleteModal.show" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Wilayah</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus wilayah
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.region?.name }}</span>?
            </p>
          </div>
          <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button @click="closeDeleteModal" :disabled="deleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button @click="confirmDelete" :disabled="deleteModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
              {{ deleteModal.loading ? 'Menghapus...' : 'Ya, Hapus' }}
            </button>
          </div>
        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const currentPageTitle = ref('Wilayah Operasional')
const regions = ref([])

const deleteModal = ref({
  show: false, region: null, loading: false, error: '',
})

const handleDeleteClick = (region) => {
  deleteModal.value = { show: true, region, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error = ''
  try {
    await axios.delete(`/admin/regions/${deleteModal.value.region.id}`)
    regions.value = regions.value.filter(r => r.id !== deleteModal.value.region.id)
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus wilayah.'
  } finally {
    deleteModal.value.loading = false
  }
}

onMounted(async () => {
  try {
    const res = await axios.get('/admin/regions')
    regions.value = res.data.data || []
  } catch (e) {
    console.error('Gagal load regions', e)
  }
})
</script>