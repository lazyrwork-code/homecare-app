<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route  = useRoute()
const router = useRouter()

// Deteksi konteks dari route name
const isFromCaregiver = computed(() => route.name === 'RekapCaregiverEdit')

const breadcrumb = computed(() => isFromCaregiver.value
  ? { parent: 'Layanan', page: 'Rekap Caregiver' }
  : { parent: 'Layanan', page: 'Rekap Layanan' }
)

const apiBase = computed(() => {
  if (isFromCaregiver.value) {
    return `/admin/layanan/rekap-caregiver/${route.params.id}/${route.params.serviceId}`
  } else {
    return `/admin/layanan/rekap-layanan/${route.params.serviceId}/caregiver/${route.params.caregiverId}/edit`
  }
})

// ── State ──────────────────────────────────────────────────
const loading = ref(false)
const saving  = ref(false)
const item    = ref(null)

const form = ref({
  custom_price: null,
  is_active:    true,
})

const isLangsung  = computed(() => item.value?.type === 'Layanan Langsung')

// Jika semua paket nonaktif → status dianggap nonaktif (read-only info)
const allPaketNonaktif = computed(() => {
  if (!item.value || isLangsung.value) return false
  const total  = item.value.total_paket        ?? 0
  const aktif  = item.value.total_paket_aktif  ?? 0
  return total > 0 && aktif === 0
})

// Toggle hanya bisa aktif jika tidak semua paket nonaktif
const effectiveStatus = computed(() => {
  if (!isLangsung.value && allPaketNonaktif.value) return false
  return form.value.is_active
})

// ── Format ─────────────────────────────────────────────────
const formatRupiah = (v) =>
  v == null ? '—' : new Intl.NumberFormat('id-ID', {
    style: 'currency', currency: 'IDR', minimumFractionDigits: 0,
  }).format(v)

// ── Fetch ──────────────────────────────────────────────────
const fetchData = async () => {
  loading.value = true
  try {
    const res = await axios.get(apiBase.value)
    item.value  = res.data?.data ?? null
    if (item.value) {
      form.value.custom_price = item.value.custom_price ?? item.value.standard_price ?? null
      form.value.is_active    = isLangsung.value
        ? !!item.value.is_active
        : !!item.value.paket_is_active
    }
  } catch (e) {
    console.error('Gagal load data', e)
  } finally {
    loading.value = false
  }
}

// ── Save ───────────────────────────────────────────────────
const handleSave = async () => {
  saving.value = true
  try {
    await axios.put(apiBase.value, {
      custom_price: form.value.custom_price,
      is_active:    effectiveStatus.value,
    })
    router.back()
  } catch (e) {
    console.error('Gagal simpan', e)
  } finally {
    saving.value = false
  }
}

onMounted(fetchData)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      :parent="breadcrumb.parent"
      :pageTitle="breadcrumb.page"
      currentPageTitle="Ubah Layanan"
    />

    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Ubah Layanan Caregiver">

        <!-- Loading -->
        <div v-if="loading" class="flex items-center justify-center py-16 gap-2 text-sm text-gray-400">
          <svg class="animate-spin h-5 w-5 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
          </svg>
          Memuat data...
        </div>

        <!-- Form -->
        <div v-else-if="item" class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-5 px-1">

          <!-- Layanan -->
          <div>
            <p class="text-xs text-gray-400 mb-1">Layanan</p>
            <p class="text-sm font-medium text-brand-600 dark:text-brand-400">{{ item.name }}</p>
          </div>

          <!-- Tipe -->
          <div>
            <p class="text-xs text-gray-400 mb-1">Tipe Layanan</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">
              {{ isLangsung ? 'Langsung' : 'Paket' }}
            </p>
          </div>

          <!-- Durasi -->
          <div>
            <p class="text-xs text-gray-400 mb-1">Durasi</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">
              {{ item.duration ? `${item.duration} ${item.duration_unit ?? ''}` : '—' }}
            </p>
          </div>

          <!-- Caregiver -->
          <div>
            <p class="text-xs text-gray-400 mb-1">Caregiver</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">
              <span class="text-brand-600 dark:text-brand-400 font-medium">{{ item.caregiver_name }}</span>
              <span v-if="item.caregiver_profession"> – {{ item.caregiver_profession }}</span>
            </p>
          </div>

          <!-- Harga Standar -->
          <div>
            <p class="text-xs text-gray-400 mb-1">Harga Standar</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">
              {{ formatRupiah(item.standard_price) }}
              <span v-if="item.price_unit" class="text-gray-400"> {{ item.price_unit }}</span>
            </p>
          </div>

          <!-- Last Update -->
          <div>
            <p class="text-xs text-gray-400 mb-1">Last Update</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ item.updated_at ?? '—' }}</p>
          </div>

          <!-- Tarif Caregiver -->
          <div>
            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
              Tarif Caregiver<span class="text-error-500">*</span>
            </label>
            <div class="flex">
              <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                Rp
              </span>
              <input
                v-model.number="form.custom_price"
                type="number" min="0"
                class="flex-1 rounded-none border border-gray-300 bg-white px-3 py-2 text-sm text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
              />
              <span class="inline-flex items-center px-3 rounded-r-lg border border-l-0 border-gray-300 bg-gray-50 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                {{ item.price_unit ?? 'Per Jam' }}
              </span>
            </div>
          </div>

          <!-- Status Toggle -->
          <div class="flex items-center gap-3 self-end pb-1">
            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">
              {{ isLangsung ? 'Status Layanan' : 'Status Paket' }}
            </span>
            <span
              class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold"
              :class="effectiveStatus
                ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'"
            >
              {{ effectiveStatus ? 'AKTIF' : 'NONAKTIF' }}
            </span>
            <button
              type="button"
              @click="!allPaketNonaktif && (form.is_active = !form.is_active)"
              :disabled="allPaketNonaktif"
              :class="[
                effectiveStatus ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-600',
                allPaketNonaktif ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
              ]"
              class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none"
            >
              <span
                :class="effectiveStatus ? 'translate-x-6' : 'translate-x-1'"
                class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
              />
            </button>
            <!-- Info jika semua paket nonaktif -->
            <span v-if="allPaketNonaktif" class="text-[10px] text-error-500">
              Semua paket nonaktif
            </span>
          </div>

          <!-- Actions -->
          <div class="col-span-full flex justify-end gap-3 pt-2">
            <button
              type="button"
              @click="router.back()"
              class="rounded-lg border border-gray-300 bg-white px-5 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="handleSave"
              :disabled="saving"
              class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-60 transition"
            >
              {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>

        </div>

        <!-- Not found -->
        <div v-else class="py-12 text-center text-sm text-gray-400">Data tidak ditemukan.</div>

      </ComponentCard>
    </div>
  </AdminLayout>
</template>