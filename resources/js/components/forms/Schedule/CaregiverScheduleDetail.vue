<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route  = useRoute()
const userId = route.params.id

// ── State ─────────────────────────────────────────────────
const loading   = ref(false)
const error     = ref('')
const caregiver = ref(null)
const showDetail = ref(true)

// ── Fetch ─────────────────────────────────────────────────
const initHiddenDays = () => {
  if (!caregiver.value) return
  const map = {}
  Object.values(caregiver.value.schedule).forEach(day => {
    if (!day.is_active && day.shifts.length) map[day.day] = true 
  })
  hiddenDays.value = map
}

const fetchDetail = async () => {
  loading.value = true
  error.value   = ''
  try {
    const res       = await axios.get(`/admin/caregiver-schedules/${userId}`)
    caregiver.value = res.data?.data ?? null
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat detail jadwal.'
  } finally {
    loading.value = false
  }
  initHiddenDays()
}

onMounted(fetchDetail)

// ── Computed ──────────────────────────────────────────────
const scheduleList = computed(() =>
  caregiver.value ? Object.values(caregiver.value.schedule) : []
)

const activeShiftCount = (day) =>
  day.shifts.filter(s => s.is_active).length

// ── Toggle caregiver (global) ─────────────────────────────
const toggleCaregiverModal = ref({ show: false, loading: false, error: '' })

const openToggleCaregiverModal = () => {
  toggleCaregiverModal.value = { show: true, loading: false, error: '' }
}

const confirmToggleCaregiver = async () => {
  toggleCaregiverModal.value.loading = true
  toggleCaregiverModal.value.error   = ''
  try {
    await axios.patch(`/admin/caregiver-schedules/${userId}/toggle`)
    await fetchDetail()
    toggleCaregiverModal.value.show = false
  } catch (e) {
    toggleCaregiverModal.value.error = e.response?.data?.message || 'Gagal mengubah status.'
  } finally {
    toggleCaregiverModal.value.loading = false
  }
}

// ── Toggle visibility hari (hanya UI, bukan API) ──────────
const hiddenDays = ref({})
const toggleDayVisibility = (day) => {
  hiddenDays.value[day] = !hiddenDays.value[day]
}
const isDayHidden = (day) => !!hiddenDays.value[day]

// ── Toggle hari (API) ─────────────────────────────────────
const toggleDayModal = ref({ show: false, day: null, loading: false, error: '' })

const openToggleDayModal = (day) => {
  toggleDayModal.value = { show: true, day, loading: false, error: '' }
}

const confirmToggleDay = async () => {
  const day = toggleDayModal.value.day
  toggleDayModal.value.loading = true
  toggleDayModal.value.error   = ''
  try {
    await axios.patch(`/admin/caregiver-schedules/${userId}/days/${day.day}/toggle`)
    await fetchDetail()
    toggleDayModal.value.show = false
  } catch (e) {
    toggleDayModal.value.error = e.response?.data?.message || 'Gagal mengubah status hari.'
  } finally {
    toggleDayModal.value.loading = false
  }
}

// ── Toggle shift ──────────────────────────────────────────
const toggleShiftModal = ref({ show: false, shift: null, day: null, loading: false, error: '' })

const openToggleShiftModal = (shift, day) => {
  toggleShiftModal.value = { show: true, shift, day, loading: false, error: '' }
}

const confirmToggleShift = async () => {
  const { shift } = toggleShiftModal.value
  toggleShiftModal.value.loading = true
  toggleShiftModal.value.error   = ''
  try {
    await axios.patch(`/admin/caregiver-schedules/${userId}/shifts/${shift.id}/toggle`)
    await fetchDetail()
    toggleShiftModal.value.show = false
  } catch (e) {
    toggleShiftModal.value.error = e.response?.data?.message || 'Gagal mengubah status shift.'
  } finally {
    toggleShiftModal.value.loading = false
  }
}

// ── Hapus shift ───────────────────────────────────────────
const deleteShiftModal = ref({ show: false, shift: null, day: null, loading: false, error: '' })

const openDeleteShiftModal = (shift, day) => {
  deleteShiftModal.value = { show: true, shift, day, loading: false, error: '' }
}

