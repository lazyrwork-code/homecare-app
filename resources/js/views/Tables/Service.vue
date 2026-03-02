<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Layanan">
        <ServiceTable
          :items="services"
          @add="handleAdd"
          @edit="handleEdit"
          @view="handleView"
          @delete="handleDeleteClick"
        />
      </ComponentCard>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <Teleport to="body">
      <div
        v-if="deleteModal.show"
        class="fixed inset-0 z-50 flex items-center justify-center"
      >
        <!-- Backdrop -->
        <div
          class="absolute inset-0 bg-black/50 dark:bg-black/70"
          @click="closeDeleteModal"
        />

        <!-- Dialog -->
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <!-- Icon -->
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>

          <!-- Content -->
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Layanan</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus layanan
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.service?.name }}</span>?
              <br />
              Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>

          <!-- Error -->
          <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteModal.error }}
          </div>

          <!-- Tombol -->
          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="closeDeleteModal"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmDelete"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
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
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import ServiceTable from '@/components/tables/basic-tables/ServiceTable.vue'

const currentPageTitle = ref('Layanan')
const services = ref([])
const router = useRouter()

// Delete modal state
const deleteModal = ref({
  show: false,
  service: null,
  loading: false,
  error: '',
})

// Navigasi
const handleAdd  = () => router.push('/layanan/add')
const handleEdit = (s) => router.push(`/layanan/${s.id}/edit`)
const handleView = (s) => router.push(`/layanan/${s.id}`)

// Buka modal delete
const handleDeleteClick = (s) => {
  deleteModal.value = { show: true, service: s, loading: false, error: '' }
}

// Tutup modal
const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

// Konfirmasi hapus
const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/api/admin/layanan/${deleteModal.value.service.id}`)
    services.value = services.value.filter(
      (s) => s.id !== deleteModal.value.service.id
    )
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus layanan, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

// Load data
onMounted(async () => {
  try {
    const res = await axios.get('/api/admin/layanan')
    services.value = res.data || []
    console.log(res.data) // tambah ini
  } catch (e) {
    console.error('Failed to load services', e)
  }
})
</script>