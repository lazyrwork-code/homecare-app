<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'

const route = useRoute()
const router = useRouter()

const pageLoading = ref(false)
const pageError = ref('')

const patient = ref(null)
const user = ref(null)

// ── Toggle Status ─────────────────────────────────────────
const showToggleModal = ref(false)
const toggleLoading   = ref(false)
const toggleError     = ref('')
const selectedStatus  = ref('')

const openToggleModal = () => {
  selectedStatus.value  = patient.value.status || 'active'
  toggleError.value     = ''
  showToggleModal.value = true
}

const closeToggleModal = () => {
  if (toggleLoading.value) return
  showToggleModal.value = false
}

const confirmToggleStatus = async () => {
  toggleLoading.value = true
  toggleError.value   = ''
  try {
    const res = await axios.patch(`/admin/patient-data/${patient.value.id}`, { status: selectedStatus.value })
    const updated = res.data.data || res.data
    patient.value = { ...patient.value, ...updated }
    showToggleModal.value = false
  } catch (err) {
    toggleError.value = err.response?.data?.message || 'Gagal mengubah status.'
  } finally {
    toggleLoading.value = false
  }
}

onMounted(async () => {
  pageLoading.value = true
  try {
    const res = await axios.get(`/admin/patient-data/${route.params.id}`)
    patient.value = res.data?.data || null
    user.value    = patient.value?.user || null
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data pasien.'
  } finally {
    pageLoading.value = false
  }
})

const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('id-ID', {
    day: 'numeric', month: 'long', year: 'numeric',
  })
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      pageTitle="Detail Pasien"
      :breadcrumbs="[{ label: 'Pasien', to: '/patient' }]"
    />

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
        <button @click="router.push({ name: 'Patient' })" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="patient">

        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">

          <!-- Card Header -->
          <div class="bg-white dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <button @click="router.push({ name: 'Patient' })"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
                  title="Kembali">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>
                <h3 class="text-base font-semibold text-gray-700 dark:text-gray-200">Detail Pasien</h3>
                <!-- Badge Status -->
                <span :class="[
                  'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                  patient.status === 'active'   ? 'bg-blue-50 text-blue-700 dark:bg-success-500/15 dark:text-success-500' : '',
                  patient.status === 'inactive' ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'   : '',
                ]">
                  <span :class="[
                    'h-1.5 w-1.5 rounded-full',
                    patient.status === 'active'   ? 'bg-blue-500'  : '',
                    patient.status === 'inactive' ? 'bg-error-500' : '',
                  ]" />
                  {{ patient.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>
              <button
                @click="openToggleModal"
                class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 transition">
                Ubah Status
              </button>
            </div>
          </div>

          <!-- Subseksi: Data Pasien -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Data Pasien</h5>
              <button
                @click="router.push({ path: `/patient/${patient.id}/edit`, query: { user_id: route.query.user_id } })"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ubah
              </button>
            </div>

            <div class="p-5 bg-white dark:bg-transparent">
              <!-- Foto + Nama + Caption -->
              <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 mb-6">
                <div class="shrink-0">
                  <img
                    :src="user?.profile_photo_url || '/images/user/default.png'"
                    :alt="patient.nama"
                    class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                  />
                </div>
                <div class="flex-1 text-center sm:text-left">
                  <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ patient.nama }}</h2>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ patient.hubungan_pasien || '—' }} &middot; {{ formatDate(patient.tanggal_lahir) }}
                  </p>
                </div>
              </div>

              <!-- Grid Detail -->
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Jenis Kelamin</p>
                  <span :class="[
                    'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                    patient.jenis_kelamin === 'laki-laki'
                      ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                      : 'bg-pink-50 text-pink-700 dark:bg-pink-500/15 dark:text-pink-400'
                  ]">
                    {{ patient.jenis_kelamin === 'laki-laki' ? 'Laki-laki' : 'Perempuan' }}
                  </span>
                </div>

                <div v-if="user">
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Nama Pengguna</p>
                  <div class="flex items-center gap-2">
                    <img
                      :src="user.profile_photo_url || '/images/user/default.png'"
                      :alt="user.name"
                      class="w-6 h-6 rounded-full object-cover"
                    />
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ user.name }}</p>
                  </div>
                </div>

                <!-- Catatan Umum -->
                <div class="sm:col-span-2">
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Catatan Umum</p>
                  <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">
                    {{ patient.catatan_umum || '—' }}
                  </p>
                </div>

                <hr class="sm:col-span-2 border-gray-100 dark:border-gray-800" />

                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Dibuat</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatDate(patient.created_at) }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Terakhir Diperbarui</p>
                  <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatDate(patient.updated_at) }}</p>
                </div>

              </div>
            </div>
          </div>

        </div>

      </template>
    </div>

    <!-- Modal — Ubah Status -->
    <Teleport to="body">
      <div v-if="showToggleModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeToggleModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col">

          <!-- Header -->
          <div class="px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Status Pasien</h3>
              <button @click="closeToggleModal"
                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
                </svg>
              </button>
            </div>
          </div>

          <!-- Body -->
          <div class="px-6 py-5 space-y-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">
              Perubahan status akan memengaruhi data pasien ini di dalam sistem.
            </p>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Status <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <select
                  v-model="selectedStatus"
                  class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="active">Aktif</option>
                  <option value="inactive">Nonaktif</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
            </div>
            <div v-if="toggleError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ toggleError }}
            </div>
          </div>

          <!-- Footer -->
          <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeToggleModal" :disabled="toggleLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmToggleStatus" :disabled="toggleLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="toggleLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Simpan Perubahan</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>