<script setup>
import { ref, onMounted, watch, computed } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import DocumentUploader from '@/components/common/DocumentUploader.vue'

const router = useRouter()
const currentPageTitle    = ref('Tambah Caregiver')
const loading             = ref(false)
const generalError        = ref('')
const errors              = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)
const showSuccessModal    = ref(false)
const newCaregiverId      = ref(null)
const photoPreview        = ref('')
const ktpPreview          = ref('')
const sameAsHome          = ref(false)
const showDocumentModal   = ref(false)

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

// ───── Auth & Role ─────
const authUser     = JSON.parse(localStorage.getItem('admin_user') ?? '{}')
const isSuperAdmin = authUser.role === 'superadmin'

// ───── Region (hanya superadmin) ─────
const selectedRegion = ref(null)
const region = ref({
  keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null,
})

const onRegionInput = () => {
  region.value.showDropdown = true
  selectedRegion.value      = null
  form.value.region_id      = ''
  clearTimeout(region.value.debounceTimer)
  if (region.value.keyword.length < 2) { region.value.results = []; return }
  region.value.debounceTimer = setTimeout(searchRegion, 400)
}
const onRegionBlur = () => {
  setTimeout(() => { region.value.showDropdown = false }, 150)
}
const searchRegion = async () => {
  region.value.loading = true
  try {
    const res = await axios.get('/admin/regions', {
      params: { keyword: region.value.keyword, limit: 10 },
    })
    region.value.results = res.data.data || []
  } catch {
    region.value.results = []
  } finally {
    region.value.loading = false
  }
}
const selectRegion = (item) => {
  selectedRegion.value      = item
  form.value.region_id      = item.id
  region.value.showDropdown = false
  region.value.keyword      = ''
  delete errors.value.region_id
}
const clearRegion = () => {
  selectedRegion.value = null
  form.value.region_id = ''
  region.value.keyword = ''
  region.value.results = []
}

// ───── Keahlian (LinkedIn-style tags) ─────
const keahlianInput   = ref('')
const keahlianOptions = [
  'Perawatan Lansia', 'Perawatan Pasca Operasi', 'Fisioterapi', 'Perawatan Luka',
  'Perawatan Anak', 'Rehabilitasi', 'Perawatan Paliatif', 'Manajemen Obat',
  'Perawatan Demensia', 'Perawatan Stroke', 'Perawatan Diabetes', 'Terapi Wicara',
]
const filteredKeahlian = ref([])
const showKeahlianDropdown = ref(false)

const onKeahlianInput = () => {
  const q = keahlianInput.value.trim().toLowerCase()
  if (!q) { filteredKeahlian.value = []; return }
  filteredKeahlian.value = keahlianOptions.filter(
    (k) => k.toLowerCase().includes(q) && !form.value.bidang_keahlian.includes(k)
  )
  showKeahlianDropdown.value = true
}
const addKeahlian = (k) => {
  if (!form.value.bidang_keahlian.includes(k)) form.value.bidang_keahlian.push(k)
  keahlianInput.value = ''
  filteredKeahlian.value = []
  showKeahlianDropdown.value = false
}
const addKeahlianFromInput = () => {
  const v = keahlianInput.value.trim()
  if (v && !form.value.bidang_keahlian.includes(v)) form.value.bidang_keahlian.push(v)
  keahlianInput.value = ''
  filteredKeahlian.value = []
  showKeahlianDropdown.value = false
}
const removeKeahlian = (k) => {
  form.value.bidang_keahlian = form.value.bidang_keahlian.filter((x) => x !== k)
}

// ───── Form ─────
const form = ref({
  email:                 '',
  phone:                 '',
  password:              '',
  password_confirmation: '',
  name:                  '',
  nik:                   '',
  no_str:                '',
  birth_place:           '',
  birth_date:            '',
  gender:                '',
  profession:            '',
  bidang_keahlian:       [],
  description:           '',
  photo_profile:         null,
  ktp:                   null,
   region_id: '',
  home_street_address:   '',
  home_district:         '',
  home_sub_district:     '',
  home_city:             '',
  home_province:         '',
  home_postal_code:      '',
  work_street_address:   '',
  work_district:         '',
  work_sub_district:     '',
  work_city:             '',
  work_province:         '',
  work_postal_code:      '',
})

// ───── Same as Home watcher ─────
watch(sameAsHome, (val) => {
  if (val) {
    form.value.work_province     = form.value.home_province
    form.value.work_city         = form.value.home_city
    form.value.work_district     = form.value.home_district
    form.value.work_sub_district = form.value.home_sub_district
    form.value.work_postal_code  = form.value.home_postal_code
    form.value.work_street_address = form.value.home_street_address
    // sync codes too
    workCodes.value.province = homeCodes.value.province
    workCodes.value.city     = homeCodes.value.city
    workCodes.value.district = homeCodes.value.district
    workOptions.value.cities     = homeOptions.value.cities
    workOptions.value.districts  = homeOptions.value.districts
    workOptions.value.villages   = homeOptions.value.villages
  } else {
    form.value.work_province     = ''
    form.value.work_city         = ''
    form.value.work_district     = ''
    form.value.work_sub_district = ''
    form.value.work_postal_code  = ''
    form.value.work_street_address = ''
    workCodes.value = { province: '', city: '', district: '' }
    workOptions.value = { provinces: workOptions.value.provinces, cities: [], districts: [], villages: [] }
  }
})

