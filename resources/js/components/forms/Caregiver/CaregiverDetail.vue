<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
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
      </div>

      <template v-else-if="caregiver">

        <!-- Header Card: Foto + Info Utama -->
        <ComponentCard>
          <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
            <!-- Foto Profil -->
            <div class="shrink-0">
              <img
                :src="caregiver.profile_photo_url || caregiver.profile_photo_path || '/images/user/default.jpg'"
                :alt="caregiver.name"
                class="w-24 h-24 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
              />
            </div>
            <!-- Info -->
            <div class="flex-1 text-center sm:text-left">
              <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ caregiver.name }}</h2>
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver.user?.email || caregiver.email }}</p>
              <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                  <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                  </svg>
                  {{ caregiver.profession }}
                </span>
                <span :class="[
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-medium',
                  caregiver.status === 'active'
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
                ]">
                  {{ caregiver.status === 'active' ? 'Aktif' : caregiver.status }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                  {{ caregiver.gender === 'male' ? '♂ Laki-laki' : '♀ Perempuan' }}
                </span>
              </div>
            </div>
            <!-- Tombol Aksi -->
            <div class="flex gap-2 shrink-0">
              <button
                @click="$router.push(`/caregiver/${caregiver.id}/edit`)"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit
              </button>
              <!-- TOMBOL HAPUS BARU -->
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
                @click="$router.push('/caregiver')"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Kembali
              </button>
            </div>
          </div>
        </ComponentCard>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

          <!-- Informasi Akun -->
          <ComponentCard title="Informasi Akun">
            <dl class="space-y-4">
              <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Email</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.user?.email || caregiver.email || '-' }}</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Data Diri -->
          <ComponentCard title="Data Diri">
            <dl class="space-y-4">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">NIK</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 font-mono">{{ caregiver.nik || '-' }}</dd>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jenis Kelamin</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.gender === 'male' ? 'Laki-laki' : caregiver.gender === 'female' ? 'Perempuan' : '-' }}</dd>
                </div>
              </div>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tempat Lahir</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.birth_place || '-' }}</dd>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tanggal Lahir</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ formatDate(caregiver.birth_date) }}</dd>
                </div>
              </div>
              <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Profesi</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.profession || '-' }}</dd>
              </div>
              <div v-if="caregiver.description">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Deskripsi</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.description }}</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Alamat Rumah -->
          <ComponentCard title="Alamat Rumah">
            <dl class="space-y-4">
              <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Alamat</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.home_address || '-' }}</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Tempat Kerja -->
          <ComponentCard title="Tempat Kerja (Fasyankes)">
            <dl class="space-y-4">
              <div v-if="caregiver.work_fasyankes_name">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama Fasyankes</dt>
                <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ caregiver.work_fasyankes_name }}</dd>
              </div>
              <div v-if="caregiver.work_fasyankes_type">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jenis Sarana</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_fasyankes_type }}</dd>
              </div>
              <div v-if="caregiver.work_fasyankes_id">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kode SatuSehat</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 font-mono">{{ caregiver.work_fasyankes_id }}</dd>
              </div>
              <div v-if="caregiver.work_address">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Alamat</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.work_address }}</dd>
              </div>
              <div v-if="!caregiver.work_fasyankes_name && !caregiver.work_address">
                <dd class="text-sm text-gray-400">-</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Dokumen & Foto -->
          <ComponentCard title="Dokumen & Foto" class="sm:col-span-2">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">

              <!-- Foto Profil -->
              <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Foto Profil</p>
                <div v-if="caregiver.profile_photo_url || caregiver.profile_photo_path" class="relative group">
                  <img
                    :src="caregiver.profile_photo_url || caregiver.profile_photo_path"
                    alt="Foto Profil"
                    class="w-full h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  />
                  <a
                    :href="caregiver.profile_photo_url || caregiver.profile_photo_path"
                    target="_blank"
                    class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity"
                  >
                    <span class="text-white text-xs font-medium">Lihat Penuh</span>
                  </a>
                </div>
                <p v-else class="text-sm text-gray-400">-</p>
              </div>

              <!-- Foto KTP -->
              <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Foto KTP</p>
                <div v-if="caregiver.ktp_photo_url || caregiver.ktp_photo_path" class="relative group">
                  <img
                    :src="caregiver.ktp_photo_url || caregiver.ktp_photo_path"
                    alt="Foto KTP"
                    class="w-full h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  />
                  <a
                    :href="caregiver.ktp_photo_url || caregiver.ktp_photo_path"
                    target="_blank"
                    class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity"
                  >
                    <span class="text-white text-xs font-medium">Lihat Penuh</span>
                  </a>
                </div>
                <p v-else class="text-sm text-gray-400">-</p>
              </div>

              <!-- Dokumen -->
              <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Dokumen</p>
                <div v-if="caregiver.document_url || caregiver.document_path">
                  <!-- Kalau PDF/DOC: tampil link download -->
                  <a
                    :href="caregiver.document_url || caregiver.document_path"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Buka Dokumen
                  </a>
                </div>
                <p v-else class="text-sm text-gray-400">-</p>
              </div>

            </div>
          </ComponentCard>

        </div>
      </template>

    </div>

    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="!deleteLoading && (showDeleteModal = false)" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Caregiver</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus akun
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ caregiver?.name }}</span>?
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
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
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

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route = useRoute()
const router = useRouter()
const currentPageTitle = ref('Detail Caregiver')

const caregiver = ref(null)
const loading = ref(true)
const error = ref('')

const showDeleteModal = ref(false)
const deleteLoading   = ref(false)
const deleteError     = ref('')

const confirmDelete = async () => {
  deleteLoading.value = true
  deleteError.value   = ''
  try {
    await axios.delete(`/api/admin/caregivers/${route.params.id}`)
    router.push('/caregiver')
  } catch (err) {
    deleteError.value = err.response?.data?.message || 'Gagal menghapus caregiver, coba lagi.'
  } finally {
    deleteLoading.value = false
  }
}

onMounted(async () => {
  try {
    const res = await axios.get(`/api/admin/caregivers/${route.params.id}`)
    caregiver.value = res.data.profile || res.data
  } catch (err) {
    error.value = err.response?.data?.message || 'Gagal memuat data caregiver.'
  } finally {
    loading.value = false
  }
})

const formatDate = (dateStr) => {
  if (!dateStr) return '-'
  const date = new Date(dateStr)
  return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}
</script>