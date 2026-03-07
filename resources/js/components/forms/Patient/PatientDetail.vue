<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route = useRoute()
const router = useRouter()

const currentPageTitle = ref('Detail Pasien')
const pageLoading = ref(false)
const pageError = ref('')

const patient = ref(null)
const user = ref(null)

onMounted(async () => {
  pageLoading.value = true
  try {
    const patientId = route.params.id
    const userId = route.query.user_id

    const [patientRes, userRes] = await Promise.all([
      axios.get(`/api/admin/patient-data/${patientId}`),
      userId ? axios.get(`/api/admin/users/${userId}`) : Promise.resolve(null),
    ])

    patient.value = patientRes.data?.patient_data || null
    user.value = userRes?.data?.user || null
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data pasien.'
  } finally {
    pageLoading.value = false
  }
})

const formatDate = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
  })
}

const formatDateTime = (date) => {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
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
        <button @click="router.push({ name: 'Patient' })" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="patient">

        <!-- Header Card -->
        <ComponentCard>
          <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">

            <!-- Info user pemilik -->
            <div class="flex items-center gap-3" v-if="user">
              <img
                :src="user.profile_photo_url || '/images/user/default.jpg'"
                :alt="user.name"
                class="w-14 h-14 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
              />
              <div>
                <p class="text-xs text-gray-400 dark:text-gray-500 mb-0.5">Milik user</p>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ user.name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ user.email }}</p>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-2 sm:ml-auto shrink-0">
              <button
                @click="router.push({ path: `/patient/${patient.id}/edit`, query: { user_id: route.query.user_id } })"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit
              </button>
              <button
                @click="router.push({ name: 'Patient', query: { user_id: route.query.user_id } })"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Kembali
              </button>
            </div>
          </div>
        </ComponentCard>

        <!-- Detail Pasien -->
        <ComponentCard title="Informasi Pasien">
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <!-- Nama -->
            <div>
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Nama Pasien</p>
              <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ patient.nama }}</p>
            </div>

            <!-- Tanggal Lahir -->
            <div>
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Tanggal Lahir</p>
              <p class="text-sm text-gray-700 dark:text-gray-300">{{ formatDate(patient.tanggal_lahir) }}</p>
            </div>

            <!-- Jenis Kelamin -->
            <div>
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Jenis Kelamin</p>
              <span
                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                :class="patient.jenis_kelamin === 'laki-laki'
                  ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                  : 'bg-pink-50 text-pink-700 dark:bg-pink-500/15 dark:text-pink-400'"
              >
                {{ patient.jenis_kelamin === 'laki-laki' ? 'Laki-laki' : 'Perempuan' }}
              </span>
            </div>

            <!-- Hubungan Pasien -->
            <div>
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Hubungan Pasien</p>
              <p class="text-sm text-gray-700 dark:text-gray-300">{{ patient.hubungan_pasien }}</p>
            </div>

            <!-- Catatan Umum -->
            <div class="sm:col-span-2">
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Catatan Umum</p>
              <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">
                {{ patient.catatan_umum || '—' }}
              </p>
            </div>

            <hr class="sm:col-span-2 border-gray-100 dark:border-gray-800" />

            <!-- Dibuat -->
            <div>
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Dibuat</p>
              <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatDateTime(patient.created_at) }}</p>
            </div>

            <!-- Diperbarui -->
            <div>
              <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Terakhir Diperbarui</p>
              <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatDateTime(patient.updated_at) }}</p>
            </div>

          </div>
        </ComponentCard>

      </template>

    </div>
  </AdminLayout>
</template>