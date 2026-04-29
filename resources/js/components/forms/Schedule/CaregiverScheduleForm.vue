<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route  = useRoute()

const userId   = route.params.id
const shiftId  = route.params.shiftId
const isEdit   = computed(() => !!shiftId)

// ── State ─────────────────────────────────────────────────
const pageLoading = ref(false)
const pageError   = ref('')
const submitting  = ref(false)
const errors      = ref({})

const caregiver = ref(null)

const form = ref({
  days:       [], // untuk tambah: multi select
  day:        '', // untuk ubah: single (disabled)
  start_time: '',
  end_time:   '',
  is_active:  true,
})

const DAY_OPTIONS = [
  { value: 'senin',  label: 'Senin' },
  { value: 'selasa', label: 'Selasa' },
  { value: 'rabu',   label: 'Rabu' },
  { value: 'kamis',  label: 'Kamis' },
  { value: 'jumat',  label: 'Jumat' },
  { value: 'sabtu',  label: 'Sabtu' },
  { value: 'minggu', label: 'Minggu' },
]

const DAY_SHORT = {
  senin: 'Sen', selasa: 'Sel', rabu: 'Rab',
  kamis: 'Kam', jumat: 'Jum', sabtu: 'Sab', minggu: 'Min',
}

// ── Fetch caregiver info ──────────────────────────────────
const fetchCaregiver = async () => {
  try {
    const res   = await axios.get(`/admin/caregiver-schedules/${userId}`)
    caregiver.value = res.data?.data ?? null
  } catch (e) {
    pageError.value = e.response?.data?.message || 'Gagal memuat data caregiver.'
  }
}

// ── Fetch shift untuk ubah ────────────────────────────────
const fetchShift = async () => {
  try {
    // ambil dari data caregiver yang sudah di-fetch
    const schedules = caregiver.value?.schedule ?? {}
    for (const day of Object.values(schedules)) {
      const found = day.shifts?.find(s => s.id == shiftId)
      if (found) {
        form.value.day        = day.day
        form.value.start_time = found.start_time?.slice(0, 5) ?? ''
        form.value.end_time   = found.end_time?.slice(0, 5) ?? ''
        form.value.is_active  = found.is_active
        break
      }
    }
  } catch (e) {
    pageError.value = 'Gagal memuat data shift.'
  }
}

onMounted(async () => {
  pageLoading.value = true
  await fetchCaregiver()
  if (isEdit.value) await fetchShift()
  pageLoading.value = false
})

// ── Pilih hari (multi, hanya tambah) ─────────────────────
const showDayDropdown = ref(false)

const toggleDay = (val) => {
  const idx = form.value.days.indexOf(val)
  if (idx === -1) form.value.days.push(val)
  else form.value.days.splice(idx, 1)
}

const removeDay = (val) => {
  form.value.days = form.value.days.filter(d => d !== val)
}

const getDayLabel = (val) => DAY_OPTIONS.find(d => d.value === val)?.label ?? val

