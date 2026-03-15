<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Sinkronisasi Wilayah">

        <div class="space-y-6">
          <!-- Info -->
          <div class="rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">
            Data wilayah diambil dari API SatuSehat dan disimpan ke database lokal.
            Sync berjalan di background — tidak perlu menunggu halaman.
          </div>

          <!-- Grid Tombol Sync -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div
              v-for="item in syncItems"
              :key="item.key"
              class="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-white/[0.03]"
            >
              <div class="flex items-center justify-between gap-4">
                <div>
                  <h4 class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ item.label }}</h4>
                  <p class="text-xs text-gray-400 mt-0.5">{{ item.desc }}</p>
                  <p
                    class="text-xs mt-1.5"
                    :class="syncStatus[item.key] ? 'text-success-500' : 'text-gray-300 dark:text-gray-600'"
                  >
                    {{ syncStatus[item.key] ? `Terakhir sync: ${syncStatus[item.key]}` : 'Belum pernah disync' }}
                  </p>
                </div>
                <button
                  @click="triggerSync(item.key)"
                  :disabled="!!loadingKey"
                  class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
                >
                  <svg
                    v-if="loadingKey === item.key"
                    class="animate-spin h-4 w-4"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                  >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg
                    v-else
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-4 w-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                  </svg>
                  {{ loadingKey === item.key ? 'Mengirim...' : 'Sync' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Sync Semua -->
          <div class="flex justify-end">
            <button
              @click="triggerSync('all')"
              :disabled="!!loadingKey"
              class="inline-flex items-center gap-2 rounded-lg bg-gray-800 px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-900 disabled:opacity-50 transition dark:bg-gray-700 dark:hover:bg-gray-600"
            >
              <svg
                v-if="loadingKey === 'all'"
                class="animate-spin h-4 w-4"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
              >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                class="h-4 w-4"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
              {{ loadingKey === 'all' ? 'Mengirim...' : 'Sync Semua Wilayah' }}
            </button>
          </div>

          <!-- Toast -->
          <transition name="fade">
            <div
              v-if="toast.show"
              :class="[
                'rounded-lg px-4 py-3 text-sm',
                toast.type === 'success'
                  ? 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400'
                  : 'bg-error-50 text-error-600 dark:bg-error-500/10 dark:text-error-400'
              ]"
            >
              {{ toast.message }}
            </div>
          </transition>

        </div>
      </ComponentCard>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const currentPageTitle = ref('Sinkronisasi Wilayah')
const loadingKey = ref(null)
const toast = ref({ show: false, type: 'success', message: '' })

const syncStatus = ref({
  provinsi: null,
  kabupaten: null,
  kecamatan: null,
  kelurahan: null,
})

const syncItems = [
  { key: 'provinsi',  label: 'Provinsi',        desc: 'Sync data seluruh provinsi di Indonesia' },
  { key: 'kabupaten', label: 'Kabupaten / Kota', desc: 'Sync data kabupaten & kota per provinsi' },
  { key: 'kecamatan', label: 'Kecamatan',        desc: 'Sync data kecamatan per kabupaten/kota' },
  { key: 'kelurahan', label: 'Kelurahan',        desc: 'Sync data kelurahan per kecamatan' },
]

const fetchStatus = async () => {
  try {
    const res = await axios.get('/admin/wilayah/sync/status')
    syncStatus.value = res.data.data
  } catch {}
}

const showToast = (type, message) => {
  toast.value = { show: true, type, message }
  setTimeout(() => { toast.value.show = false }, 4000)
}

const triggerSync = async (key) => {
  loadingKey.value = key
  try {
    const res = await axios.post('/admin/wilayah/sync', { only: key })
    showToast('success', res.data.message || 'Sync berhasil dikirim ke background.')
  } catch (err) {
    showToast('error', err.response?.data?.message || 'Gagal mengirim sync, coba lagi.')
  } finally {
    loadingKey.value = null
  }
}

onMounted(() => fetchStatus())
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>