const confirmDeleteShift = async () => {
  const { shift } = deleteShiftModal.value
  deleteShiftModal.value.loading = true
  deleteShiftModal.value.error   = ''
  try {
    await axios.delete(`/admin/caregiver-schedules/${userId}/${shift.id}`)
    await fetchDetail()
    deleteShiftModal.value.show = false
  } catch (e) {
    deleteShiftModal.value.error = e.response?.data?.message || 'Gagal menghapus shift.'
  } finally {
    deleteShiftModal.value.loading = false
  }
}

// ── Helpers ───────────────────────────────────────────────
const formatTime = (t) => t?.slice(0, 5) ?? '—'

</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Jadwal Caregiver"
      pageTitle="Daftar Jadwal"
      currentPageTitle="Detail Jadwal"
    />

    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="loading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-7 w-7 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ error }}
      </div>

      <template v-else-if="caregiver">

        <!-- Card: Informasi Pengguna -->
        <ComponentCard title="Informasi Pengguna">
          <template #header-action>
            <button
              @click="showDetail = !showDetail"
              class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 transition"
            >
              {{ showDetail ? 'Sembunyikan Detail' : 'Lihat Detail' }}
            </button>
          </template>

          <div class="flex items-start gap-4">
            <!-- Foto -->
            <div class="w-14 h-14 rounded-full overflow-hidden shrink-0 ring-2 ring-gray-100 dark:ring-gray-700">
              <img
                v-if="caregiver.profile_photo_path"
                :src="caregiver.profile_photo_path"
                :alt="caregiver.name"
                class="w-full h-full object-cover"
              />
            </div>

            <div class="min-w-0 flex-1">
              <!-- Nama + badge status akun -->
              <div class="flex items-center gap-2 flex-wrap">
                <p class="font-semibold text-gray-800 text-sm dark:text-white/90">{{ caregiver.name }}</p>
                <span
                  class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium"
                  :class="caregiver.status === 'active'
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : caregiver.status === 'pending'
                    ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-500'
                    : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                >
                  {{ caregiver.status === 'active' ? 'Aktif' : caregiver.status === 'pending' ? 'Pending' : 'Nonaktif' }}
                </span>
              </div>

              <!-- Profesi -->
              <p class="text-xs text-gray-400 mt-0.5">{{ caregiver.profession ?? '—' }}</p>

              <!-- Bidang Keahlian -->
              <div class="mt-2.5">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-1.5">Bidang Keahlian</p>
                <div v-if="caregiver.bidang_keahlian?.length" class="flex flex-wrap gap-1.5">
                  <span
                    v-for="keahlian in caregiver.bidang_keahlian"
                    :key="keahlian"
                    class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400"
                  >
                    {{ keahlian }}
                  </span>
                </div>
                <p v-else class="text-xs text-gray-400">—</p>
              </div>
            </div>
          </div>
        </ComponentCard>

        <!-- Card: Detail Jadwal -->
        <ComponentCard v-if="showDetail">

          <!-- Header -->
          <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100 dark:border-gray-800">
            <h5 class="text-sm font-semibold text-gray-800 dark:text-white/90">Detail Jadwal</h5>
            <button
              @click="router.push(`/jadwal-caregiver/${userId}/tambah`)"
              class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-brand-600 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
              </svg>
              Tambah Shift
            </button>
          </div>

          <!-- Status Jadwal Global -->
          <div class="flex items-center gap-3 pb-5 mb-6 border-b border-gray-100 dark:border-gray-800">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Status Jadwal Caregiver</span>
            <span
              class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium"
              :class="caregiver.is_active
                ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
            >
              {{ caregiver.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
            <button
              type="button"
              @click="openToggleCaregiverModal"
              :class="caregiver.is_active ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700'"
              class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full transition-colors duration-200 focus:outline-none"
            >
              <span
                :class="caregiver.is_active ? 'translate-x-4' : 'translate-x-0.5'"
                class="inline-block h-4 w-4 mt-0.5 rounded-full bg-white shadow transition-transform duration-200"
              ></span>
            </button>
          </div>

          <!-- Daftar Hari -->
          <div class="space-y-6">
            <div v-for="day in scheduleList" :key="day.day">

              <!-- Header Hari -->
              <div class="flex items-center justify-between mb-3">
                <div class="flex items-center gap-2 flex-wrap">
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ day.day_label }}</h3>
                  <span class="text-xs text-gray-400">· {{ activeShiftCount(day) }}/{{ day.shifts.length }} Shift Aktif</span>
                  <button
                    v-if="day.shifts.length"
                    type="button"
                    @click="openToggleDayModal(day)"
                    :class="day.is_active ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700'"
                    class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full transition-colors duration-200 focus:outline-none"
                  >
                    <span
                      :class="day.is_active ? 'translate-x-4' : 'translate-x-0.5'"
                      class="inline-block h-4 w-4 mt-0.5 rounded-full bg-white shadow transition-transform duration-200"
                    ></span>
                  </button>
                </div>

                <!-- Tombol collapse untuk semua hari yang punya shift -->
                <button
                  v-if="!day.is_active && day.shifts.length"
                  @click="toggleDayVisibility(day.day)"
                  class="text-xs text-brand-500 hover:text-brand-600 font-medium transition shrink-0"
                >
                  {{ isDayHidden(day.day) ? 'Lihat Jadwal' : 'Sembunyikan Jadwal' }}
                </button>
              </div>

              <!-- Tabel Shift -->
              <div
                v-if="!isDayHidden(day.day)"
                class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"
              >
                <table v-if="day.shifts.length" class="min-w-full">
                  <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-white/[0.02]">
                      <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 dark:text-gray-400 w-1/3">Jam</th>
                      <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 dark:text-gray-400 w-1/4">Status</th>
                      <th class="px-4 py-2.5 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Aksi</th>
                    </tr>
                  </thead>
                  <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <tr
                      v-for="shift in day.shifts"
                      :key="shift.id"
                      :class="!shift.is_active ? 'opacity-50' : ''"
                    >
                      <!-- Jam -->
                      <td class="px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">
                        {{ formatTime(shift.start_time) }} – {{ formatTime(shift.end_time) }}
                      </td>

                      <!-- Status -->
                      <td class="px-4 py-3">
                        <span
                          class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium"
                          :class="shift.is_active
                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                            : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                        >
                          {{ shift.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                      </td>

                      <!-- Aksi -->
                      <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                          <button
                            @click="router.push(`/jadwal-caregiver/${userId}/ubah/${shift.id}`)"
                            class="text-xs font-medium text-brand-500 hover:text-brand-600 transition"
                          >
                            Ubah
                          </button>
                          <span class="text-gray-300 dark:text-gray-700">·</span>
                          <button
                            @click="openDeleteShiftModal(shift, day)"
                            class="text-xs font-medium text-error-500 hover:text-error-600 transition"
                          >
                            Hapus
                          </button>
                          <span class="text-gray-300 dark:text-gray-700">·</span>
                          <button
                            @click="openToggleShiftModal(shift, day)"
                            class="text-xs font-medium text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition"
                          >
                            {{ shift.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                          </button>
                        </div>
                      </td>
                    </tr>
                  </tbody>
                </table>

                <p v-else class="px-4 py-6 text-center text-xs text-gray-400">
                  Tidak ada jadwal
                </p>
              </div>

            </div>
          </div>
        </ComponentCard>

      </template>
    </div>

    <!-- Modal: Toggle Caregiver -->
    <Teleport to="body">
      <div v-if="toggleCaregiverModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="toggleCaregiverModal.show = false"/>
        <div class="relative z-10 mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-warning-50 dark:bg-warning-500/10">
              <svg class="h-6 w-6 text-warning-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">
              {{ caregiver?.is_active ? 'Nonaktifkan' : 'Aktifkan' }} Semua Jadwal
            </h3>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin 
              {{ caregiver?.is_active ? 'menonaktifkan' : 'mengaktifkan' }}.
              <span class="font-medium text-gray-700 dark:text-gray-300">{{ caregiver?.name }}</span>
              ? Semua jadwal 
              {{ caregiver?.is_active ? 'tidak akan' : 'akan' }} 
              tersedia untuk pemesanan
            </p>
          </div>
          <div v-if="toggleCaregiverModal.error" class="mt-3 rounded-lg bg-error-50 px-3 py-2 text-xs text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ toggleCaregiverModal.error }}
          </div>
          <div class="mt-5 flex gap-3">
            <button
              @click="toggleCaregiverModal.show = false"
              :disabled="toggleCaregiverModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              @click="confirmToggleCaregiver"
              :disabled="toggleCaregiverModal.loading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2 text-xs font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
            >
              <span v-if="toggleCaregiverModal.loading" class="flex items-center justify-center gap-1.5">
                <svg class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Konfirmasi</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal: Toggle Hari -->
    <Teleport to="body">
      <div v-if="toggleDayModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="toggleDayModal.show = false"/>
        <div class="relative z-10 mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-warning-50 dark:bg-warning-500/10">
              <svg class="h-6 w-6 text-warning-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">
              {{ toggleDayModal.day?.is_active ? 'Nonaktifkan' : 'Aktifkan' }} Hari 
              <!-- Jadwal {{ toggleDayModal.day?.day_label }} -->
            </h3>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin  
              {{ toggleDayModal.day?.is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }}
              shift pada 
              <span class="font-medium text-gray-700 dark:text-gray-300">
                {{ toggleDayModal.day?.day_label }}</span>? {{ toggleDayModal.day?.is_active ? 'Semua shift pada hari ini tidak akan tersedia untuk pemesanan.' : ' Shift pada hari ini dapat kembali digunakan.' }}
            </p>
          </div>
          <div v-if="toggleDayModal.error" class="mt-3 rounded-lg bg-error-50 px-3 py-2 text-xs text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ toggleDayModal.error }}
          </div>
          <div class="mt-5 flex gap-3">
            <button
              @click="toggleDayModal.show = false"
              :disabled="toggleDayModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              @click="confirmToggleDay"
              :disabled="toggleDayModal.loading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2 text-xs font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
            >
              <span v-if="toggleDayModal.loading" class="flex items-center justify-center gap-1.5">
                <svg class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Aktifkan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal: Toggle Shift -->
    <Teleport to="body">
      <div v-if="toggleShiftModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="toggleShiftModal.show = false"/>
        <div class="relative z-10 mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-warning-50 dark:bg-warning-500/10">
              <svg class="h-6 w-6 text-warning-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">
              {{ toggleShiftModal.shift?.is_active ? 'Nonaktifkan' : 'Aktifkan' }} Shift
            </h3>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin  
              {{ toggleShiftModal.shift?.is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }}. 
              shift pada 
              <span class="font-medium text-gray-700 dark:text-gray-300">{{ toggleShiftModal.day?.day_label }}, </span>
              <span class="font-medium text-gray-700 dark:text-gray-300">
                {{ formatTime(toggleShiftModal.shift?.start_time) }} – {{ formatTime(toggleShiftModal.shift?.end_time) }}
              </span>
              Shift ini  
              {{ toggleShiftModal.shift?.is_active ? 'tidak akan' : 'akan' }} tersedia untuk pemesanan. 
              shift pada 
            </p>
          </div>
          <div v-if="toggleShiftModal.error" class="mt-3 rounded-lg bg-error-50 px-3 py-2 text-xs text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ toggleShiftModal.error }}
          </div>
          <div class="mt-5 flex gap-3">
            <button
              @click="toggleShiftModal.show = false"
              :disabled="toggleShiftModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              @click="confirmToggleShift"
              :disabled="toggleShiftModal.loading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2 text-xs font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
            >
              <span v-if="toggleShiftModal.loading" class="flex items-center justify-center gap-1.5">
                <svg class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Konfirmasi</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal: Hapus Shift -->
    <Teleport to="body">
      <div v-if="deleteShiftModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="deleteShiftModal.show = false"/>
        <div class="relative z-10 mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-6 w-6 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Hapus Shift</h3>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
              Apakah Anda yakin ingin menghapus shift pada
              <span class="font-medium text-gray-700 dark:text-gray-300">{{ deleteShiftModal.day?.day_label }}, </span>
              <span class="font-medium text-gray-700 dark:text-gray-300">
                {{ formatTime(deleteShiftModal.shift?.start_time) }} – {{ formatTime(deleteShiftModal.shift?.end_time) }}
              </span>
              ? Shift yang dihapus tidak dapat dikembalikan
            </p>
          </div>
          <div v-if="deleteShiftModal.error" class="mt-3 rounded-lg bg-error-50 px-3 py-2 text-xs text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteShiftModal.error }}
          </div>
          <div class="mt-5 flex gap-3">
            <button
              @click="deleteShiftModal.show = false"
              :disabled="deleteShiftModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              @click="confirmDeleteShift"
              :disabled="deleteShiftModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2 text-xs font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deleteShiftModal.loading" class="flex items-center justify-center gap-1.5">
                <svg class="animate-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24">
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