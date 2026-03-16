<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route  = useRoute()
const router = useRouter()

const currentPageTitle  = ref('Detail Admin')
const user              = ref(null)
const pageLoading       = ref(true)
const pageError         = ref('')
const showDeleteModal   = ref(false)
const deleteLoading     = ref(false)
const deleteError       = ref('')

onMounted(async () => {
  try {
    const res  = await axios.get(`/admin/admins/${route.params.id}`)
    user.value = res.data.data || res.data
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data admin.'
  } finally {
    pageLoading.value = false
  }
})

const confirmDelete = async () => {
  deleteLoading.value = true
  deleteError.value   = ''
  try {
    await axios.delete(`/admin/admins/${route.params.id}`)
    router.push('/admins')
  } catch (err) {
    deleteError.value = err.response?.data?.message || 'Gagal menghapus admin.'
  } finally {
    deleteLoading.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="pageLoading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error -->
      <div v-else-if="pageError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ pageError }}
        <button @click="router.push('/admins')" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="user">

        <!-- Header Card -->
        <ComponentCard>
          <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">

            <!-- Foto -->
            <div class="shrink-0">
              <img
                :src="user.profile_photo_url || '/images/user/default.jpg'"
                :alt="user.name"
                class="w-24 h-24 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
              />
            </div>

            <!-- Info -->
            <div class="flex-1 text-center sm:text-left">
              <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ user.name }}</h2>
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ user.email }}</p>
              <div class="mt-3">
                <span
                  :class="user.role === 'admin'
                    ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                    : 'bg-yellow-50 text-yellow-600 dark:bg-yellow-500/15 dark:text-yellow-400'"
                  class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium"
                >
                  {{ user.role === 'admin' ? 'Admin' : 'Customer Service' }}
                </span>
              </div>
            </div>

            <!-- Tombol -->
            <div class="flex gap-2 shrink-0">
              <button
                @click="router.push(`/admins/${user.id}/edit`)"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit
              </button>
              <button
                @click="showDeleteModal = true"
                class="inline-flex items-center gap-2 rounded-lg bg-error-500 px-4 py-2 text-sm font-medium text-white hover:bg-error-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                Hapus
              </button>
              <button
                @click="router.push('/admins')"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Kembali
              </button>
            </div>

          </div>
        </ComponentCard>

        <!-- Detail -->
        <ComponentCard title="Informasi Admin">
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Nama</p>
              <p class="text-sm text-gray-800 dark:text-white/90">{{ user.name }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Email</p>
              <p class="text-sm text-gray-800 dark:text-white/90">{{ user.email }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Username</p>
              <p class="text-sm text-gray-800 dark:text-white/90">{{ user.username || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Jabatan</p>
              <span
                :class="user.role === 'admin'
                  ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                  : 'bg-yellow-50 text-yellow-600 dark:bg-yellow-500/15 dark:text-yellow-400'"
                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
              >
                {{ user.role === 'admin' ? 'Admin' : 'Customer Service' }}
              </span>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Wilayah</p>
              <p class="text-sm text-gray-800 dark:text-white/90">{{ user.region?.name || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Status</p>
              <span
                :class="user.status === 'active'
                  ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400'
                  : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'"
                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
              >
                {{ user.status === 'active' ? 'Aktif' : 'Nonaktif' }}
              </span>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Dibuat</p>
              <p class="text-sm text-gray-800 dark:text-white/90">{{ user.created_at || '—' }}</p>
            </div>

          </div>
        </ComponentCard>

      </template>
    </div>

    <!-- Modal Hapus -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center">
        <div
          class="absolute inset-0 bg-black/50 dark:bg-black/70"
          @click="!deleteLoading && (showDeleteModal = false)"
        />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>

          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Admin</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus akun
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ user?.name }}</span>?
              <br />Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>

          <div v-if="deleteError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteError }}
          </div>

          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="showDeleteModal = false"
              :disabled="deleteLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmDelete"
              :disabled="deleteLoading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deleteLoading" class="flex items-center justify-center gap-2">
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