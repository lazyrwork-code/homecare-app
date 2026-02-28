<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route = useRoute()
const router = useRouter()

const currentPageTitle = ref('Edit Pasien')
const pageLoading = ref(false)
const pageError = ref('')
const submitLoading = ref(false)
const generalError = ref('')
const errors = ref({})

const patient = ref(null)
const user = ref(null)

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

const form = ref({
  nama: '',
  tanggal_lahir: '',
  jenis_kelamin: '',
  hubungan_pasien: '',
  catatan_umum: '',
})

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

    if (patient.value) {
      form.value = {
        nama: patient.value.nama,
        tanggal_lahir: patient.value.tanggal_lahir,
        jenis_kelamin: patient.value.jenis_kelamin,
        hubungan_pasien: patient.value.hubungan_pasien,
        catatan_umum: patient.value.catatan_umum || '',
      }
    }
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data pasien.'
  } finally {
    pageLoading.value = false
  }
})

// ───── Validators ─────
const validateNama = () => {
  if (!form.value.nama) errors.value.nama = 'Nama pasien wajib diisi.'
  else if (form.value.nama.length > 255) errors.value.nama = 'Nama maksimal 255 karakter.'
  else delete errors.value.nama
}

const validateTanggalLahir = () => {
  if (!form.value.tanggal_lahir) errors.value.tanggal_lahir = 'Tanggal lahir wajib diisi.'
  else delete errors.value.tanggal_lahir
}

const validateJenisKelamin = () => {
  if (!form.value.jenis_kelamin) errors.value.jenis_kelamin = 'Jenis kelamin wajib dipilih.'
  else delete errors.value.jenis_kelamin
}

const validateHubungan = () => {
  if (!form.value.hubungan_pasien) errors.value.hubungan_pasien = 'Hubungan pasien wajib diisi.'
  else if (form.value.hubungan_pasien.length > 100) errors.value.hubungan_pasien = 'Maks 100 karakter.'
  else delete errors.value.hubungan_pasien
}

const validateCatatan = () => {
  if (form.value.catatan_umum && form.value.catatan_umum.length > 1000) errors.value.catatan_umum = 'Maks 1000 karakter.'
  else delete errors.value.catatan_umum
}

const validateAll = () => {
  validateNama()
  validateTanggalLahir()
  validateJenisKelamin()
  validateHubungan()
  validateCatatan()
  return Object.keys(errors.value).length === 0
}

// ───── Submit ─────
const handleSubmit = async () => {
  if (!validateAll()) return
  submitLoading.value = true
  generalError.value = ''
  try {
    await axios.put(`/api/admin/patient-data/${patient.value.id}`, form.value)
    router.push({ path: `/patient/${patient.value.id}`, query: { user_id: route.query.user_id } })
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    submitLoading.value = false
  }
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
            <div class="flex gap-2 sm:ml-auto shrink-0">
              <button
                type="button"
                @click="handleSubmit"
                :disabled="submitLoading"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                <svg v-if="submitLoading" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                {{ submitLoading ? 'Menyimpan...' : 'Simpan' }}
              </button>
              <button
                type="button"
                @click="router.back()"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Batal
              </button>
            </div>
          </div>
        </ComponentCard>

        <!-- Error umum -->
        <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
          {{ generalError }}
        </div>

        <!-- Form -->
        <form @submit.prevent="handleSubmit">
          <ComponentCard title="Informasi Pasien">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

              <!-- Nama -->
              <div class="sm:col-span-2">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                  Nama Pasien <span class="text-error-500">*</span>
                </label>
                <input
                  v-model="form.nama"
                  type="text"
                  placeholder="Masukkan nama pasien"
                  maxlength="255"
                  @input="validateNama"
                  @blur="validateNama"
                  :class="errors.nama ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="errors.nama" class="mt-1 text-xs text-error-500">{{ errors.nama }}</p>
              </div>

              <!-- Tanggal Lahir -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                  Tanggal Lahir <span class="text-error-500">*</span>
                </label>
                <div class="relative mt-1">
                  <flat-pickr
                    v-model="form.tanggal_lahir"
                    :config="flatpickrConfig"
                    placeholder="Pilih tanggal lahir"
                    @on-change="validateTanggalLahir"
                    :class="errors.tanggal_lahir ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <span class="absolute text-gray-500 -translate-y-1/2 pointer-events-none right-3 top-1/2 dark:text-gray-400">
                    <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" fill="" />
                    </svg>
                  </span>
                </div>
                <p v-if="errors.tanggal_lahir" class="mt-1 text-xs text-error-500">{{ errors.tanggal_lahir }}</p>
              </div>

              <!-- Jenis Kelamin -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                  Jenis Kelamin <span class="text-error-500">*</span>
                </label>
                <div class="relative mt-1">
                  <select
                    v-model="form.jenis_kelamin"
                    @change="validateJenisKelamin"
                    :class="[
                      errors.jenis_kelamin ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      form.jenis_kelamin ? 'text-gray-800 dark:text-white/90' : 'text-gray-400'
                    ]"
                    class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:placeholder:text-white/30"
                  >
                    <option value="" disabled>Pilih jenis kelamin</option>
                    <option value="laki-laki" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Laki-laki</option>
                    <option value="perempuan" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Perempuan</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500 dark:text-gray-400">
                    <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="errors.jenis_kelamin" class="mt-1 text-xs text-error-500">{{ errors.jenis_kelamin }}</p>
              </div>

              <!-- Hubungan Pasien -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                  Hubungan Pasien <span class="text-error-500">*</span>
                </label>
                <input
                  v-model="form.hubungan_pasien"
                  type="text"
                  placeholder="Contoh: Anak, Istri, Orang Tua"
                  maxlength="100"
                  @input="validateHubungan"
                  @blur="validateHubungan"
                  :class="errors.hubungan_pasien ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <div class="flex justify-between mt-1">
                  <p v-if="errors.hubungan_pasien" class="text-xs text-error-500">{{ errors.hubungan_pasien }}</p>
                  <p :class="form.hubungan_pasien.length >= 100 ? 'text-error-500' : 'text-gray-400'" class="text-xs ml-auto">{{ form.hubungan_pasien.length }}/100</p>
                </div>
              </div>

              <!-- Catatan Umum -->
              <div class="sm:col-span-2">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                  Catatan Umum <span class="normal-case font-normal text-gray-400">(opsional)</span>
                </label>
                <textarea
                  v-model="form.catatan_umum"
                  rows="4"
                  placeholder="Catatan tambahan tentang pasien"
                  @input="validateCatatan"
                  @blur="validateCatatan"
                  :class="errors.catatan_umum ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="mt-1 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 resize-none"
                />
                <div class="flex justify-between mt-1">
                  <p v-if="errors.catatan_umum" class="text-xs text-error-500">{{ errors.catatan_umum }}</p>
                  <p :class="(form.catatan_umum?.length ?? 0) >= 1000 ? 'text-error-500' : 'text-gray-400'" class="text-xs ml-auto">{{ form.catatan_umum?.length ?? 0 }}/1000</p>
                </div>
              </div>

            </div>
          </ComponentCard>
        </form>

      </template>

    </div>
  </AdminLayout>
</template>