<template>
  <AdminLayout>
    <!-- Bug 3: tambah parentTo -->
    <PageBreadcrumb
      parent="Layanan"
      parentTo="/layanan"
      pageTitle="Layanan"
      currentPageTitle="Detail Layanan"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard>

        <div v-if="loading" class="py-16 text-center text-sm text-gray-400">
          <div class="flex items-center justify-center gap-2">
            <svg class="animate-spin h-5 w-5 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
            Memuat data...
          </div>
        </div>

        <template v-else>
          <!-- Header -->
          <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-2">
              <h2 class="text-base font-semibold text-gray-800 dark:text-white/90">Detail Layanan</h2>
              <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-600 dark:bg-brand-500/10 dark:text-brand-400">
                URUTAN {{ service.order }}
              </span>
            </div>
            <div class="flex items-center gap-2">
              <button
                @click="router.push(`/layanan/${service.id}/edit`)"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ubah
              </button>
              <button
                @click="openDeleteModal"
                class="inline-flex items-center gap-1.5 rounded-lg border border-error-200 px-3 py-1.5 text-sm font-medium text-error-600 hover:bg-error-50 dark:border-error-500/30 dark:text-error-400 dark:hover:bg-error-500/10 transition"
              >
                Hapus
              </button>
            </div>
          </div>

          <!-- Main Card -->
          <div class="rounded-xl border border-gray-200 overflow-hidden dark:border-gray-700">

            <!-- Bug 2: foto tidak di-cover, tampil sesuai ukuran asli -->
            <div
              class="relative bg-gray-100 dark:bg-gray-800 cursor-zoom-in flex items-center justify-center"
              :class="service.thumbnail ? 'min-h-[200px]' : 'h-52'"
              @click="showZoom = true"
            >
              <img
                v-if="service.thumbnail"
                :src="service.thumbnail"
                :alt="service.name"
                class="max-h-[400px] w-auto object-contain py-4"
              />
              <svg v-else class="h-12 w-12 text-gray-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              <span
                class="absolute top-3 right-3 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                :class="service.is_active ? 'bg-success-500 text-white' : 'bg-gray-400 text-white'"
              >
                {{ service.is_active ? 'AKTIF' : 'NONAKTIF' }}
              </span>
            </div>

            <!-- Bug 2: tambah spacing antar section -->
            <div class="px-6 py-6 space-y-6">

              <!-- Nama + Tipe + Petugas -->
              <div class="flex items-start justify-between gap-4">
                <div>
                  <p class="font-semibold text-gray-800 dark:text-white/90 text-lg">{{ service.name }}</p>
                  <p class="text-sm text-gray-400 mt-1">{{ service.type }}</p>
                </div>
                <div class="flex flex-wrap justify-end gap-1.5 shrink-0 max-w-xs">
                  <span
                    v-for="p in parsedCaregivers" :key="p"
                    class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400"
                  >
                    {{ p }}
                  </span>
                </div>
              </div>

              <!-- Deskripsi + Syarat Khusus -->
              <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 pt-4 border-t border-gray-100 dark:border-gray-700">
                <div>
                  <p class="text-xs font-medium text-gray-400 mb-2">Deskripsi</p>
                  <!-- Bug 7: lihat selengkapnya -->
                  <div>
                    <p
                      class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line"
                      :class="{ 'line-clamp-4': !descExpanded }"
                    >
                      {{ service.description || '—' }}
                    </p>
                    <button
                      v-if="service.description && service.description.length > 200"
                      @click="descExpanded = !descExpanded"
                      class="mt-1.5 text-xs font-medium text-brand-500 hover:text-brand-600 transition"
                    >
                      {{ descExpanded ? 'Sembunyikan' : 'Lihat selengkapnya' }}
                    </button>
                  </div>
                </div>
                <div>
                  <p class="text-xs font-medium text-gray-400 mb-2">Syarat Khusus</p>
                  <div>
                    <p
                      class="text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line"
                      :class="{ 'line-clamp-4': !reqExpanded }"
                    >
                      {{ service.special_requirements || '—' }}
                    </p>
                    <button
                      v-if="service.special_requirements && service.special_requirements.length > 200"
                      @click="reqExpanded = !reqExpanded"
                      class="mt-1.5 text-xs font-medium text-brand-500 hover:text-brand-600 transition"
                    >
                      {{ reqExpanded ? 'Sembunyikan' : 'Lihat selengkapnya' }}
                    </button>
                  </div>
                </div>
              </div>

              <!-- Layanan Langsung: Durasi + Harga -->
              <template v-if="service.type === 'Layanan Langsung'">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 pt-4 border-t border-gray-100 dark:border-gray-700">
                  <div>
                    <p class="text-xs font-medium text-gray-400 mb-2">Durasi</p>
                    <p class="text-sm text-gray-800 dark:text-white/90">
                      {{ service.duration ? `${service.duration} ${service.duration_unit}` : '—' }}
                    </p>
                  </div>
                  <div>
                    <p class="text-xs font-medium text-gray-400 mb-2">Harga</p>
                    <p class="text-sm text-gray-800 dark:text-white/90">
                      {{ service.base_price != null ? `${formatRupiah(service.base_price)} ${service.price_unit}` : '—' }}
                    </p>
                  </div>
                </div>
              </template>

              <!-- Layanan Paket -->
              <template v-if="service.type === 'Layanan Paket'">
                <div class="pt-4 border-t border-gray-100 dark:border-gray-700">

                  <!-- Bug 5: harga minimum -->
                  <div class="mb-4">
                    <p class="text-xs font-medium text-gray-400 mb-1">Harga Minimum</p>
                    <p class="text-sm font-semibold text-gray-800 dark:text-white/90">
                      {{ service.min_price != null ? formatRupiah(service.min_price) : '—' }}
                    </p>
                  </div>

                  <p class="text-xs font-medium text-gray-400 mb-3">Daftar Paket</p>

                  <div v-if="!service.packages || service.packages.length === 0" class="py-6 text-center text-sm text-gray-400">
                    Belum ada paket.
                  </div>

                  <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div
                      v-for="pkg in service.packages" :key="pkg.id ?? pkg.name"
                      class="rounded-xl border border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-800/50 space-y-3"
                    >
                      <!-- Nama + Status -->
                      <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold text-sm text-gray-800 dark:text-white/90">{{ pkg.name }}</p>
                        <span
                          class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                          :class="pkg.is_active
                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                            : 'bg-gray-200 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                        >
                          {{ pkg.is_active ? 'AKTIF' : 'NONAKTIF' }}
                        </span>
                      </div>

                      <!-- Bug 5 & 9: urutan deskripsi → durasi → harga -->
                      <div>
                        <!-- Deskripsi paket dengan lihat selengkapnya -->
                        <p
                          class="text-sm text-gray-500 dark:text-gray-400 whitespace-pre-line"
                          :class="{ 'line-clamp-3': !pkg.descExpanded }"
                        >
                          {{ pkg.description || '—' }}
                        </p>
                        <button
                          v-if="pkg.description && pkg.description.length > 120"
                          @click="pkg.descExpanded = !pkg.descExpanded"
                          class="mt-1 text-xs font-medium text-brand-500 hover:text-brand-600 transition"
                        >
                          {{ pkg.descExpanded ? 'Sembunyikan' : 'Lihat selengkapnya' }}
                        </button>
                      </div>

                      <div class="space-y-1 pt-1 border-t border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                          <span class="font-medium text-gray-600 dark:text-gray-300">Durasi:</span>
                          {{ pkg.duration }} {{ pkg.duration_unit }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                          <span class="font-medium text-gray-600 dark:text-gray-300">Harga:</span>
                          {{ formatRupiah(pkg.price) }} {{ pkg.price_unit }}
                        </p>
                      </div>
                    </div>
                  </div>
                </div>
              </template>

            </div>
          </div>
        </template>

      </ComponentCard>
    </div>
  </AdminLayout>

  <Teleport to="body">

    <!-- Modal Hapus -->
    <div v-if="deleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
      <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-center">
          <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
            <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </div>
        </div>
        <div class="text-center">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Layanan?</h3>
          <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            Apakah Anda yakin ingin menghapus
            <span class="font-semibold text-gray-700 dark:text-gray-300">{{ service.name }}</span>?
            <span v-if="deleteModal.canDelete"> Layanan yang sudah digunakan tidak dapat dihapus. Jika belum, akan dihapus permanen.</span>
            <span v-else class="text-warning-600 dark:text-warning-400">Layanan ini pernah digunakan dalam order dan tidak dapat dihapus. Nonaktifkan layanan sebagai gantinya.</span>
          </p>
        </div>
        <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
          {{ deleteModal.error }}
        </div>
        <div class="mt-6 flex gap-3">
          <button type="button" @click="closeDeleteModal" :disabled="deleteModal.loading"
            class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
            Batal
          </button>
          <button v-if="deleteModal.canDelete" type="button" @click="confirmDelete" :disabled="deleteModal.loading"
            class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
            <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
              <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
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

    <!-- Modal Zoom -->
    <div
      v-if="showZoom && service.thumbnail"
      class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/80 cursor-zoom-out"
      @click="showZoom = false"
    >
      <img :src="service.thumbnail" :alt="service.name" class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain shadow-2xl" />
      <button class="absolute top-4 right-4 text-white hover:text-gray-300 transition" @click.stop="showZoom = false">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

  </Teleport>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route  = useRoute()

const loading     = ref(false)
const showZoom    = ref(false)
const service     = ref({})
const descExpanded = ref(false) // Bug 7
const reqExpanded  = ref(false) // Bug 7

const parsedCaregivers = computed(() => {
  const c = service.value.caregivers
  if (!c) return []
  if (Array.isArray(c)) return c
  return c.split(',').map(s => s.trim()).filter(Boolean)
})

const formatRupiah = (value) => {
  if (value == null) return '—'
  return new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', minimumFractionDigits: 0,
  }).format(value)
}

// Load
const loadService = async () => {
  loading.value = true
  try {
    const res = await axios.get(`/admin/layanan/${route.params.id}`)
    const s = res.data.data ?? res.data

    s.thumbnail = s.photo
    if (s.type === 'Layanan Paket') {
      s.packages = (s.options ?? []).map(o => ({
        ...o,
        name:        o.option_name,
        price:       o.base_price,
        descExpanded: false, // Bug 7: per-paket expand state
      }))
    }

    service.value = s
  } catch (e) {
    console.error('Gagal load layanan', e)
  } finally {
    loading.value = false
  }
}

loadService()

// Delete
const deleteModal = ref({ show: false, canDelete: true, loading: false, error: '' })

const openDeleteModal = () => {
  deleteModal.value = { show: true, canDelete: true, loading: false, error: '' }
}
const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}
const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/layanan/${service.value.id}`)
    router.push('/layanan')
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message || 'Gagal menghapus layanan, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}
</script>