<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import DocumentUploader from '@/components/common/DocumentUploader.vue'

const route  = useRoute()
const router = useRouter()

const currentPageTitle    = ref('Edit Caregiver')
const pageLoading         = ref(true)
const pageError           = ref('')
const submitLoading       = ref(false)
const generalError        = ref('')
const errors              = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)

const photoPreview    = ref('')
const currentPhotoUrl = ref('')
const currentKtpUrl   = ref('')
const newFiles        = ref({ photo_profile: null, ktp: null })
const initialDocuments = ref([])
const regionName      = ref('')

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

// ───── Form ─────
const form = ref({
  // Akun
  email:                 '',
  password:              '',
  password_confirmation: '',
  // Data Diri
  name:        '',
  nik:         '',
  no_str:      '',
  birth_place: '',
  birth_date:  '',
  gender:      '',
  profession:  '',
  description: '',
  status:      'active',
  // Alamat Rumah
  home_street_address: '',
  home_district:       '',
  home_sub_district:   '',
  home_city:           '',
  home_province:       '',
  home_postal_code:    '',
  // Alamat Kerja
  work_street_address: '',
  work_district:       '',
  work_sub_district:   '',
  work_city:           '',
  work_province:       '',
  work_postal_code:    '',
})

// ───── Fasyankes ─────
const fasyankesManual   = ref(false)
const selectedFasyankes = ref(null)
const fasyankes = ref({
  keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null,
})

const toggleFasyankesManual = () => {
  fasyankesManual.value = !fasyankesManual.value
  clearFasyankes()
}
const onFasyankesInput = () => {
  fasyankes.value.showDropdown = true
  clearTimeout(fasyankes.value.debounceTimer)
  if (fasyankes.value.keyword.length < 3) { fasyankes.value.results = []; return }
  fasyankes.value.debounceTimer = setTimeout(searchFasyankes, 400)
}
const onFasyankesBlur = () => {
  setTimeout(() => { fasyankes.value.showDropdown = false }, 150)
}
const searchFasyankes = async () => {
  fasyankes.value.loading = true
  try {
    const res = await axios.get('/api/satusehat/fasyankes', {
      params: { keyword: fasyankes.value.keyword, limit: 10 },
    })
    const items = res.data?.data ?? res.data ?? []
    fasyankes.value.results = items.map((i) => ({
      kode_satusehat: i.kode_satusehat,
      nama:           i.nama,
      jenis_sarana:   i.jenis_sarana,
      alamat:         i.alamat,
    }))
  } catch {
    fasyankes.value.results = []
  } finally {
    fasyankes.value.loading = false
  }
}
const selectFasyankes = (item) => {
  selectedFasyankes.value        = item
  form.value.work_street_address = `${item.nama}, ${item.alamat}`
  fasyankes.value.showDropdown   = false
  fasyankes.value.keyword        = ''
  delete errors.value.work_street_address
}
const clearFasyankes = () => {
  selectedFasyankes.value        = null
  form.value.work_street_address = ''
  fasyankes.value.keyword        = ''
  fasyankes.value.results        = []
}

// ───── Cascade Alamat Rumah ─────
const homeCodes    = ref({ province: '', city: '', district: '' })
const homeOptions  = ref({ provinces: [], cities: [], districts: [], villages: [] })
const homeLoadings = ref({ provinces: false, cities: false, districts: false, villages: false })
const homeManual   = ref({ province: false, city: false, district: false, sub_district: false })

