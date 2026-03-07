<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import ComponentCard from '@/components/common/ComponentCard.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'

const currentPageTitle = ref('Tambah Alamat')

const route = useRoute()
const router = useRouter()

const userId = ref(route.query.user_id || null)
const selectedUser = ref(null)
const pageLoading = ref(false)
const pageError = ref('')
const submitLoading = ref(false)
const generalError = ref('')
const errors = ref({})

// ───── User Search (kalau tidak ada user_id di query) ─────
const userSearch = ref({
  keyword: '',
  results: [],
  loading: false,
  showDropdown: false,
  debounceTimer: null,
})
const isMouseDownOnDropdown = ref(false)

const onUserSearchInput = () => {
  userSearch.value.showDropdown = true
  clearTimeout(userSearch.value.debounceTimer)
  if (userSearch.value.keyword.length < 2) {
    userSearch.value.results = []
    return
  }
  userSearch.value.debounceTimer = setTimeout(searchUsers, 400)
}

const onUserSearchBlur = () => {
  if (isMouseDownOnDropdown.value) return
  userSearch.value.showDropdown = false
}

const searchUsers = async () => {
  userSearch.value.loading = true
  try {
    const res = await axios.get('/api/admin/users/search', {
      params: { search: userSearch.value.keyword, limit: 10 },
    })
    userSearch.value.results = res.data?.users ?? []
    userSearch.value.showDropdown = true
  } catch {
    userSearch.value.results = []
  } finally {
    userSearch.value.loading = false
  }
}

const selectUser = (user) => {
  selectedUser.value = user
  userId.value = user.id
  userSearch.value.showDropdown = false
  userSearch.value.keyword = ''
  userSearch.value.results = []
}

const clearUser = () => {
  if (route.query.user_id) return // kalau dari query param, ga bisa ganti
  selectedUser.value = null
  userId.value = null
}

// ───── Load user dari query param ─────
onMounted(async () => {
  await loadProvinces()
  if (!userId.value) return
  pageLoading.value = true
  try {
    const res = await axios.get(`/api/admin/users/${userId.value}`)
    selectedUser.value = res.data?.user || null
    if (!selectedUser.value) pageError.value = 'User tidak ditemukan.'
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data user.'
  } finally {
    pageLoading.value = false
  }
})

// ───── Form ─────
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
    const selectedCodes = ref({ province: '', city: '', district: '', village: '' })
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
const selectedCodes = ref({ province: '', city: '', district: '' })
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
  selectedCodes.value.village = selected.code  // simpan code-nya
  form.value.sub_district = selected.name
  delete errors.value.sub_district
}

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
    await axios.post(`/api/admin/users/${userId.value}/addresses`, form.value)
    router.push({ name: 'Address', query: { user_id: userId.value } })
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

    <!-- Error load -->
    <div v-else-if="pageError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
      {{ pageError }}
      <button @click="router.push({ name: 'Address' })" class="ml-2 underline">Kembali</button>
    </div>

    <template v-else>

      <!-- Pilih User -->
      <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="px-5 py-4 sm:px-6 border-b border-gray-200 dark:border-gray-700">
          <h3 class="text-sm font-semibold text-gray-700 dark:text-white/80">Pilih User</h3>
        </div>
        <div class="px-5 py-4 sm:px-6">

          <!-- User sudah dipilih -->
          <div v-if="selectedUser" class="flex items-center justify-between gap-4 rounded-lg border border-brand-300 bg-brand-50 px-4 py-3 dark:border-brand-700 dark:bg-brand-500/10">
            <div class="flex items-center gap-3">
              <img
                :src="selectedUser.profile_photo_url || '/images/user/default.jpg'"
                :alt="selectedUser.name"
                class="w-10 h-10 rounded-full object-cover"
              />
              <div>
                <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ selectedUser.name }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ selectedUser.email }}</p>
              </div>
            </div>
            <button
              v-if="!route.query.user_id"
              type="button"
              @click="clearUser"
              class="shrink-0 text-gray-400 hover:text-error-500 transition-colors"
              title="Ganti user"
            >
              <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
              </svg>
            </button>
          </div>

          <!-- Search user -->
          <div v-else class="relative max-w-md">
            <div class="relative">
              <input
                v-model="userSearch.keyword"
                type="text"
                placeholder="Ketik nama atau email user..."
                @input="onUserSearchInput"
                @focus="onUserSearchInput"
                @blur="onUserSearchBlur"
                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                <svg v-if="userSearch.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/>
                </svg>
              </span>
            </div>

            <!-- Dropdown -->
            <div
              v-if="userSearch.showDropdown && userSearch.results.length > 0"
              class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-60 overflow-y-auto"
              @mousedown="isMouseDownOnDropdown = true"
              @mouseup="isMouseDownOnDropdown = false"
            >
              <button
                v-for="user in userSearch.results"
                :key="user.id"
                type="button"
                @mousedown.prevent="selectUser(user)"
                class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0"
              >
                <div class="flex items-center gap-3">
                  <img
                    :src="user.profile_photo_url || '/images/user/default.jpg'"
                    :alt="user.name"
                    class="w-8 h-8 rounded-full object-cover shrink-0"
                  />
                  <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ user.name }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ user.email }}</p>
                  </div>
                </div>
              </button>
            </div>
          </div>

        </div>
      </div>

      <!-- Form muncul setelah user dipilih -->
      <template v-if="selectedUser">
        <form @submit.prevent="handleSubmit" class="space-y-5 sm:space-y-6">

          <!-- Header Card -->
          <ComponentCard>
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
              <div class="flex items-center gap-3">
                <img
                  :src="selectedUser.profile_photo_url || '/images/user/default.jpg'"
                  :alt="selectedUser.name"
                  class="w-14 h-14 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                />
                <div>
                  <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ selectedUser.name }}</h2>
                  <p class="text-sm text-gray-500 dark:text-gray-400">{{ selectedUser.email }}</p>
                </div>
              </div>
              <div class="flex gap-2 sm:ml-auto shrink-0">
                <button
                  type="submit"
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

          <!-- Form Alamat -->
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

        </form>
      </template>

      <!-- Placeholder belum pilih user -->
      <div v-else class="flex flex-col items-center justify-center py-16 gap-3 text-gray-400">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
        </svg>
        <p class="text-sm">Pilih user terlebih dahulu untuk menambahkan alamat</p>
      </div>

    </template>
  </div>
</AdminLayout>
</template>