// ───── Dokumen Queue ─────
const documentQueue     = ref([])
const onDocumentQueued  = (doc) => documentQueue.value.push(doc)
const onDocumentRemoved = (doc) => {
  documentQueue.value = documentQueue.value.filter((d) => d._tempId !== doc._tempId)
}
const uploadQueuedDocuments = async (caregiverId) => {
  for (const doc of documentQueue.value) {
    const fd = new FormData()
    fd.append('file', doc.file)
    if (doc.name) fd.append('name', doc.name)
    if (doc.type) fd.append('type', doc.type)
    await axios.post(`/admin/caregivers/${caregiverId}/documents`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
  }
}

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
  form.value.home_sub_district = e.target.value
  delete errors.value.home_sub_district
}
const toggleHomeManual = (field) => {
  homeManual.value[field] = !homeManual.value[field]
  if (field === 'province') {
    form.value.home_province = ''; form.value.home_city = ''; form.value.home_district = ''; form.value.home_sub_district = ''
    homeCodes.value = { province: '', city: '', district: '' }
    homeOptions.value = { provinces: homeOptions.value.provinces, cities: [], districts: [], villages: [] }
    homeManual.value.city = false; homeManual.value.district = false; homeManual.value.sub_district = false
  } else if (field === 'city') {
    form.value.home_city = ''; form.value.home_district = ''; form.value.home_sub_district = ''
    homeCodes.value.city = ''; homeCodes.value.district = ''
    homeOptions.value.cities = []; homeOptions.value.districts = []; homeOptions.value.villages = []
    homeManual.value.district = false; homeManual.value.sub_district = false
  } else if (field === 'district') {
    form.value.home_district = ''; form.value.home_sub_district = ''
    homeCodes.value.district = ''; homeOptions.value.districts = []; homeOptions.value.villages = []
    homeManual.value.sub_district = false
  } else if (field === 'sub_district') {
    form.value.home_sub_district = ''; homeOptions.value.villages = []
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
  workCodes.value.province = selected.code; form.value.work_province = selected.name
  form.value.work_city = ''; form.value.work_district = ''; form.value.work_sub_district = ''
  workCodes.value.city = ''; workCodes.value.district = ''
  workOptions.value.cities = []; workOptions.value.districts = []; workOptions.value.villages = []
  delete errors.value.work_province
  workLoadings.value.cities = true
  try {
    const res = await axios.get(`/api/satusehat/kabupaten/${selected.code}`)
    workOptions.value.cities = res.data?.data ?? []
  } catch { workOptions.value.cities = [] } finally { workLoadings.value.cities = false }
}
const onWorkCitySelect = async (e) => {
  const selected = workOptions.value.cities.find((c) => c.code === e.target.value)
  if (!selected) return
  workCodes.value.city = selected.code; form.value.work_city = selected.name
  form.value.work_district = ''; form.value.work_sub_district = ''
  workCodes.value.district = ''; workOptions.value.districts = []; workOptions.value.villages = []
  delete errors.value.work_city
  workLoadings.value.districts = true
  try {
    const res = await axios.get(`/api/satusehat/kecamatan/${selected.code}`)
    workOptions.value.districts = res.data?.data ?? []
  } catch { workOptions.value.districts = [] } finally { workLoadings.value.districts = false }
}
const onWorkDistrictSelect = async (e) => {
  const selected = workOptions.value.districts.find((d) => d.code === e.target.value)
  if (!selected) return
  workCodes.value.district = selected.code; form.value.work_district = selected.name
  form.value.work_sub_district = ''; workOptions.value.villages = []
  delete errors.value.work_district
  workLoadings.value.villages = true
  try {
    const res = await axios.get(`/api/satusehat/kelurahan/${selected.code}`)
    workOptions.value.villages = res.data?.data ?? []
  } catch { workOptions.value.villages = [] } finally { workLoadings.value.villages = false }
}
const onWorkVillageSelect = (e) => {
  form.value.work_sub_district = e.target.value
  delete errors.value.work_sub_district
}
const toggleWorkManual = (field) => {
  workManual.value[field] = !workManual.value[field]
  if (field === 'province') {
    form.value.work_province = ''; form.value.work_city = ''; form.value.work_district = ''; form.value.work_sub_district = ''
    workCodes.value = { province: '', city: '', district: '' }
    workOptions.value = { provinces: workOptions.value.provinces, cities: [], districts: [], villages: [] }
    workManual.value.city = false; workManual.value.district = false; workManual.value.sub_district = false
  } else if (field === 'city') {
    form.value.work_city = ''; form.value.work_district = ''; form.value.work_sub_district = ''
    workCodes.value.city = ''; workCodes.value.district = ''
    workOptions.value.cities = []; workOptions.value.districts = []; workOptions.value.villages = []
    workManual.value.district = false; workManual.value.sub_district = false
  } else if (field === 'district') {
    form.value.work_district = ''; form.value.work_sub_district = ''
    workCodes.value.district = ''; workOptions.value.districts = []; workOptions.value.villages = []
    workManual.value.sub_district = false
  } else if (field === 'sub_district') {
    form.value.work_sub_district = ''; workOptions.value.villages = []
  }
}

// ───── onMounted ─────
onMounted(async () => {
  await Promise.all([loadHomeProvinces(), loadWorkProvinces()])
})

// ───── File Handlers ─────
const handlePhotoProfileChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  validatePhotoProfile(event)
  if (!errors.value.photo_profile) {
    form.value.photo_profile = file
    photoPreview.value = URL.createObjectURL(file)
  }
}
const handleKtpChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  validateKtp(event)
  if (!errors.value.ktp) {
    form.value.ktp = file
    ktpPreview.value = URL.createObjectURL(file)
  }
}