const loadHomeProvinces = async () => {
  homeLoadings.value.provinces = true
  try {
    const res = await axios.get('/api/satusehat/provinsi')
    homeOptions.value.provinces = res.data?.data ?? []
  } catch {
    homeOptions.value.provinces = []
  } finally {
    homeLoadings.value.provinces = false
  }
}
const onHomeProvinceSelect = async (e) => {
  const selected = homeOptions.value.provinces.find((p) => p.code === e.target.value)
  if (!selected) return
  homeCodes.value.province     = selected.code
  form.value.home_province     = selected.name
  form.value.home_city         = ''
  form.value.home_district     = ''
  form.value.home_sub_district = ''
  homeCodes.value.city         = ''
  homeCodes.value.district     = ''
  homeOptions.value.cities     = []
  homeOptions.value.districts  = []
  homeOptions.value.villages   = []
  delete errors.value.home_province

  homeLoadings.value.cities = true
  try {
    const res = await axios.get(`/api/satusehat/kabupaten/${selected.code}`)
    homeOptions.value.cities = res.data?.data ?? []
  } catch {
    homeOptions.value.cities = []
  } finally {
    homeLoadings.value.cities = false
  }
}
const onHomeCitySelect = async (e) => {
  const selected = homeOptions.value.cities.find((c) => c.code === e.target.value)
  if (!selected) return
  homeCodes.value.city         = selected.code
  form.value.home_city         = selected.name
  form.value.home_district     = ''
  form.value.home_sub_district = ''
  homeCodes.value.district     = ''
  homeOptions.value.districts  = []
  homeOptions.value.villages   = []
  delete errors.value.home_city

  homeLoadings.value.districts = true
  try {
    const res = await axios.get(`/api/satusehat/kecamatan/${selected.code}`)
    homeOptions.value.districts = res.data?.data ?? []
  } catch {
    homeOptions.value.districts = []
  } finally {
    homeLoadings.value.districts = false
  }
}
const onHomeDistrictSelect = async (e) => {
  const selected = homeOptions.value.districts.find((d) => d.code === e.target.value)
  if (!selected) return
  homeCodes.value.district     = selected.code
  form.value.home_district     = selected.name
  form.value.home_sub_district = ''
  homeOptions.value.villages   = []
  delete errors.value.home_district

  homeLoadings.value.villages = true
  try {
    const res = await axios.get(`/api/satusehat/kelurahan/${selected.code}`)
    homeOptions.value.villages = res.data?.data ?? []
  } catch {
    homeOptions.value.villages = []
  } finally {
    homeLoadings.value.villages = false
  }
}
const onHomeVillageSelect = (e) => {
  const selected = homeOptions.value.villages.find((v) => v.code === e.target.value)
  if (!selected) return
  form.value.home_sub_district = selected.name
  delete errors.value.home_sub_district
}
const toggleHomeManual = (field) => {
  homeManual.value[field] = !homeManual.value[field]
  if (field === 'province') {
    form.value.home_province     = ''
    form.value.home_city         = ''
    form.value.home_district     = ''
    form.value.home_sub_district = ''
    homeCodes.value              = { province: '', city: '', district: '' }
    homeOptions.value            = { provinces: homeOptions.value.provinces, cities: [], districts: [], villages: [] }
    homeManual.value.city         = false
    homeManual.value.district     = false
    homeManual.value.sub_district = false
  } else if (field === 'city') {
    form.value.home_city         = ''
    form.value.home_district     = ''
    form.value.home_sub_district = ''
    homeCodes.value.city         = ''
    homeCodes.value.district     = ''
    homeOptions.value.cities     = []
    homeOptions.value.districts  = []
    homeOptions.value.villages   = []
    homeManual.value.district     = false
    homeManual.value.sub_district = false
  } else if (field === 'district') {
    form.value.home_district     = ''
    form.value.home_sub_district = ''
    homeCodes.value.district     = ''
    homeOptions.value.districts  = []
    homeOptions.value.villages   = []
    homeManual.value.sub_district = false
  } else if (field === 'sub_district') {
    form.value.home_sub_district = ''
    homeOptions.value.villages   = []
  }
}

// ───── Cascade Alamat Kerja ─────
const workCodes    = ref({ province: '', city: '', district: '' })
const workOptions  = ref({ provinces: [], cities: [], districts: [], villages: [] })
const workLoadings = ref({ provinces: false, cities: false, districts: false, villages: false })
const workManual   = ref({ province: false, city: false, district: false, sub_district: false })

