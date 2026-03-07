<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import ComponentCard from '@/components/common/ComponentCard.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'

const route = useRoute()
const router = useRouter()
const user = ref(null)

const pageLoading = ref(false)
const pageError = ref('')
const submitLoading = ref(false)
const generalError = ref('')
const errors = ref({})

const address = ref(null)

const form = ref({
  label: '',
  street_address: '',
  district: '',
  sub_district: '',
  city: '',
  province: '',
  postal_code: '',
  country: 'Indonesia',
  notes: '',
  is_primary: false,
})

// ───── Mode manual per field ─────
const manualMode = ref({
  province: false,
  city: false,
  district: false,
  sub_district: false,
})

const toggleManual = (field) => {
  manualMode.value[field] = !manualMode.value[field]
  if (field === 'province') {
    form.value.province = ''
    form.value.city = ''
    form.value.district = ''
    form.value.sub_district = ''
    selectedCodes.value = { province: '', city: '', district: '', village: '' }
    options.value = { provinces: options.value.provinces, cities: [], districts: [], villages: [] }
    manualMode.value.city = false
    manualMode.value.district = false
    manualMode.value.sub_district = false
  } else if (field === 'city') {
    form.value.city = ''
    form.value.district = ''
    form.value.sub_district = ''
    selectedCodes.value.city = ''
    selectedCodes.value.district = ''
    selectedCodes.value.village = ''
    options.value.cities = []
    options.value.districts = []
    options.value.villages = []
    manualMode.value.district = false
    manualMode.value.sub_district = false
  } else if (field === 'district') {
    form.value.district = ''
    form.value.sub_district = ''
    selectedCodes.value.district = ''
    selectedCodes.value.village = ''
    options.value.districts = []
    options.value.villages = []
    manualMode.value.sub_district = false
  } else if (field === 'sub_district') {
    form.value.sub_district = ''
    selectedCodes.value.village = ''
    options.value.villages = []
  }
}

// ───── SatuSehat Cascade ─────
const selectedCodes = ref({ province: '', city: '', district: '', village: '' })
const options = ref({ provinces: [], cities: [], districts: [], villages: [] })
const loadings = ref({ provinces: false, cities: false, districts: false, villages: false })

const loadProvinces = async () => {
  loadings.value.provinces = true
  try {
    const res = await axios.get('/api/satusehat/provinsi')
    options.value.provinces = res.data?.data ?? []
  } catch {
    options.value.provinces = []
  } finally {
    loadings.value.provinces = false
  }
}

const onProvinceSelect = async (e) => {
  const selected = options.value.provinces.find((p) => p.code === e.target.value)
  if (!selected) return
  selectedCodes.value.province = selected.code
  form.value.province = selected.name
  form.value.city = ''
  form.value.district = ''
  form.value.sub_district = ''
  selectedCodes.value.city = ''
  selectedCodes.value.district = ''
  selectedCodes.value.village = ''
  options.value.cities = []
  options.value.districts = []
  options.value.villages = []
  delete errors.value.province

  loadings.value.cities = true
  try {
    const res = await axios.get(`/api/satusehat/kabupaten/${selected.code}`)
    options.value.cities = res.data?.data ?? []
  } catch {
    options.value.cities = []
  } finally {
    loadings.value.cities = false
  }
}

const onCitySelect = async (e) => {
  const selected = options.value.cities.find((c) => c.code === e.target.value)
  if (!selected) return
  selectedCodes.value.city = selected.code
  form.value.city = selected.name
  form.value.district = ''
  form.value.sub_district = ''
  selectedCodes.value.district = ''
  selectedCodes.value.village = ''
  options.value.districts = []
  options.value.villages = []
  delete errors.value.city

  loadings.value.districts = true
  try {
    const res = await axios.get(`/api/satusehat/kecamatan/${selected.code}`)
    options.value.districts = res.data?.data ?? []
  } catch {
    options.value.districts = []
  } finally {
    loadings.value.districts = false
  }
}

