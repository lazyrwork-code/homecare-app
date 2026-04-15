<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import AdminTable from '@/components/tables/basic-tables/AdminTable.vue'

const router           = useRouter()
const currentPageTitle = ref('Admin Management')
const admins           = ref([])

const deleteModal = ref({
  show:    false,
  admin:   null,
  loading: false,
  error:   '',
})

onMounted(async () => {
  try {
    const res    = await axios.get('/admin/admins')
    admins.value = res.data.data || []
  } catch (e) {
    console.error('Failed to load admins', e)
  }
})

const handleAdd  = () => router.push('/admins/add')
const handleView = (u) => router.push(`/admins/${u.id}`)
// const handleEdit = (u) => router.push(`/admins/${u.id}/edit`)
const handleEdit = (updatedAdmin) => {
  const idx = admins.value.findIndex(a => a.id === updatedAdmin.id)
  if (idx !== -1) admins.value[idx] = { ...admins.value[idx], ...updatedAdmin }
}


const handleDeleteClick = (u) => {
  deleteModal.value = { show: true, admin: u, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/admins/${deleteModal.value.admin.id}`)
    admins.value           = admins.value.filter((x) => x.id !== deleteModal.value.admin.id)
    deleteModal.value.show = false
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus admin, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

const onAdminUpdated = (updatedUser) => {
  const idx = admins.value.findIndex(a => a.id === updatedUser.id)
  if (idx !== -1) {
    admins.value[idx] = { ...admins.value[idx], ...updatedUser }
  }
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Manajemen Profil"
      pageTitle="Manajemen Profil"
      currentPageTitle="Admin"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title = "Admin">
        <AdminTable
          :items="admins"
          @updated="onAdminUpdated"
          @add="handleAdd"
          @view="handleView"
          @edit="handleEdit"
          @delete="handleDeleteClick"
        />
      </ComponentCard>
    </div>

    <Teleport to="body">
      <div v-if="deleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">

        <!-- FIX: fixed agar cover navbar -->
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />

        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>

          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Akun</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin menghapus akun <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.admin?.name }}</span>? Tindakan ini tidak dapat dibatalkan dan data yang terkait akan terhapus secara permanen.
            </p>
          </div>

          <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteModal.error }}
          </div>

          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="closeDeleteModal"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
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
              <span v-else>Hapus Akun</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>