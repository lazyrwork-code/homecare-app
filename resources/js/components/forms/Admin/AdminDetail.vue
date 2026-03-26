<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route  = useRoute()
const router = useRouter()

const currentPageTitle = ref('Detail Admin')
const user             = ref(null)
const pageLoading      = ref(true)
const pageError        = ref('')

// Delete modal
const showDeleteModal = ref(false)
const deleteLoading   = ref(false)
const deleteError     = ref('')

// Reset password modal
const showResetModal  = ref(false)
const resetLoading    = ref(false)
const resetError      = ref('')
const resetSuccess    = ref(false)
const newPassword     = ref('')
const showNewPassword = ref(false)
const resetErrors     = ref({})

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

const validateNewPassword = () => {
  const v = newPassword.value
  if (!v)              resetErrors.value.password = 'Password wajib diisi.'
  else if (v.length < 8) resetErrors.value.password = 'Password minimal 8 karakter.'
  else delete resetErrors.value.password
}

const confirmResetPassword = async () => {
  validateNewPassword()
  if (Object.keys(resetErrors.value).length > 0) return

  resetLoading.value = true
  resetError.value   = ''
  resetSuccess.value = false
  try {
    await axios.post(`/admin/admins/${route.params.id}/reset-password`, {
      password: newPassword.value,
    })
    resetSuccess.value = true
    newPassword.value  = ''
    setTimeout(() => {
      showResetModal.value = false
      resetSuccess.value   = false
    }, 2000)
  } catch (err) {
    resetError.value = err.response?.data?.message || 'Gagal reset password.'
  } finally {
    resetLoading.value = false
  }
}

const closeResetModal = () => {
  if (resetLoading.value) return
  showResetModal.value = false
  resetSuccess.value   = false
  resetError.value     = ''
  newPassword.value    = ''
  resetErrors.value    = {}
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
              <div class="flex flex-wrap items-center gap-2 mt-3 justify-center sm:justify-start">
                <span
                  :class="user.role === 'admin'
                    ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                    : 'bg-yellow-50 text-yellow-600 dark:bg-yellow-500/15 dark:text-yellow-400'"
                  class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium"
                >
                  {{ user.role === 'admin' ? 'Admin' : 'Customer Service' }}
                </span>
                <span
                  :class="user.status === 'active'
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'"
                  class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium"
                >
                  {{ user.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>
            </div>

            <!-- Tombol -->
            <div class="flex flex-wrap gap-2 shrink-0 justify-center sm:justify-end">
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
                @click="showResetModal = true"
                class="inline-flex items-center gap-2 rounded-lg bg-warning-500 px-4 py-2 text-sm font-medium text-white hover:bg-warning-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                Reset Password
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
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Wilayah Kerja</p>
              <p class="text-sm text-gray-800 dark:text-white/90">{{ user.region?.name || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Status</p>
              <span
                :class="user.status === 'active'
                  ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                  : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'"
                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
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
      <div v-if="showDeleteModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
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
              Apakah Anda yakin ingin menghapus akun ini? Tindakan ini tidak dapat dibatalkan.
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

    <!-- Modal Reset Password -->
    <Teleport to="body">
      <div v-if="showResetModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div
          class="absolute inset-0 bg-black/50 dark:bg-black/70"
          @click="closeResetModal"
        />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-warning-50 dark:bg-warning-500/10">
              <svg class="h-7 w-7 text-warning-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
              </svg>
            </div>
          </div>

          <div class="text-center mb-5">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Reset Password</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
              Masukkan password baru untuk
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ user?.name }}</span>
            </p>
          </div>

          <!-- Success -->
          <div v-if="resetSuccess" class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400 text-center">
            Password berhasil direset.
          </div>

          <template v-else>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Password Baru</label>
              <div class="relative">
                <input
                  :type="showNewPassword ? 'text' : 'password'"
                  v-model="newPassword"
                  placeholder="Minimal 8 karakter"
                  @input="validateNewPassword"
                  @blur="validateNewPassword"
                  :class="resetErrors.password
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <span @click="showNewPassword = !showNewPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                  <svg v-if="!showNewPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" />
                  </svg>
                  <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" />
                  </svg>
                </span>
              </div>
              <p v-if="resetErrors.password" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password }}</p>
            </div>

            <div v-if="resetError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ resetError }}
            </div>

            <div class="mt-6 flex gap-3">
              <button
                type="button"
                @click="closeResetModal"
                :disabled="resetLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
              >
                Batal
              </button>
              <button
                type="button"
                @click="confirmResetPassword"
                :disabled="resetLoading"
                class="flex-1 rounded-lg bg-warning-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-warning-600 disabled:opacity-50 transition"
              >
                <span v-if="resetLoading" class="flex items-center justify-center gap-2">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  Menyimpan...
                </span>
                <span v-else>Reset Password</span>
              </button>
            </div>
          </template>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>