const onDistrictSelect = async (e) => {
  const selected = options.value.districts.find((d) => d.code === e.target.value)
  if (!selected) return
  selectedCodes.value.district = selected.code
  form.value.district = selected.name
  form.value.sub_district = ''
  selectedCodes.value.village = ''
  options.value.villages = []
  delete errors.value.district

  loadings.value.villages = true
  try {
    const res = await axios.get(`/api/satusehat/kelurahan/${selected.code}`)
    options.value.villages = res.data?.data ?? []
  } catch {
    options.value.villages = []
  } finally {
    loadings.value.villages = false
  }
}

const onVillageSelect = (e) => {
  const selected = options.value.villages.find((v) => v.code === e.target.value)
  if (!selected) return
  selectedCodes.value.village = selected.code
  form.value.sub_district = selected.name
  delete errors.value.sub_district
}

// ───── Load data ─────
onMounted(async () => {
  await loadProvinces()
  pageLoading.value = true
  try {
    const [addressRes, userRes] = await Promise.all([
      axios.get(`/api/admin/addresses/${route.params.id}`),
      axios.get(`/api/admin/users/${route.query.user_id}`),
    ])
    address.value = addressRes.data?.address
    user.value = userRes.data?.user
    if (!address.value) {
      pageError.value = 'Alamat tidak ditemukan.'
      return
    }
    form.value = {
      label:          address.value.label || '',
      street_address: address.value.street_address || '',
      district:       address.value.district || '',
      sub_district:   address.value.sub_district || '',
      city:           address.value.city || '',
      province:       address.value.province || '',
      postal_code:    address.value.postal_code || '',
      country:        address.value.country || 'Indonesia',
      notes:          address.value.notes || '',
      is_primary:     !!address.value.is_primary,
    }
    manualMode.value = { province: true, city: true, district: true, sub_district: true }
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data alamat.'
  } finally {
    pageLoading.value = false
  }
})

// ───── Validation ─────
const validateLabel = () => {
  if (form.value.label && form.value.label.length > 100) errors.value.label = 'Maks 100 karakter.'
  else delete errors.value.label
}
const validateStreetAddress = () => {
  if (!form.value.street_address) errors.value.street_address = 'Wajib diisi.'
  else if (form.value.street_address.length > 255) errors.value.street_address = 'Maks 255 karakter.'
  else delete errors.value.street_address
}
const validateDistrict = () => {
  if (!form.value.district) errors.value.district = 'Wajib diisi.'
  else if (form.value.district.length > 100) errors.value.district = 'Maks 100 karakter.'
  else delete errors.value.district
}
const validateSubDistrict = () => {
  if (!form.value.sub_district) errors.value.sub_district = 'Wajib diisi.'
  else if (form.value.sub_district.length > 100) errors.value.sub_district = 'Maks 100 karakter.'
  else delete errors.value.sub_district
}
const validateCity = () => {
  if (!form.value.city) errors.value.city = 'Wajib diisi.'
  else if (form.value.city.length > 100) errors.value.city = 'Maks 100 karakter.'
  else delete errors.value.city
}
const validateProvince = () => {
  if (!form.value.province) errors.value.province = 'Wajib diisi.'
  else if (form.value.province.length > 100) errors.value.province = 'Maks 100 karakter.'
  else delete errors.value.province
}
const validatePostalCode = () => {
  if (!form.value.postal_code) errors.value.postal_code = 'Wajib diisi.'
  else if (form.value.postal_code.length > 10) errors.value.postal_code = 'Maks 10 karakter.'
  else delete errors.value.postal_code
}
const validateNotes = () => {
  if (form.value.notes && form.value.notes.length > 500) errors.value.notes = 'Maks 500 karakter.'
  else delete errors.value.notes
}
const validateAll = () => {
  validateLabel()
  validateStreetAddress()
  validateDistrict()
  validateSubDistrict()
  validateCity()
  validateProvince()
  validatePostalCode()
  validateNotes()
  return Object.keys(errors.value).length === 0
}