// ── Submit ────────────────────────────────────────────────
const submit = async () => {
  errors.value   = {}
  submitting.value = true

  // ── Validasi frontend ──────────────────────────────────
  if (!isEdit.value && !form.value.days.length) {
    errors.value.day = ['Hari wajib dipilih.']
  }
  if (!form.value.start_time) {
    errors.value.start_time = ['Waktu mulai wajib diisi.']
  }
  if (!form.value.end_time) {
    errors.value.end_time = ['Waktu selesai wajib diisi.']
  }
  if (form.value.start_time && form.value.end_time && form.value.start_time >= form.value.end_time) {
    errors.value.end_time = ['Waktu selesai harus lebih dari waktu mulai.']
  }

  if (Object.keys(errors.value).length) {
    submitting.value = false
    return
  }
  
  try {
    if (isEdit.value) {
      // Ubah shift
      await axios.put(`/admin/caregiver-schedules/${userId}/${shiftId}`, {
        day:        form.value.day,
        start_time: form.value.start_time,
        end_time:   form.value.end_time,
      })

      // Toggle status jika berubah
      const schedules = caregiver.value?.schedule ?? {}
      for (const day of Object.values(schedules)) {
        const found = day.shifts?.find(s => s.id == shiftId)
        if (found && found.is_active !== form.value.is_active) {
          await axios.patch(`/admin/caregiver-schedules/${userId}/shifts/${shiftId}/toggle`)
        }
      }
    } else {
      // Tambah shift — loop per hari yang dipilih
      for (const day of form.value.days) {
        await axios.post(`/admin/caregiver-schedules/${userId}`, {
          day,
          start_time: form.value.start_time,
          end_time:   form.value.end_time,
        })
      }
    }

    router.push(`/jadwal-caregiver/${userId}`)
  } catch (e) {
    const data = e.response?.data
    if (data?.errors) errors.value = data.errors
    else errors.value.general = data?.message || 'Gagal menyimpan shift.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Jadwal Caregiver"
      pageTitle="Daftar Jadwal"
      :currentPageTitle="isEdit ? 'Ubah Shift' : 'Tambah Shift'"
    />

    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="pageLoading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-7 w-7 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error halaman -->
      <div v-else-if="pageError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ pageError }}
      </div>

      <template v-else>
        <ComponentCard :title="isEdit ? 'Ubah Shift' : 'Tambah Shift'">

          <!-- Info Pengguna -->
          <div class="pb-5 mb-6 border-b border-gray-100 dark:border-gray-800">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">Pengguna</p>
            <div class="flex items-center gap-3">
              <div class="w-11 h-11 rounded-full overflow-hidden shrink-0 ring-2 ring-gray-100 dark:ring-gray-700">
                <img
                  v-if="caregiver?.profile_photo_url"
                  :src="caregiver.profile_photo_url"
                  :alt="caregiver.name"
                  class="w-full h-full object-cover"
                />
                <div
                  v-else
                  class="w-full h-full bg-brand-100 dark:bg-brand-500/20 flex items-center justify-center text-brand-600 font-semibold text-sm"
                >
                  {{ caregiver?.name?.charAt(0).toUpperCase() }}
                </div>
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <p class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ caregiver?.name }}</p>
                  <span
                    class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-medium"
                    :class="caregiver?.status === 'active'
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                  >
                    {{ caregiver?.status === 'active' ? 'Aktif' : caregiver?.status === 'pending' ? 'Pending' : 'Nonaktif' }}
                  </span>
                </div>
                <p class="text-xs text-gray-400 mt-0.5">
                  {{ caregiver?.profession ?? '—' }}
                </p>
              </div>
            </div>
          </div>

          <!-- Form -->
          <div class="space-y-5">

            <!-- Error general -->
            <div v-if="errors.general" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ errors.general }}
            </div>

            <!-- Row: Hari + Status Shift -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-start">

              <!-- Hari -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Hari <span class="text-error-500">*</span>
                </label>

                <!-- Ubah: input disabled -->
                <div v-if="isEdit" class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-4 flex items-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                  {{ getDayLabel(form.day) }}
                </div>

                <!-- Tambah: multi select -->
                <div v-else class="relative">
                  <div
                    @click="showDayDropdown = !showDayDropdown"
                    class="min-h-11 w-full rounded-lg border px-3 py-2 flex flex-wrap items-center gap-1.5 cursor-pointer transition"
                    :class="errors.day
                      ? 'border-error-300 focus-within:ring-error-500/10'
                      : 'border-gray-300 dark:border-gray-700'"
                  >
                    <template v-if="form.days.length">
                      <span
                        v-for="d in form.days" :key="d"
                        class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400"
                      >
                        {{ getDayLabel(d) }}
                        <button
                          type="button"
                          @click.stop="removeDay(d)"
                          class="hover:text-error-500"
                        >✕</button>
                      </span>
                    </template>
                    <span v-else class="text-sm text-gray-400">Pilih hari...</span>

                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-gray-400 ml-auto shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                  </div>

                  <!-- Dropdown hari -->
                  <div
                    v-if="showDayDropdown"
                    class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900"
                  >
                    <button
                      v-for="opt in DAY_OPTIONS" :key="opt.value"
                      type="button"
                      @click="toggleDay(opt.value)"
                      class="flex w-full items-center justify-between px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800 transition"
                    >
                      {{ opt.label }}
                      <svg
                        v-if="form.days.includes(opt.value)"
                        class="h-4 w-4 text-brand-500"
                        fill="none" viewBox="0 0 24 24" stroke="currentColor"
                      >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                      </svg>
                    </button>
                  </div>
                </div>

                <p v-if="errors.day" class="mt-1 text-xs text-error-500">{{ errors.day[0] }}</p>
              </div>

              <!-- Status Shift -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status Shift</label>
                <div class="flex items-center gap-3 h-11">
                  <span
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-wide"
                    :class="form.is_active
                      ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400'
                      : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                  >
                    {{ form.is_active ? 'AKTIF' : 'NONAKTIF' }}
                  </span>
                  <button
                    type="button"
                    @click="form.is_active = !form.is_active"
                    :class="form.is_active ? 'bg-brand-500' : 'bg-gray-300 dark:bg-gray-700'"
                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full transition-colors duration-200 focus:outline-none"
                  >
                    <span
                      :class="form.is_active ? 'translate-x-5' : 'translate-x-0.5'"
                      class="inline-block h-5 w-5 mt-0.5 rounded-full bg-white shadow transition-transform duration-200"
                    ></span>
                  </button>
                </div>
              </div>

            </div>

            <!-- Row: Waktu Mulai + Waktu Selesai -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

              <!-- Waktu Mulai -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Waktu Mulai <span class="text-error-500">*</span>
                </label>
                <input
                  v-model="form.start_time"
                  type="time"
                  class="h-11 w-full rounded-lg border px-4 text-sm text-gray-800 focus:outline-none focus:ring-2 transition dark:bg-gray-900 dark:text-white/90"
                  :class="errors.start_time
                    ? 'border-error-300 focus:ring-error-500/10'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                />
                <p v-if="errors.start_time" class="mt-1 text-xs text-error-500">{{ errors.start_time[0] }}</p>
              </div>

              <!-- Waktu Selesai -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Waktu Selesai <span class="text-error-500">*</span>
                </label>
                <input
                  v-model="form.end_time"
                  type="time"
                  class="h-11 w-full rounded-lg border px-4 text-sm text-gray-800 focus:outline-none focus:ring-2 transition dark:bg-gray-900 dark:text-white/90"
                  :class="errors.end_time
                    ? 'border-error-300 focus:ring-error-500/10'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                />
                <p v-if="errors.end_time" class="mt-1 text-xs text-error-500">{{ errors.end_time[0] }}</p>
              </div>

            </div>

            <!-- Tombol Aksi -->
            <div class="flex justify-end gap-3 pt-2">
              <button
                type="button"
                @click="router.push(`/jadwal-caregiver/${userId}`)"
                :disabled="submitting"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
              >
                Batal
              </button>
              <button
                type="button"
                @click="submit"
                :disabled="submitting"
                class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                <span v-if="submitting" class="flex items-center gap-2">
                  <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  Menyimpan...
                </span>
                <span v-else>Simpan</span>
              </button>
            </div>

          </div>
        </ComponentCard>
      </template>
    </div>
  </AdminLayout>
</template>