<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'

const route = useRoute()
const router = useRouter()

const address = ref(null)
const loading = ref(false)
const error = ref('')

onMounted(async () => {
  loading.value = true
  try {
    const res = await axios.get(`/api/admin/addresses/${route.params.id}`)
    address.value = res.data?.address || null
  } catch (err) {
    error.value = err.response?.data?.message || 'Gagal memuat data alamat.'
  } finally {
    loading.value = false
  }
})

const goBack = () => {
  router.push({ name: 'Address', query: { user_id: route.query.user_id } })
}

const goEdit = () => {
  router.push({ name: 'AddressEdit', params: { id: route.params.id }, query: { user_id: route.query.user_id } })
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb pageTitle="Detail Alamat" />
    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="loading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ error }}
        <button @click="goBack" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="address">
        <!-- Header -->
        <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
          <div class="flex items-center justify-between px-5 py-4 sm:px-6 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-3">
              <h2 class="text-sm font-semibold text-gray-700 dark:text-white/80">
                {{ address.label || 'Detail Alamat' }}
              </h2>
              <span
                v-if="address.is_primary"
                class="rounded-full px-2 py-0.5 text-xs font-medium bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500"
              >
                Utama
              </span>
            </div>
            <div class="flex gap-2">
              <button
                @click="goEdit"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit
              </button>
              <button
                @click="goBack"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Kembali
              </button>
            </div>
          </div>

          <!-- Detail Fields -->
          <div class="px-5 py-6 sm:px-6 grid grid-cols-1 sm:grid-cols-2 gap-6">

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Label</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.label || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Negara</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.country || '—' }}</p>
            </div>

            <div class="sm:col-span-2">
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Jalan / Alamat Lengkap</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.street_address || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Kelurahan / Desa</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.sub_district || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Kecamatan</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.district || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Kabupaten / Kota</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.city || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Provinsi</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.province || '—' }}</p>
            </div>

            <div>
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Kode Pos</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.postal_code || '—' }}</p>
            </div>

            <div class="sm:col-span-2">
              <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Catatan</p>
              <p class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ address.notes || '—' }}</p>
            </div>

          </div>
        </div>
      </template>

    </div>
  </AdminLayout>
</template>