// ───── Submit ─────
const handleSubmit = async () => {
  if (!validateAll()) return
  submitLoading.value = true
  generalError.value = ''
  try {
    await axios.put(`/api/admin/addresses/${route.params.id}`, form.value)
    router.push({ name: 'Address', query: { user_id: route.query.user_id } })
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
    <PageBreadcrumb pageTitle="Edit Alamat" />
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
        <button @click="router.back()" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="address">

        <!-- Header -->
         <ComponentCard>
          <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
              <img
                :src="user?.profile_photo_url || '/images/user/default.jpg'"
                :alt="user?.name"
                class="w-14 h-14 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
              />
              <div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ user?.name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ user?.email }}</p>
              </div>
            </div>
            <div class="flex gap-2 shrink-0">
              <!-- <button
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
              </button> -->
            </div>
          </div>
        </ComponentCard>
        <ComponentCard>
          <div class="flex items-center justify-between gap-4">
            <div>
              <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">Edit Alamat</h2>
              <p class="text-sm text-gray-500 dark:text-gray-400">{{ address.label || address.street_address }}</p>
            </div>
            <div class="flex gap-2 shrink-0">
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
        <ComponentCard title="Informasi Alamat">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

            <!-- Label -->
            <div>
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                Label <span class="normal-case font-normal text-gray-400">(opsional)</span>
              </label>
              <input
                v-model="form.label"
                type="text"
                placeholder="Contoh: Rumah, Kantor"
                maxlength="100"
                @input="validateLabel"
                @blur="validateLabel"
                :class="errors.label ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.label" class="mt-1 text-xs text-error-500">{{ errors.label }}</p>
            </div>

            <!-- Is Primary -->
            <div class="flex items-center gap-3 mt-6">
              <input
                id="is_primary"
                v-model="form.is_primary"
                type="checkbox"
                class="w-4 h-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
              />
              <label for="is_primary" class="text-sm text-gray-700 dark:text-gray-300 cursor-pointer">
                Jadikan sebagai alamat utama
              </label>
            </div>

            <!-- Street Address -->
            <div class="sm:col-span-2">
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jalan / Alamat Lengkap</label>
              <textarea
                v-model="form.street_address"
                placeholder="Contoh: Jl. Mawar No. 10 RT 01/RW 02"
                rows="3"
                @input="validateStreetAddress"
                @blur="validateStreetAddress"
                :class="errors.street_address ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="mt-1 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              ></textarea>
              <div class="flex justify-between mt-1">
                <p v-if="errors.street_address" class="text-xs text-error-500">{{ errors.street_address }}</p>
                <p :class="form.street_address.length >= 255 ? 'text-error-500' : 'text-gray-400'" class="text-xs ml-auto">{{ form.street_address.length }}/255</p>
              </div>
            </div>

            <!-- Provinsi -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi</label>
                <button type="button" @click="toggleManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                  {{ manualMode.province ? 'Pilih dari data' : 'Isi manual' }}
                </button>
              </div>
              <div v-if="!manualMode.province" class="relative">
                <select
                  :value="selectedCodes.province"
                  @change="onProvinceSelect"
                  :disabled="loadings.provinces"
                  :class="errors.province ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="">{{ loadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                  <option v-for="p in options.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="loadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </div>
              <input
                v-else
                v-model="form.province"
                type="text"
                placeholder="Ketik nama provinsi"
                maxlength="100"
                @input="validateProvince"
                @blur="validateProvince"
                :class="errors.province ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.province" class="mt-1 text-xs text-error-500">{{ errors.province }}</p>
            </div>

            <!-- Kabupaten / Kota -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kabupaten / Kota</label>
                <button type="button" @click="toggleManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                  {{ manualMode.city ? 'Pilih dari data' : 'Isi manual' }}
                </button>
              </div>
              <div v-if="!manualMode.city" class="relative">
                <select
                  :value="selectedCodes.city"
                  @change="onCitySelect"
                  :disabled="!selectedCodes.province || loadings.cities"
                  :class="errors.city ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="">{{ loadings.cities ? 'Memuat...' : !selectedCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kabupaten/Kota --' }}</option>
                  <option v-for="c in options.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="loadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </div>
              <input
                v-else
                v-model="form.city"
                type="text"
                placeholder="Ketik nama kota/kabupaten"
                maxlength="100"
                @input="validateCity"
                @blur="validateCity"
                :class="errors.city ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.city" class="mt-1 text-xs text-error-500">{{ errors.city }}</p>
            </div>

            <!-- Kecamatan -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan</label>
                <button type="button" @click="toggleManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                  {{ manualMode.district ? 'Pilih dari data' : 'Isi manual' }}
                </button>
              </div>
              <div v-if="!manualMode.district" class="relative">
                <select
                  :value="selectedCodes.district"
                  @change="onDistrictSelect"
                  :disabled="!selectedCodes.city || loadings.districts"
                  :class="errors.district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="">{{ loadings.districts ? 'Memuat...' : !selectedCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                  <option v-for="d in options.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="loadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </div>
              <input
                v-else
                v-model="form.district"
                type="text"
                placeholder="Ketik nama kecamatan"
                maxlength="100"
                @input="validateDistrict"
                @blur="validateDistrict"
                :class="errors.district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.district" class="mt-1 text-xs text-error-500">{{ errors.district }}</p>
            </div>

            <!-- Kelurahan / Desa -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa</label>
                <button type="button" @click="toggleManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                  {{ manualMode.sub_district ? 'Pilih dari data' : 'Isi manual' }}
                </button>
              </div>
              <div v-if="!manualMode.sub_district" class="relative">
                <select
                  :value="selectedCodes.village"
                  @change="onVillageSelect"
                  :disabled="!selectedCodes.district || loadings.villages"
                  :class="errors.sub_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="">{{ loadings.villages ? 'Memuat...' : !selectedCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                  <option v-for="v in options.villages" :key="v.code" :value="v.code">{{ v.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="loadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </div>
              <input
                v-else
                v-model="form.sub_district"
                type="text"
                placeholder="Ketik nama kelurahan/desa"
                maxlength="100"
                @input="validateSubDistrict"
                @blur="validateSubDistrict"
                :class="errors.sub_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.sub_district" class="mt-1 text-xs text-error-500">{{ errors.sub_district }}</p>
            </div>

            <!-- Kode Pos -->
            <div>
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kode Pos</label>
              <input
                v-model="form.postal_code"
                type="text"
                placeholder="Contoh: 68121"
                maxlength="10"
                @input="validatePostalCode"
                @blur="validatePostalCode"
                :class="errors.postal_code ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.postal_code" class="mt-1 text-xs text-error-500">{{ errors.postal_code }}</p>
            </div>

            <!-- Negara -->
            <div>
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Negara</label>
              <input
                v-model="form.country"
                type="text"
                placeholder="Indonesia"
                maxlength="100"
                class="mt-1 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
            </div>

            <!-- Catatan -->
            <div class="sm:col-span-2">
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
                Catatan <span class="normal-case font-normal text-gray-400">(opsional)</span>
              </label>
              <textarea
                v-model="form.notes"
                placeholder="Contoh: Depan minimarket, pagar warna biru"
                rows="3"
                @input="validateNotes"
                @blur="validateNotes"
                :class="errors.notes ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="mt-1 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              ></textarea>
              <div class="flex justify-between mt-1">
                <p v-if="errors.notes" class="text-xs text-error-500">{{ errors.notes }}</p>
                <p :class="form.notes.length >= 500 ? 'text-error-500' : 'text-gray-400'" class="text-xs ml-auto">{{ form.notes.length }}/500</p>
              </div>
            </div>

          </div>
        </ComponentCard>

      </template>

    </div>
  </AdminLayout>
</template>