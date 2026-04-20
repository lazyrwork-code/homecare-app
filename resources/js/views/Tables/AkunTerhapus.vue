<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import UserTable from '@/components/tables/basic-tables/AkunTerhapusTable.vue'

const router           = useRouter()
const currentPageTitle = ref('Akun Terhapus')
const users            = ref([])

// ── Modal Restore ─────────────────────────────────────────
const restoreModal = ref({
  show:     false,
  pengguna: null,
  loading:  false,
  error:    '',
})

// ── Modal Hard Delete ─────────────────────────────────────
const hardDeleteModal = ref({
  show:     false,
  pengguna: null,
  loading:  false,
  error:    '',
})

onMounted(async () => {
  try {
    const res   = await axios.get('/admin/pengguna-terhapus')
    users.value = res.data.data || []
  } catch (e) {
    console.error('Failed to load users', e)
  }
})

const handleView = (u) => router.push(`/akun-terhapus/${u.id}`)

// ── Restore ───────────────────────────────────────────────
const handleRestoreClick = (u) => {
  restoreModal.value = { show: true, pengguna: u, loading: false, error: '' }
}

const closeRestoreModal = () => {
  if (restoreModal.value.loading) return
  restoreModal.value.show = false
}

const confirmRestore = async () => {
  restoreModal.value.loading = true
  restoreModal.value.error   = ''
  try {
    await axios.patch(`/admin/pengguna-terhapus/${restoreModal.value.pengguna.id}/restore`)
    users.value            = users.value.filter((x) => x.id !== restoreModal.value.pengguna.id)
    restoreModal.value.show = false
  } catch (err) {
    restoreModal.value.error = err.response?.data?.message || 'Gagal memulihkan akun, coba lagi.'
  } finally {
    restoreModal.value.loading = false
  }
}

// ── Hard Delete ───────────────────────────────────────────
const handleForceDeleteClick = (u) => {
  hardDeleteModal.value = { show: true, pengguna: u, loading: false, error: '' }
}

const closeHardDeleteModal = () => {
  if (hardDeleteModal.value.loading) return
  hardDeleteModal.value.show = false
}

const confirmForceDelete = async () => {
  hardDeleteModal.value.loading = true
  hardDeleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/pengguna-terhapus/${hardDeleteModal.value.pengguna.id}/force`)
    users.value               = users.value.filter((x) => x.id !== hardDeleteModal.value.pengguna.id)
    hardDeleteModal.value.show = false
  } catch (err) {
    hardDeleteModal.value.error = err.response?.data?.message || 'Gagal menghapus akun, coba lagi.'
  } finally {
    hardDeleteModal.value.loading = false
  }
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Manajemen Profil"
      pageTitle="Manajemen Profil"
      currentPageTitle="Akun Terhapus"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Akun Terhapus">
        <UserTable
          :items="users"
          @view="handleView"
          @restore="handleRestoreClick"
          @force-delete="handleForceDeleteClick"
        />
      </ComponentCard>
    </div>

    <!-- Modal Restore -->
    <Teleport to="body">
      <div v-if="restoreModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeRestoreModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/10">
              <svg class="h-7 w-7 text-success-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
            </div>
          </div>

          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Pulihkan Akun</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin memulihkan akun
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ restoreModal.pengguna?.name }}</span>?
              Akun akan dipulihkan dengan status <span class="font-semibold">Nonaktif</span>.
            </p>
          </div>

          <div v-if="restoreModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ restoreModal.error }}
          </div>

          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeRestoreModal" :disabled="restoreModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmRestore" :disabled="restoreModal.loading"
              class="flex-1 rounded-lg bg-success-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-success-600 disabled:opacity-50 transition">
              <span v-if="restoreModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Memulihkan...
              </span>
              <span v-else>Pulihkan Akun</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

    <!-- Modal Hard Delete -->
    <Teleport to="body">
      <div v-if="hardDeleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeHardDeleteModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-red-50 dark:bg-red-500/10">
              <svg class="h-7 w-7 text-red-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>

          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Permanen</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin menghapus akun
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ hardDeleteModal.pengguna?.name }}</span>
              secara permanen? Data tidak dapat dipulihkan kembali.
            </p>
          </div>

          <div v-if="hardDeleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ hardDeleteModal.error }}
          </div>

          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeHardDeleteModal" :disabled="hardDeleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmForceDelete" :disabled="hardDeleteModal.loading"
              class="flex-1 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-600 disabled:opacity-50 transition">
              <span v-if="hardDeleteModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Hapus Permanen</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>