const loadWorkProvinces = async () => {
  workLoadings.value.provinces = true
  try {
    const res = await axios.get('/api/satusehat/provinsi')
    workOptions.value.provinces = res.data?.data ?? []
  } catch {
    workOptions.value.provinces = []
  } finally {
    workLoadings.value.provinces = false
  }
}
const onWorkProvinceSelect = async (e) => {
  const selected = workOptions.value.provinces.find((p) => p.code === e.target.value)
  if (!selected) return
  workCodes.value.province     = selected.code
  form.value.work_province     = selected.name
  form.value.work_city         = ''
  form.value.work_district     = ''
  form.value.work_sub_district = ''
  workCodes.value.city         = ''
  workCodes.value.district     = ''
  workOptions.value.cities     = []
  workOptions.value.districts  = []
  workOptions.value.villages   = []
  delete errors.value.work_province

  workLoadings.value.cities = true
  try {
    const res = await axios.get(`/api/satusehat/kabupaten/${selected.code}`)
    workOptions.value.cities = res.data?.data ?? []
  } catch {
    workOptions.value.cities = []
  } finally {
    workLoadings.value.cities = false
  }
}
const onWorkCitySelect = async (e) => {
  const selected = workOptions.value.cities.find((c) => c.code === e.target.value)
  if (!selected) return
  workCodes.value.city         = selected.code
  form.value.work_city         = selected.name
  form.value.work_district     = ''
  form.value.work_sub_district = ''
  workCodes.value.district     = ''
  workOptions.value.districts  = []
  workOptions.value.villages   = []
  delete errors.value.work_city

  workLoadings.value.districts = true
  try {
    const res = await axios.get(`/api/satusehat/kecamatan/${selected.code}`)
    workOptions.value.districts = res.data?.data ?? []
  } catch {
    workOptions.value.districts = []
  } finally {
    workLoadings.value.districts = false
  }
}
const onWorkDistrictSelect = async (e) => {
  const selected = workOptions.value.districts.find((d) => d.code === e.target.value)
  if (!selected) return
  workCodes.value.district     = selected.code
  form.value.work_district     = selected.name
  form.value.work_sub_district = ''
  workOptions.value.villages   = []
  delete errors.value.work_district

  workLoadings.value.villages = true
  try {
    const res = await axios.get(`/api/satusehat/kelurahan/${selected.code}`)
    workOptions.value.villages = res.data?.data ?? []
  } catch {
    workOptions.value.villages = []
  } finally {
    workLoadings.value.villages = false
  }
}
const onWorkVillageSelect = (e) => {
  const selected = workOptions.value.villages.find((v) => v.code === e.target.value)
  if (!selected) return
  form.value.work_sub_district = selected.name
  delete errors.value.work_sub_district
}
const toggleWorkManual = (field) => {
  workManual.value[field] = !workManual.value[field]
  if (field === 'province') {
    form.value.work_province     = ''
    form.value.work_city         = ''
    form.value.work_district     = ''
    form.value.work_sub_district = ''
    workCodes.value              = { province: '', city: '', district: '' }
    workOptions.value            = { provinces: workOptions.value.provinces, cities: [], districts: [], villages: [] }
    workManual.value.city         = false
    workManual.value.district     = false
    workManual.value.sub_district = false
  } else if (field === 'city') {
    form.value.work_city         = ''
    form.value.work_district     = ''
    form.value.work_sub_district = ''
    workCodes.value.city         = ''
    workCodes.value.district     = ''
    workOptions.value.cities     = []
    workOptions.value.districts  = []
    workOptions.value.villages   = []
    workManual.value.district     = false
    workManual.value.sub_district = false
  } else if (field === 'district') {
    form.value.work_district     = ''
    form.value.work_sub_district = ''
    workCodes.value.district     = ''
    workOptions.value.districts  = []
    workOptions.value.villages   = []
    workManual.value.sub_district = false
  } else if (field === 'sub_district') {
    form.value.work_sub_district = ''
    workOptions.value.villages   = []
  }
}

// ───── onMounted ─────
onMounted(async () => {
  try {
    const [caregiverRes] = await Promise.all([
      axios.get(`/admin/caregivers/${route.params.id}`),
      loadHomeProvinces(),
      loadWorkProvinces(),
    ])

    const data = caregiverRes.data.data || caregiverRes.data

    form.value.email       = data.email       || ''
    form.value.name        = data.name        || ''
    form.value.nik         = data.nik         || ''
    form.value.no_str      = data.no_str      || ''
    form.value.birth_place = data.birth_place || ''
    form.value.birth_date  = data.birth_date  || ''
    form.value.gender      = data.gender      || ''
    form.value.profession  = data.profession  || ''
    form.value.description = data.description || ''
    form.value.status      = data.status      || 'active'
    regionName.value       = data.region?.name ?? '-'

    currentPhotoUrl.value  = data.photo_profile || ''
    currentKtpUrl.value    = data.ktp           || ''
    initialDocuments.value = data.documents     || []

    // Isi form alamat dari data address
    if (data.home_address) {
      form.value.home_street_address = data.home_address.street_address || ''
      form.value.home_province       = data.home_address.province       || ''
      form.value.home_city           = data.home_address.city           || ''
      form.value.home_district       = data.home_address.district       || ''
      form.value.home_sub_district   = data.home_address.sub_district   || ''
      form.value.home_postal_code    = data.home_address.postal_code    || ''
      // Karena data sudah ada, pakai mode manual supaya tidak perlu re-select cascade
      homeManual.value = { province: true, city: true, district: true, sub_district: true }
    }

    if (data.work_address) {
      form.value.work_street_address = data.work_address.street_address || ''
      form.value.work_province       = data.work_address.province       || ''
      form.value.work_city           = data.work_address.city           || ''
      form.value.work_district       = data.work_address.district       || ''
      form.value.work_sub_district   = data.work_address.sub_district   || ''
      form.value.work_postal_code    = data.work_address.postal_code    || ''
      workManual.value = { province: true, city: true, district: true, sub_district: true }
      // Tampilkan street address yang sudah ada sebagai mode manual
      fasyankesManual.value = true
    }

  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data caregiver.'
  } finally {
    pageLoading.value = false
  }
})