// ───── Submit ─────
const finishAndRedirect = () => router.push(`/caregiver/${newCaregiverId.value}`)

const handleSubmit = async () => {
  errors.value       = {}
  generalError.value = ''

  if (!fasyankesManual.value && !sameAsHome.value && !form.value.work_street_address) {
    errors.value.work_street_address = 'Tempat kerja wajib dipilih.'
    return
  }

  loading.value = true
  const fd = new FormData()
  Object.entries(form.value).forEach(([key, value]) => {
    if (key === 'bidang_keahlian') {
      value.forEach((v) => fd.append('bidang_keahlian[]', v))
      return
    }
    if (value !== null && value !== '') {
      if (key === 'phone') fd.append(key, '0' + value)
      else if (value instanceof File) fd.append(key, value)
      else fd.append(key, value)
    }
  })

  try {
    const res         = await axios.post('/admin/caregivers', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    const caregiverId = res.data.data.user_id
    if (documentQueue.value.length > 0) await uploadQueuedDocuments(caregiverId)
    newCaregiverId.value   = caregiverId
    showSuccessModal.value = true
    setTimeout(() => {
      showSuccessModal.value = false
      router.push(caregiverId ? `/caregiver/${caregiverId}` : '/caregivers')
    }, 2000)
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    loading.value = false
  }
}

// ───── Validasi ─────
const validateEmail = () => {
  if (!form.value.email) errors.value.email = 'Email wajib diisi.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email)) errors.value.email = 'Format email tidak valid.'
  else delete errors.value.email
}
const validatePhone = () => {
  const v = form.value.phone
  if (!v) errors.value.phone = 'Nomor telepon wajib diisi.'
  else if (!/^\d+$/.test(v)) errors.value.phone = 'Hanya boleh angka.'
  else if (!v.startsWith('8')) errors.value.phone = 'Harus diawali angka 8.'
  else if (v.length < 9 || v.length > 13) errors.value.phone = 'Harus 9–13 digit (tanpa +62).'
  else delete errors.value.phone
}
const validatePassword = () => {
  const v = form.value.password
  if (!v) errors.value.password = 'Password wajib diisi.'
  else if (v.length < 8) errors.value.password = 'Minimal 8 karakter.'
  else if (!/[a-z]/.test(v)) errors.value.password = 'Harus ada huruf kecil.'
  else if (!/[A-Z]/.test(v)) errors.value.password = 'Harus ada huruf kapital.'
  else if (!/[0-9]/.test(v)) errors.value.password = 'Harus ada angka.'
  else delete errors.value.password
  if (form.value.password_confirmation) validatePasswordConfirm()
}
const validatePasswordConfirm = () => {
  if (!form.value.password_confirmation) errors.value.password_confirmation = 'Wajib diisi.'
  else if (form.value.password_confirmation !== form.value.password) errors.value.password_confirmation = 'Password tidak cocok.'
  else delete errors.value.password_confirmation
}
const validateNik = () => {
  const v = form.value.nik
  if (!v) errors.value.nik = 'NIK wajib diisi.'
  else if (!/^\d+$/.test(v)) errors.value.nik = 'Hanya angka.'
  else if (v.length !== 16) errors.value.nik = 'Harus 16 digit.'
  else delete errors.value.nik
}
const validateNoStr = () => {
  const v = form.value.no_str
  if (!v) errors.value.no_str = 'No. STR wajib diisi.'
  else if (v.length > 255) errors.value.no_str = 'Maks 255 karakter.'
  else delete errors.value.no_str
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
  if (sel > new Date()) errors.value.birth_date = 'Tidak boleh lebih dari hari ini.'
  else if (sel > minAge) errors.value.birth_date = 'Minimal berusia 17 tahun.'
  else delete errors.value.birth_date
}
const validateGender = () => {
  if (!form.value.gender) errors.value.gender = 'Wajib dipilih.'
  else if (!['male', 'female'].includes(form.value.gender)) errors.value.gender = 'Tidak valid.'
  else delete errors.value.gender
}
const profesiOptions = ['Caregiver', 'Perawat', 'Dokter', 'Bidan', 'Fisioterapis']
const validateProfession = () => {
  if (!form.value.profession) errors.value.profession = 'Wajib dipilih.'
  else if (!profesiOptions.includes(form.value.profession)) errors.value.profession = 'Tidak valid.'
  else delete errors.value.profession
}
const validatePhotoProfile = (event) => {
  const file = event.target.files[0]
  if (!file) errors.value.photo_profile = 'Foto profil wajib diupload.'
  else if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.photo_profile = 'Harus JPG atau PNG.'
  else if (file.size > 5 * 1024 * 1024) errors.value.photo_profile = 'Maks 5MB.'
  else delete errors.value.photo_profile
}
const validateKtp = (event) => {
  const file = event.target.files[0]
  if (!file) errors.value.ktp = 'Foto KTP wajib diupload.'
  else if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.ktp = 'Harus JPG atau PNG.'
  else if (file.size > 10 * 1024 * 1024) errors.value.ktp = 'Maks 10MB.'
  else delete errors.value.ktp
}

// ───── Reusable select/input classes ─────
const inputCls = (field) =>
  `h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 ${
    errors.value[field]
      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'
  }`
const selectCls = (field, hasValue = true) =>
  `h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 ${
    errors.value[field]
      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'
  } ${hasValue ? 'text-gray-800 dark:text-white/90' : 'text-gray-400'}`
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Tambah Caregiver">
        <form @submit.prevent="handleSubmit" class="space-y-0">

          <!-- ══════════════════════════════════════════
               SUBSECTION 1 · Informasi Personal
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">1</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Informasi Personal</h4>
              </div>
            </div>
            <div class="p-5 space-y-5">

              <!-- Row 1: Nama + Jenis Kelamin -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap <span class="text-red-500">*</span></label>
                  <input v-model="form.name" type="text" placeholder="Nama lengkap"
                    @input="validateName" @blur="validateName" :class="inputCls('name')" />
                  <p v-if="errors.name" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis Kelamin <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <select v-model="form.gender" @change="validateGender" :class="selectCls('gender', !!form.gender)">
                      <option value="" disabled>Pilih jenis kelamin</option>
                      <option value="male">Laki-laki</option>
                      <option value="female">Perempuan</option>
                    </select>
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.gender" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.gender) ? errors.gender[0] : errors.gender }}</p>
                </div>
              </div>

              <!-- Row 2: Tempat Lahir + Tanggal Lahir -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tempat Lahir <span class="text-red-500">*</span></label>
                  <input v-model="form.birth_place" type="text" placeholder="Kota kelahiran"
                    @input="validateBirthPlace" @blur="validateBirthPlace" :class="inputCls('birth_place')" />
                  <p v-if="errors.birth_place" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.birth_place) ? errors.birth_place[0] : errors.birth_place }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tanggal Lahir <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <flat-pickr v-model="form.birth_date" :config="flatpickrConfig" placeholder="Pilih tanggal lahir"
                      @on-change="validateBirthDate" :class="inputCls('birth_date') + ' pr-11'" />
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.birth_date" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.birth_date) ? errors.birth_date[0] : errors.birth_date }}</p>
                </div>
              </div>

              <!-- Row 3: Email + No HP -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
                  <input v-model="form.email" type="email" placeholder="email@example.com"
                    @input="validateEmail" @blur="validateEmail" :class="inputCls('email')" />
                  <p v-if="errors.email" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.email) ? errors.email[0] : errors.email }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nomor Telepon <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500 pointer-events-none select-none">+62</span>
                    <input v-model="form.phone" type="text" placeholder="8xxxxxxxxxx" maxlength="13"
                      @input="validatePhone" @blur="validatePhone"
                      :class="[inputCls('phone'), 'pl-12']" />
                  </div>
                  <p v-if="errors.phone" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.phone) ? errors.phone[0] : errors.phone }}</p>
                </div>
              </div>

              <!-- Row 4: NIK + Foto Profil -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">NIK <span class="text-red-500">*</span></label>
                  <input v-model="form.nik" type="text" placeholder="16 digit NIK" maxlength="16"
                    @input="validateNik" @blur="validateNik" :class="inputCls('nik')" />
                  <p v-if="errors.nik" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.nik) ? errors.nik[0] : errors.nik }}</p>
                </div>
                <!-- Foto Profil -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Profil <span class="text-red-500">*</span></label>
                  <div class="flex items-center gap-3">
                    <!-- Preview avatar kecil -->
                    <div class="shrink-0">
                      <div v-if="photoPreview" class="relative group w-11 h-11">
                        <img :src="photoPreview" alt="Preview" class="w-11 h-11 rounded-full object-cover ring-2 ring-brand-200 dark:ring-brand-500/30" />
                        <button type="button" @click="photoPreview = ''; form.photo_profile = null"
                          class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition">
                          <svg width="8" height="8" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                        </button>
                      </div>
                      <div v-else class="w-11 h-11 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center ring-2 ring-gray-100 dark:ring-gray-700">
                        <svg class="h-5 w-5 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                      </div>
                    </div>
                    <div class="flex-1 min-w-0">
                      <input @change="handlePhotoProfileChange" type="file" accept="image/jpg,image/jpeg,image/png"
                        class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
                      <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 5MB</p>
                    </div>
                  </div>
                  <p v-if="errors.photo_profile" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.photo_profile) ? errors.photo_profile[0] : errors.photo_profile }}</p>
                </div>
              </div>

            </div>
          </div>

          <!-- ══════════════════════════════════════════
               SUBSECTION 2 · Tentang Caregiver
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">2</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Tentang Caregiver</h4>
              </div>
            </div>
            <div class="p-5 space-y-5">

              <!-- Row 1: Profesi + Wilayah (placeholder info) -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Profesi <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <select v-model="form.profession" @change="validateProfession" :class="selectCls('profession', !!form.profession)">
                      <option value="" disabled>Pilih profesi</option>
                      <option value="Caregiver">Caregiver</option>
                      <option value="Perawat">Perawat</option>
                      <option value="Dokter">Dokter</option>
                      <option value="Bidan">Bidan</option>
                      <option value="Fisioterapis">Fisioterapis</option>
                    </select>
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.profession" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.profession) ? errors.profession[0] : errors.profession }}</p>
                </div>
                <div v-if="isSuperAdmin">
                  <div>
                    <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                      Wilayah <span class="text-red-500">*</span>
                    </label>

                    <!-- Admin biasa: read-only -->
                    <div v-if="!isSuperAdmin"
                      class="flex items-center h-11 rounded-lg border border-gray-200 bg-gray-50 px-4 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                      {{ authUser.region_name ?? 'Wilayah otomatis dari akun Anda' }}
                    </div>

                    <!-- Superadmin: sudah dipilih -->
                    <template v-else>
                      <div v-if="selectedRegion"
                        class="flex items-center gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-2.5 dark:border-brand-700 dark:bg-brand-500/10">
                        <div class="flex-1 min-w-0">
                          <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedRegion.name }}</p>
                          <p v-if="selectedRegion.kabupaten" class="text-xs text-gray-400 truncate">{{ selectedRegion.kabupaten.name }}</p>
                        </div>
                        <button type="button" @click="clearRegion"
                          class="shrink-0 text-gray-400 hover:text-error-500 transition-colors">
                          <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                            <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                          </svg>
                        </button>
                      </div>

                      <!-- Superadmin: search input -->
                      <div v-else class="relative">
                        <input v-model="region.keyword" type="text" placeholder="Ketik nama wilayah..."
                          @input="onRegionInput" @focus="region.showDropdown = true" @blur="onRegionBlur"
                          :class="inputCls('region_id') + ' pr-10'" />
                        <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                          <svg v-if="region.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z" />
                          </svg>
                          <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z" />
                          </svg>
                        </span>

                        <!-- Dropdown -->
                        <div v-if="region.showDropdown && (region.results.length > 0 || region.keyword.length >= 2)"
                          class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-52 overflow-y-auto">
                          <template v-if="region.results.length > 0">
                            <button v-for="item in region.results" :key="item.id" type="button"
                              @mousedown.prevent="selectRegion(item)"
                              class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">
                              <p class="text-sm text-gray-800 dark:text-white/90">{{ item.name }}</p>
                              <p v-if="item.kabupaten" class="text-xs text-gray-400 mt-0.5">{{ item.kabupaten.name }}</p>
                            </button>
                          </template>
                          <div v-else class="px-4 py-3 text-sm text-gray-400 text-center">
                            {{ region.keyword.length >= 2 ? 'Wilayah tidak ditemukan' : 'Ketik minimal 2 karakter...' }}
                          </div>
                        </div>
                      </div>

                      <p v-if="errors.region_id" class="mt-1.5 text-xs text-error-500">
                        {{ Array.isArray(errors.region_id) ? errors.region_id[0] : errors.region_id }}
                      </p>
                    </template>
                  </div>
                </div>
              </div>

              <!-- Row 2: No STR -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. STR <span class="text-red-500">*</span></label>
                  <input v-model="form.no_str" type="text" placeholder="Nomor STR"
                    @input="validateNoStr" @blur="validateNoStr" :class="inputCls('no_str')" />
                  <p v-if="errors.no_str" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.no_str) ? errors.no_str[0] : errors.no_str }}</p>
                </div>
              </div>

              <!-- Row 3: Bidang Keahlian (tag input) -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Bidang Keahlian</label>
                <!-- Tags display -->
                <div class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 flex flex-wrap gap-1.5 focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 transition">
                  <span v-for="k in form.bidang_keahlian" :key="k"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/30 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:text-brand-300">
                    {{ k }}
                    <button type="button" @click="removeKeahlian(k)" class="hover:text-error-500 transition-colors">
                      <svg width="10" height="10" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                    </button>
                  </span>
                  <input v-model="keahlianInput" type="text" placeholder="Ketik keahlian, tekan Enter..."
                    @input="onKeahlianInput" @keydown.enter.prevent="addKeahlianFromInput"
                    @focus="onKeahlianInput" @blur="() => setTimeout(() => showKeahlianDropdown = false, 150)"
                    class="flex-1 min-w-[140px] bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none dark:text-white/90 dark:placeholder:text-white/30" />
                </div>
                <!-- Dropdown suggestions -->
                <div v-if="showKeahlianDropdown && filteredKeahlian.length > 0"
                  class="relative z-40 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto">
                  <button v-for="k in filteredKeahlian" :key="k" type="button"
                    @mousedown.prevent="addKeahlian(k)"
                    class="w-full px-4 py-2.5 text-left text-sm text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">
                    {{ k }}
                  </button>
                </div>
                <p class="mt-1 text-xs text-gray-400">Pilih dari saran atau ketik lalu tekan Enter untuk menambahkan.</p>
              </div>

              <!-- Row 4: Deskripsi -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi</label>
                <textarea v-model="form.description" placeholder="Deskripsi singkat (opsional)" rows="3"
                  class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
              </div>

            </div>
          </div>

          <!-- ══════════════════════════════════════════
               SUBSECTION 3 · Alamat Rumah
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">3</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Alamat Rumah</h4>
              </div>
            </div>
            <div class="p-5">
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

                <!-- Provinsi -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.province ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!homeManual.province" class="relative">
                    <select :value="homeCodes.province" @change="onHomeProvinceSelect" :disabled="homeLoadings.provinces" :class="selectCls('home_province', !!homeCodes.province)">
                      <option value="">{{ homeLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                      <option v-for="p in homeOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_province" type="text" placeholder="Ketik nama provinsi" maxlength="100" :class="inputCls('home_province')" />
                  <p v-if="errors.home_province" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_province) ? errors.home_province[0] : errors.home_province }}</p>
                </div>

                <!-- Kabupaten/Kota -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kabupaten / Kota <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.city ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!homeManual.city" class="relative">
                    <select :value="homeCodes.city" @change="onHomeCitySelect" :disabled="!homeCodes.province || homeLoadings.cities" :class="selectCls('home_city', !!homeCodes.city)">
                      <option value="">{{ homeLoadings.cities ? 'Memuat...' : !homeCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kabupaten/Kota --' }}</option>
                      <option v-for="c in homeOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_city" type="text" placeholder="Ketik nama kota/kabupaten" maxlength="100" :class="inputCls('home_city')" />
                  <p v-if="errors.home_city" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_city) ? errors.home_city[0] : errors.home_city }}</p>
                </div>

                <!-- Kecamatan -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.district ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!homeManual.district" class="relative">
                    <select :value="homeCodes.district" @change="onHomeDistrictSelect" :disabled="!homeCodes.city || homeLoadings.districts" :class="selectCls('home_district', !!homeCodes.district)">
                      <option value="">{{ homeLoadings.districts ? 'Memuat...' : !homeCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                      <option v-for="d in homeOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_district" type="text" placeholder="Ketik nama kecamatan" maxlength="100" :class="inputCls('home_district')" />
                  <p v-if="errors.home_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_district) ? errors.home_district[0] : errors.home_district }}</p>
                </div>

                <!-- Kelurahan -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleHomeManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.sub_district ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!homeManual.sub_district" class="relative">
                    <select :value="form.home_sub_district" @change="onHomeVillageSelect" :disabled="!homeCodes.district || homeLoadings.villages" :class="selectCls('home_sub_district', !!form.home_sub_district)">
                      <option value="">{{ homeLoadings.villages ? 'Memuat...' : !homeCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                      <option v-for="v in homeOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="homeLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.home_sub_district" type="text" placeholder="Ketik nama kelurahan/desa" maxlength="100" :class="inputCls('home_sub_district')" />
                  <p v-if="errors.home_sub_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_sub_district) ? errors.home_sub_district[0] : errors.home_sub_district }}</p>
                </div>

                <!-- Kode Pos -->
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kode Pos <span class="text-red-500">*</span></label>
                  <input v-model="form.home_postal_code" type="text" placeholder="Contoh: 68121" maxlength="10" :class="inputCls('home_postal_code')" />
                  <p v-if="errors.home_postal_code" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_postal_code) ? errors.home_postal_code[0] : errors.home_postal_code }}</p>
                </div>

                <!-- Alamat Lengkap -->
                <div class="sm:col-span-2">
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Jalan / Alamat Lengkap <span class="text-red-500">*</span></label>
                  <textarea v-model="form.home_street_address" placeholder="Contoh: Jl. Mawar No. 10 RT 01/RW 02" rows="2"
                    :class="['w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', errors.value?.home_street_address ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700']"></textarea>
                  <p v-if="errors.home_street_address" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.home_street_address) ? errors.home_street_address[0] : errors.home_street_address }}</p>
                </div>

              </div>
            </div>
          </div>

          <!-- ══════════════════════════════════════════
               SUBSECTION 4 · Alamat Kerja
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">4</span>
                  <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Alamat Kerja (Fasyankes)</h4>
                </div>
                <!-- Checkbox sama dengan rumah -->
                <label class="flex items-center gap-2 cursor-pointer select-none">
                  <div class="relative">
                    <input type="checkbox" v-model="sameAsHome" class="sr-only peer" />
                    <div class="h-4 w-4 rounded border-2 border-gray-300 dark:border-gray-600 peer-checked:border-brand-500 peer-checked:bg-brand-500 transition-colors flex items-center justify-center">
                      <svg v-if="sameAsHome" class="text-white" width="10" height="10" viewBox="0 0 12 12" fill="none"><path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                  </div>
                  <span class="text-xs text-gray-600 dark:text-gray-400">Sama dengan alamat rumah</span>
                </label>
              </div>
            </div>
            <div class="p-5">
              <div :class="sameAsHome ? 'opacity-50 pointer-events-none' : ''" class="grid grid-cols-1 gap-4 sm:grid-cols-2 transition-opacity">

                <!-- Provinsi Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.province ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!workManual.province" class="relative">
                    <select :value="workCodes.province" @change="onWorkProvinceSelect" :disabled="workLoadings.provinces" :class="selectCls('work_province', !!workCodes.province)">
                      <option value="">{{ workLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                      <option v-for="p in workOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_province" type="text" placeholder="Ketik nama provinsi" maxlength="100" :class="inputCls('work_province')" />
                  <p v-if="errors.work_province" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_province) ? errors.work_province[0] : errors.work_province }}</p>
                </div>

                <!-- Kab/Kota Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kabupaten / Kota <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.city ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!workManual.city" class="relative">
                    <select :value="workCodes.city" @change="onWorkCitySelect" :disabled="!workCodes.province || workLoadings.cities" :class="selectCls('work_city', !!workCodes.city)">
                      <option value="">{{ workLoadings.cities ? 'Memuat...' : !workCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kabupaten/Kota --' }}</option>
                      <option v-for="c in workOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_city" type="text" placeholder="Ketik nama kota/kabupaten" maxlength="100" :class="inputCls('work_city')" />
                  <p v-if="errors.work_city" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_city) ? errors.work_city[0] : errors.work_city }}</p>
                </div>

                <!-- Kecamatan Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.district ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!workManual.district" class="relative">
                    <select :value="workCodes.district" @change="onWorkDistrictSelect" :disabled="!workCodes.city || workLoadings.districts" :class="selectCls('work_district', !!workCodes.district)">
                      <option value="">{{ workLoadings.districts ? 'Memuat...' : !workCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                      <option v-for="d in workOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_district" type="text" placeholder="Ketik nama kecamatan" maxlength="100" :class="inputCls('work_district')" />
                  <p v-if="errors.work_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_district) ? errors.work_district[0] : errors.work_district }}</p>
                </div>

                <!-- Kelurahan Kerja -->
                <div>
                  <div class="flex items-center justify-between mb-1">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa <span class="text-red-500">*</span></label>
                    <button type="button" @click="toggleWorkManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.sub_district ? 'Pilih dari data' : 'Isi manual' }}</button>
                  </div>
                  <div v-if="!workManual.sub_district" class="relative">
                    <select :value="form.work_sub_district" @change="onWorkVillageSelect" :disabled="!workCodes.district || workLoadings.villages" :class="selectCls('work_sub_district', !!form.work_sub_district)">
                      <option value="">{{ workLoadings.villages ? 'Memuat...' : !workCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                      <option v-for="v in workOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg v-if="workLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                  </div>
                  <input v-else v-model="form.work_sub_district" type="text" placeholder="Ketik nama kelurahan/desa" maxlength="100" :class="inputCls('work_sub_district')" />
                  <p v-if="errors.work_sub_district" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_sub_district) ? errors.work_sub_district[0] : errors.work_sub_district }}</p>
                </div>

                <!-- Kode Pos Kerja -->
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kode Pos <span class="text-red-500">*</span></label>
                  <input v-model="form.work_postal_code" type="text" placeholder="Contoh: 68121" maxlength="10" :class="inputCls('work_postal_code')" />
                  <p v-if="errors.work_postal_code" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.work_postal_code) ? errors.work_postal_code[0] : errors.work_postal_code }}</p>
                </div>

                <!-- Fasyankes / Alamat Kerja -->
                <div class="sm:col-span-2">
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
                    :class="inputCls('work_street_address')" />

                  <div v-else class="relative">
                    <div class="relative">
                      <input v-model="fasyankes.keyword" type="text" placeholder="Ketik nama fasyankes..."
                        @input="onFasyankesInput" @focus="onFasyankesInput" @blur="onFasyankesBlur"
                        :class="inputCls('work_street_address') + ' pr-10'" />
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

              </div>
            </div>
          </div>

          <!-- ══════════════════════════════════════════
               SUBSECTION 5 · Berkas Dokumen
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">5</span>
                  <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Berkas Dokumen</h4>
                </div>
                <button type="button" @click="showDocumentModal = true"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-brand-600 transition">
                  <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                  </svg>
                  Tambah Dokumen
                </button>
              </div>
            </div>
            <div class="p-5">

              <!-- Foto KTP -->
              <div class="mb-5">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto KTP <span class="text-red-500">*</span></label>
                <div class="flex items-start gap-4">
                  <div v-if="ktpPreview" class="relative shrink-0">
                    <img :src="ktpPreview" alt="Preview KTP" class="h-20 w-32 rounded-lg object-cover ring-2 ring-brand-200 dark:ring-brand-500/30" />
                    <button type="button" @click="ktpPreview = ''; form.ktp = null"
                      class="absolute -top-1.5 -right-1.5 flex h-5 w-5 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition shadow-sm">
                      <svg width="8" height="8" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                    </button>
                  </div>
                  <div v-else class="shrink-0 h-20 w-32 rounded-lg bg-gray-100 dark:bg-gray-800 flex flex-col items-center justify-center gap-1 border border-dashed border-gray-300 dark:border-gray-700">
                    <svg class="h-7 w-7 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" />
                    </svg>
                    <span class="text-xs text-gray-400">KTP</span>
                  </div>
                  <div class="flex-1 min-w-0">
                    <input @change="handleKtpChange" type="file" accept="image/jpg,image/jpeg,image/png"
                      class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
                    <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 10MB</p>
                    <p v-if="errors.ktp" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.ktp) ? errors.ktp[0] : errors.ktp }}</p>
                  </div>
                </div>
              </div>

              <hr class="border-gray-100 dark:border-gray-800 mb-5" />

              <!-- List Dokumen Queue -->
              <div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-400 mb-1">Dokumen Lainnya</p>
                <p class="text-xs text-gray-400 mb-3">Opsional. Bisa ditambah/diubah setelah caregiver disimpan.</p>

                <!-- Empty state -->
                <div v-if="documentQueue.length === 0"
                  class="flex flex-col items-center justify-center rounded-lg border border-dashed border-gray-200 dark:border-gray-700 py-8 text-center">
                  <svg class="h-8 w-8 text-gray-300 dark:text-gray-600 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  </svg>
                  <p class="text-sm text-gray-400">Belum ada dokumen ditambahkan</p>
                  <button type="button" @click="showDocumentModal = true"
                    class="mt-2 text-xs text-brand-500 hover:text-brand-600 transition font-medium">
                    + Tambah sekarang
                  </button>
                </div>

                <!-- Document list -->
                <ul v-else class="space-y-2">
                  <li v-for="doc in documentQueue" :key="doc._tempId"
                    class="flex items-center gap-3 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/40 px-4 py-3">
                    <!-- Icon file -->
                    <div class="shrink-0 flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                      <svg class="h-4.5 w-4.5 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                      </svg>
                    </div>
                    <!-- Info -->
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ doc.name || doc.file?.name || 'Dokumen' }}</p>
                      <p class="text-xs text-gray-400 mt-0.5">{{ doc.type || '-' }} · {{ doc.file ? (doc.file.size / 1024 / 1024).toFixed(2) + ' MB' : '' }}</p>
                    </div>
                    <!-- Hapus -->
                    <button type="button" @click="onDocumentRemoved(doc)"
                      class="shrink-0 text-gray-400 hover:text-error-500 transition-colors">
                      <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                        <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                      </svg>
                    </button>
                  </li>
                </ul>
              </div>

            </div>
          </div>

          <!-- ══════════════════════════════════════════
               SUBSECTION 6 · Password
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">6</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Keamanan Akun</h4>
              </div>
            </div>
            <div class="p-5">
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Password <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <input :type="showPassword ? 'text' : 'password'" v-model="form.password" placeholder="Min. 8 karakter"
                      @input="validatePassword" @blur="validatePassword" :class="[inputCls('password'), 'pr-11']" />
                    <span @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                      <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.password) ? errors.password[0] : errors.password }}</p>
                </div>

                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Password <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <input :type="showPasswordConfirm ? 'text' : 'password'" v-model="form.password_confirmation" placeholder="Ulangi password"
                      @input="validatePasswordConfirm" @blur="validatePasswordConfirm" :class="[inputCls('password_confirmation'), 'pr-11']" />
                    <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                      <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.password_confirmation) ? errors.password_confirmation[0] : errors.password_confirmation }}</p>
                </div>

              </div>
            </div>
          </div>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <!-- Tombol Aksi -->
          <div class="flex justify-end gap-3 pt-2">
            <button type="button" @click="$router.back()"
              class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="submit" :disabled="loading"
              class="inline-flex items-center gap-2 px-6 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition font-medium">
              <svg v-if="loading" class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
              {{ loading ? 'Menyimpan...' : 'Simpan Caregiver' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>

    <!-- Success Modal -->
    <Teleport to="body">
      <div v-if="showSuccessModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="flex flex-col items-center text-center gap-3">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/10">
              <svg class="h-7 w-7 text-success-500" viewBox="0 0 24 24" fill="none">
                <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
            <div>
              <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">Caregiver Berhasil Ditambahkan!</h4>
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Data dan dokumen telah berhasil disimpan.</p>
            </div>
          </div>
          <div class="mt-6 flex justify-center">
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Document Modal -->
    <Teleport to="body">
      <div v-if="showDocumentModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="showDocumentModal = false" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Header -->
          <div class="flex items-center justify-between mb-5">
            <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">Tambah Dokumen</h4>
            <button type="button" @click="showDocumentModal = false"
              class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
              <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
              </svg>
            </button>
          </div>

          <!-- DocumentUploader -->
          <DocumentUploader :caregiver-id="0" :offline-mode="true" :initial-documents="[]"
            @queued="onDocumentQueued" @deleted="onDocumentRemoved" />

          <!-- Footer -->
          <div class="mt-5 flex justify-end">
            <button type="button" @click="showDocumentModal = false"
              class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 transition">
              Selesai
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>