// ───── File Handler ─────
const handlePhotoChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  validatePhotoProfile(event)
  if (!errors.value.photo_profile) {
    newFiles.value.photo_profile = file
    photoPreview.value = URL.createObjectURL(file)
  }
}
const handleFile = (field, event) => {
  newFiles.value[field] = event.target.files[0] || null
}

// ───── Submit ─────
const handleSubmit = async () => {
  errors.value       = {}
  generalError.value = ''

  if (!form.value.work_street_address) {
    errors.value.work_street_address = 'Tempat kerja wajib diisi.'
    return
  }

  submitLoading.value = true

  const fd = new FormData()
  fd.append('_method', 'PUT')

  const fields = [
    'name', 'nik', 'birth_place', 'birth_date', 'gender', 'profession',
    'status', 'description',
    'home_street_address', 'home_district', 'home_sub_district', 'home_city', 'home_province', 'home_postal_code',
    'work_street_address', 'work_district', 'work_sub_district', 'work_city', 'work_province', 'work_postal_code',
  ]
  fields.forEach((k) => {
    if (form.value[k] !== null && form.value[k] !== '') fd.append(k, form.value[k])
  })

  if (form.value.password) {
    fd.append('password', form.value.password)
    fd.append('password_confirmation', form.value.password_confirmation)
  }
  if (newFiles.value.photo_profile) fd.append('photo_profile', newFiles.value.photo_profile)
  if (newFiles.value.ktp)           fd.append('ktp', newFiles.value.ktp)

  try {
    await axios.post(`/admin/caregivers/${route.params.id}`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    router.push(`/caregiver/${route.params.id}`)
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    submitLoading.value = false
  }
}

// ───── Validasi ─────
const validatePassword = () => {
  if (!form.value.password) { delete errors.value.password; return }
  const v = form.value.password
  if (v.length < 8)          errors.value.password = 'Minimal 8 karakter.'
  else if (!/[a-z]/.test(v)) errors.value.password = 'Harus ada huruf kecil.'
  else if (!/[A-Z]/.test(v)) errors.value.password = 'Harus ada huruf kapital.'
  else if (!/[0-9]/.test(v)) errors.value.password = 'Harus ada angka.'
  else delete errors.value.password
  if (form.value.password_confirmation) validatePasswordConfirm()
}
const validatePasswordConfirm = () => {
  if (!form.value.password) { delete errors.value.password_confirmation; return }
  if (!form.value.password_confirmation)
    errors.value.password_confirmation = 'Wajib diisi.'
  else if (form.value.password_confirmation !== form.value.password)
    errors.value.password_confirmation = 'Password tidak cocok.'
  else delete errors.value.password_confirmation
}
const validateNik = () => {
  const v = form.value.nik
  if (!v) errors.value.nik = 'NIK wajib diisi.'
  else if (!/^\d+$/.test(v)) errors.value.nik = 'Hanya angka.'
  else if (v.length !== 16) errors.value.nik = 'Harus 16 digit.'
  else delete errors.value.nik
}
const validateName = () => {
  const v = form.value.name
  if (!v) errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.name = 'Hanya huruf.'
  else if (v.length > 255) errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}
const validateBirthPlace = () => {
  const v = form.value.birth_place
  if (!v) errors.value.birth_place = 'Wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.birth_place = 'Hanya huruf.'
  else delete errors.value.birth_place
}
const validateBirthDate = () => {
  const v = form.value.birth_date
  if (!v) { errors.value.birth_date = 'Wajib diisi.'; return }
  const sel = new Date(v), minAge = new Date()
  minAge.setFullYear(minAge.getFullYear() - 17)
  if (sel > new Date())  errors.value.birth_date = 'Tidak boleh lebih dari hari ini.'
  else if (sel > minAge) errors.value.birth_date = 'Minimal berusia 17 tahun.'
  else delete errors.value.birth_date
}
const validateGender = () => {
  if (!form.value.gender || !['male', 'female'].includes(form.value.gender))
    errors.value.gender = 'Wajib dipilih.'
  else delete errors.value.gender
}
const validateProfession = () => {
  const v = form.value.profession
  if (!v) errors.value.profession = 'Wajib diisi.'
  else if (v.length > 100) errors.value.profession = 'Maks 100 karakter.'
  else delete errors.value.profession
}
const validatePhotoProfile = (event) => {
  const file = event.target.files[0]
  if (!file) { delete errors.value.photo_profile; return }
  if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.photo_profile = 'Harus JPG atau PNG.'
  else if (file.size > 5 * 1024 * 1024) errors.value.photo_profile = 'Maks 5MB.'
  else delete errors.value.photo_profile
}
const validateKtp = (event) => {
  const file = event.target.files[0]
  if (!file) { delete errors.value.ktp; return }
  if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.ktp = 'Harus JPG atau PNG.'
  else if (file.size > 10 * 1024 * 1024) errors.value.ktp = 'Maks 10MB.'
  else delete errors.value.ktp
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
        <button @click="router.push('/caregiver')" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else>
        <form @submit.prevent="handleSubmit" class="space-y-5 sm:space-y-6">

          <!-- Header Card -->
          <ComponentCard>
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">

              <!-- Foto -->
              <div class="relative group shrink-0">
                <img
                  :src="photoPreview || currentPhotoUrl || '/images/user/default.jpg'"
                  :alt="form.name"
                  class="w-24 h-24 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                />
                <label for="photo-upload"
                  class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                  <svg class="h-6 w-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                </label>
                <input id="photo-upload" type="file" accept="image/jpg,image/jpeg,image/png" class="hidden" @change="handlePhotoChange" />
              </div>

              <!-- Info -->
              <div class="flex-1 text-center sm:text-left">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ form.name || 'Nama Caregiver' }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ form.email }}</p>
                <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ form.profession || 'Profesi' }}
                  </span>
                  <button type="button" @click="form.status = form.status === 'active' ? 'inactive' : 'active'"
                    :class="form.status === 'active'
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'"
                    class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition" title="Klik untuk ubah status">
                    {{ form.status === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                    <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                  </button>
                </div>
                <p v-if="errors.photo_profile" class="mt-2 text-xs text-error-500">{{ errors.photo_profile }}</p>
                <p v-else class="mt-2 text-xs text-gray-400">Hover foto untuk mengganti • Klik badge status untuk mengubah</p>
              </div>

              <!-- Tombol -->
              <div class="flex gap-2 shrink-0">
                <button type="submit" :disabled="submitLoading"
                  class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                  <svg v-if="submitLoading" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                  {{ submitLoading ? 'Menyimpan...' : 'Simpan' }}
                </button>
                <button type="button" @click="router.push(`/caregiver/${route.params.id}`)"
                  class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  Batal
                </button>
              </div>

            </div>
          </ComponentCard>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <!-- Informasi Akun -->
            <ComponentCard title="Informasi Akun">
              <div class="space-y-4">
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Email</label>
                  <input v-model="form.email" type="email" disabled
                    class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500" />
                  <p class="mt-1 text-xs text-gray-400">Email tidak dapat diubah</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    Password Baru <span class="normal-case font-normal">(opsional)</span>
                  </label>
                  <div class="relative">
                    <input :type="showPassword ? 'text' : 'password'" v-model="form.password"
                      placeholder="Kosongkan jika tidak ingin mengubah"
                      @input="validatePassword" @blur="validatePassword"
                      :class="errors.password ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <span @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                      <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.password) ? errors.password[0] : errors.password }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    Konfirmasi Password <span class="normal-case font-normal">(opsional)</span>
                  </label>
                  <div class="relative">
                    <input :type="showPasswordConfirm ? 'text' : 'password'" v-model="form.password_confirmation"
                      placeholder="Ulangi password baru"
                      @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                      :class="errors.password_confirmation ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                      <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.password_confirmation) ? errors.password_confirmation[0] : errors.password_confirmation }}</p>
                </div>
              </div>
            </ComponentCard>

            <!-- Data Diri -->
            <ComponentCard title="Data Diri">
              <div class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">NIK</label>
                    <input v-model="form.nik" type="text" placeholder="16 digit" maxlength="16"
                      @input="validateNik" @blur="validateNik"
                      :class="errors.nik ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <p v-if="errors.nik" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.nik) ? errors.nik[0] : errors.nik }}</p>
                  </div>
                  <div>
                    <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">No. STR</label>
                    <input :value="form.no_str" type="text" disabled
                      class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500" />
                    <p class="mt-1 text-xs text-gray-400">Tidak dapat diubah</p>
                  </div>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Nama Lengkap</label>
                  <input v-model="form.name" type="text" placeholder="Nama lengkap"
                    @input="validateName" @blur="validateName"
                    :class="errors.name ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.name" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tempat Lahir</label>
                    <input v-model="form.birth_place" type="text" placeholder="Kota kelahiran"
                      @input="validateBirthPlace" @blur="validateBirthPlace"
                      :class="errors.birth_place ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <p v-if="errors.birth_place" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.birth_place) ? errors.birth_place[0] : errors.birth_place }}</p>
                  </div>
                  <div>
                    <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Tanggal Lahir</label>
                    <div class="relative">
                      <flat-pickr v-model="form.birth_date" :config="flatpickrConfig" placeholder="Pilih tanggal"
                        @on-change="validateBirthDate"
                        :class="errors.birth_date ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                        class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                        <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" /></svg>
                      </span>
                    </div>
                    <p v-if="errors.birth_date" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.birth_date) ? errors.birth_date[0] : errors.birth_date }}</p>
                  </div>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Jenis Kelamin</label>
                  <div class="relative">
                    <select v-model="form.gender" @change="validateGender"
                      :class="[errors.gender ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700', form.gender ? 'text-gray-800 dark:text-white/90' : 'text-gray-400']"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900">
                      <option value="" disabled>Pilih</option>
                      <option value="male">Laki-laki</option>
                      <option value="female">Perempuan</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.gender" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.gender) ? errors.gender[0] : errors.gender }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Profesi</label>
                  <input v-model="form.profession" type="text" placeholder="Contoh: Perawat, Bidan" maxlength="100"
                    @input="validateProfession" @blur="validateProfession"
                    :class="errors.profession ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.profession" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.profession) ? errors.profession[0] : errors.profession }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Wilayah</label>
                  <input :value="regionName" type="text" disabled
                    class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500" />
                  <p class="mt-1 text-xs text-gray-400">Wilayah mengikuti wilayah admin yang mendaftarkan</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Deskripsi</label>
                  <textarea v-model="form.description" placeholder="Deskripsi singkat (opsional)" rows="3"
                    class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                </div>
              </div>
            </ComponentCard>

            <!-- Alamat Rumah -->
            <ComponentCard title="Alamat Rumah">
              <div class="space-y-4">

                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jalan / Alamat Lengkap <span class="text-red-500">*</span></label>
                  <textarea v-model="form.home_street_address" placeholder="Contoh: Jl. Mawar No. 10 RT 01/RW 02" rows="3"
                    :class="errors.home_street_address ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                  <p v-if="errors.home_street_address" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_street_address) ? errors.home_street_address[0] : errors.home_street_address }}</p>
                </div>

                <!-- Provinsi -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ homeManual.province ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!homeManual.province" class="relative">
                    <select :value="homeCodes.province" @change="onHomeProvinceSelect" :disabled="homeLoadings.provinces"
                      :class="errors.home_province ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ homeLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                      <option v-for="p in homeOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_province" type="text" placeholder="Ketik nama provinsi" maxlength="100"
                    :class="errors.home_province ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.home_province" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_province) ? errors.home_province[0] : errors.home_province }}</p>
                </div>

                <!-- Kabupaten/Kota -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kabupaten / Kota <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ homeManual.city ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!homeManual.city" class="relative">
                    <select :value="homeCodes.city" @change="onHomeCitySelect" :disabled="!homeCodes.province || homeLoadings.cities"
                      :class="errors.home_city ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ homeLoadings.cities ? 'Memuat...' : !homeCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kabupaten/Kota --' }}</option>
                      <option v-for="c in homeOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_city" type="text" placeholder="Ketik nama kota/kabupaten" maxlength="100"
                    :class="errors.home_city ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.home_city" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_city) ? errors.home_city[0] : errors.home_city }}</p>
                </div>

                <!-- Kecamatan -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ homeManual.district ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!homeManual.district" class="relative">
                    <select :value="homeCodes.district" @change="onHomeDistrictSelect" :disabled="!homeCodes.city || homeLoadings.districts"
                      :class="errors.home_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ homeLoadings.districts ? 'Memuat...' : !homeCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                      <option v-for="d in homeOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_district" type="text" placeholder="Ketik nama kecamatan" maxlength="100"
                    :class="errors.home_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.home_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_district) ? errors.home_district[0] : errors.home_district }}</p>
                </div>

                <!-- Kelurahan -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ homeManual.sub_district ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!homeManual.sub_district" class="relative">
                    <select :value="form.home_sub_district" @change="onHomeVillageSelect" :disabled="!homeCodes.district || homeLoadings.villages"
                      :class="errors.home_sub_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ homeLoadings.villages ? 'Memuat...' : !homeCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                      <option v-for="v in homeOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_sub_district" type="text" placeholder="Ketik nama kelurahan/desa" maxlength="100"
                    :class="errors.home_sub_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.home_sub_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_sub_district) ? errors.home_sub_district[0] : errors.home_sub_district }}</p>
                </div>

                <!-- Kode Pos -->
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kode Pos <span class="text-red-500">*</span></label>
                  <input v-model="form.home_postal_code" type="text" placeholder="Contoh: 68121" maxlength="10"
                    :class="errors.home_postal_code ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.home_postal_code" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_postal_code) ? errors.home_postal_code[0] : errors.home_postal_code }}</p>
                </div>

              </div>
            </ComponentCard>

            <!-- Alamat Kerja -->
            <ComponentCard title="Alamat Kerja (Fasyankes)">
              <div class="space-y-4">

                <!-- Fasyankes -->
                <div>
                  <div class="flex items-center justify-between mb-1.5">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama & Alamat Fasyankes <span class="text-red-500">*</span></label>
                    <button v-if="!selectedFasyankes" type="button" @click="toggleFasyankesManual" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ fasyankesManual ? 'Cari dari data' : 'Isi manual' }}
                    </button>
                  </div>

                  <div v-if="selectedFasyankes && !fasyankesManual" class="flex items-start gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-3 dark:border-brand-700 dark:bg-brand-500/10">
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedFasyankes.nama }}</p>
                      <p class="text-xs text-gray-500 mt-0.5">{{ selectedFasyankes.jenis_sarana }}</p>
                      <p class="text-xs text-gray-400 mt-0.5 line-clamp-2">{{ selectedFasyankes.alamat }}</p>
                    </div>
                    <button type="button" @click="clearFasyankes" class="shrink-0 text-gray-400 hover:text-error-500 transition-colors mt-0.5">
                      <svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                    </button>
                  </div>

                  <input v-else-if="fasyankesManual" v-model="form.work_street_address" type="text" placeholder="Nama dan alamat fasyankes"
                    :class="errors.work_street_address ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />

                  <div v-else class="relative">
                    <div class="relative">
                      <input v-model="fasyankes.keyword" type="text" placeholder="Ketik nama fasyankes..."
                        @input="onFasyankesInput" @focus="onFasyankesInput" @blur="onFasyankesBlur"
                        :class="errors.work_street_address ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                        class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                        <svg v-if="fasyankes.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                        <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/></svg>
                      </span>
                    </div>
                    <div v-if="fasyankes.showDropdown && (fasyankes.results.length > 0 || fasyankes.keyword.length >= 3)"
                      class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-60 overflow-y-auto">
                      <template v-if="fasyankes.results.length > 0">
                        <button v-for="item in fasyankes.results" :key="item.kode_satusehat" type="button"
                          @mousedown.prevent="selectFasyankes(item)"
                          class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">
                          <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ item.nama }}</p>
                          <p class="text-xs text-gray-500 mt-0.5">{{ item.jenis_sarana }}</p>
                          <p class="text-xs text-gray-400 mt-0.5 truncate">{{ item.alamat }}</p>
                        </button>
                      </template>
                      <div v-else-if="fasyankes.keyword.length >= 3 && !fasyankes.loading" class="px-4 py-3 text-sm text-gray-400 text-center">Fasyankes tidak ditemukan</div>
                      <div v-else class="px-4 py-3 text-sm text-gray-400 text-center">Ketik minimal 3 karakter...</div>
                    </div>
                  </div>
                  <p v-if="errors.work_street_address" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_street_address) ? errors.work_street_address[0] : errors.work_street_address }}</p>
                </div>

                <!-- Provinsi Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ workManual.province ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!workManual.province" class="relative">
                    <select :value="workCodes.province" @change="onWorkProvinceSelect" :disabled="workLoadings.provinces"
                      :class="errors.work_province ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ workLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                      <option v-for="p in workOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_province" type="text" placeholder="Ketik nama provinsi" maxlength="100"
                    :class="errors.work_province ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.work_province" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_province) ? errors.work_province[0] : errors.work_province }}</p>
                </div>

                <!-- Kabupaten/Kota Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kabupaten / Kota <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ workManual.city ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!workManual.city" class="relative">
                    <select :value="workCodes.city" @change="onWorkCitySelect" :disabled="!workCodes.province || workLoadings.cities"
                      :class="errors.work_city ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ workLoadings.cities ? 'Memuat...' : !workCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kabupaten/Kota --' }}</option>
                      <option v-for="c in workOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_city" type="text" placeholder="Ketik nama kota/kabupaten" maxlength="100"
                    :class="errors.work_city ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.work_city" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_city) ? errors.work_city[0] : errors.work_city }}</p>
                </div>

                <!-- Kecamatan Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ workManual.district ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!workManual.district" class="relative">
                    <select :value="workCodes.district" @change="onWorkDistrictSelect" :disabled="!workCodes.city || workLoadings.districts"
                      :class="errors.work_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ workLoadings.districts ? 'Memuat...' : !workCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                      <option v-for="d in workOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_district" type="text" placeholder="Ketik nama kecamatan" maxlength="100"
                    :class="errors.work_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.work_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_district) ? errors.work_district[0] : errors.work_district }}</p>
                </div>

                <!-- Kelurahan Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">
                      {{ workManual.sub_district ? 'Pilih dari data' : 'Isi manual' }}
                    </button>
                  </div>
                  <div v-if="!workManual.sub_district" class="relative">
                    <select :value="form.work_sub_district" @change="onWorkVillageSelect" :disabled="!workCodes.district || workLoadings.villages"
                      :class="errors.work_sub_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 dark:text-white/90">
                      <option value="">{{ workLoadings.villages ? 'Memuat...' : !workCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                      <option v-for="v in workOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_sub_district" type="text" placeholder="Ketik nama kelurahan/desa" maxlength="100"
                    :class="errors.work_sub_district ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.work_sub_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_sub_district) ? errors.work_sub_district[0] : errors.work_sub_district }}</p>
                </div>

                <!-- Kode Pos Kerja -->
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kode Pos <span class="text-red-500">*</span></label>
                  <input v-model="form.work_postal_code" type="text" placeholder="Contoh: 68121" maxlength="10"
                    :class="errors.work_postal_code ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.work_postal_code" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_postal_code) ? errors.work_postal_code[0] : errors.work_postal_code }}</p>
                </div>

              </div>
            </ComponentCard>

            <!-- Foto KTP -->
            <ComponentCard title="Foto KTP">
              <div v-if="currentKtpUrl && !newFiles.ktp" class="relative group mb-3">
                <img :src="currentKtpUrl" alt="Foto KTP" class="w-full h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
                <a :href="currentKtpUrl" target="_blank" class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                  <span class="text-white text-xs font-medium">Lihat Penuh</span>
                </a>
              </div>
              <input @change="handleFile('ktp', $event); validateKtp($event)" type="file" accept="image/jpg,image/jpeg,image/png"
                class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
              <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 10MB. Kosongkan jika tidak ingin mengganti.</p>
              <p v-if="errors.ktp" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.ktp) ? errors.ktp[0] : errors.ktp }}</p>
            </ComponentCard>

            <!-- Dokumen -->
            <ComponentCard title="Dokumen">
              <DocumentUploader
                :caregiver-id="Number(route.params.id)"
                :initial-documents="initialDocuments"
              />
            </ComponentCard>

          </div>
        </form>
      </template>
    </div>
  </AdminLayout>
</template>