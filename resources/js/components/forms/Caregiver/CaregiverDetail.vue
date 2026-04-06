<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import DocumentUploader from '@/components/common/DocumentUploader.vue'

const route  = useRoute()
const router = useRouter()

const currentPageTitle = ref('Detail Caregiver')
const caregiver        = ref(null)
const pageLoading      = ref(true)
const pageError        = ref('')

// ── Helpers ───────────────────────────────────────────────
const formatDate = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-'
const genderLabel = (v) => v === 'male' ? 'Laki-laki' : v === 'female' ? 'Perempuan' : '—'
const statusLabel = (v) => ({ active: 'Aktif', inactive: 'Nonaktif', suspended: 'Suspended', pending: 'Pending', request_delete: 'Request Delete' })[v] ?? v
const statusClass = (v) => ({
  active:         'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
  inactive:       'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400',
  suspended:      'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400',
  pending:        'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
  request_delete: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
})[v] ?? 'bg-gray-100 text-gray-600'

const maxBirthDate = (() => {
  const d = new Date(); d.setFullYear(d.getFullYear() - 17); return d.toISOString().split('T')[0]
})()
const flatpickrConfig = { locale: Indonesian, dateFormat: 'Y-m-d', maxDate: maxBirthDate }

const keahlianOptions = [
  'Perawatan Lansia','Perawatan Pasca Operasi','Fisioterapi','Perawatan Luka',
  'Perawatan Anak','Rehabilitasi','Perawatan Paliatif','Manajemen Obat',
  'Perawatan Demensia','Perawatan Stroke','Perawatan Diabetes','Terapi Wicara',
]
const profesiOptions = ['Caregiver','Perawat','Dokter','Bidan','Fisioterapis']
const statusOptions  = [
  { value: 'active',         label: 'Aktif' },
  { value: 'inactive',       label: 'Nonaktif' },
  { value: 'suspended',      label: 'Suspended' },
  { value: 'pending',        label: 'Pending' },
  { value: 'request_delete', label: 'Request Delete' },
]

// ── Load ──────────────────────────────────────────────────
onMounted(async () => {
  try {
    const res = await axios.get(`/admin/caregivers/${route.params.id}`)
    caregiver.value = res.data.data || res.data
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data caregiver.'
  } finally {
    pageLoading.value = false
  }
})

// ── Delete ────────────────────────────────────────────────
const showDeleteModal = ref(false)
const deleteLoading   = ref(false)
const deleteError     = ref('')
const confirmDelete   = async () => {
  deleteLoading.value = true; deleteError.value = ''
  try {
    await axios.delete(`/admin/caregivers/${route.params.id}`)
    router.push('/caregiver')
  } catch (err) {
    deleteError.value = err.response?.data?.message || 'Gagal menghapus caregiver.'
  } finally { deleteLoading.value = false }
}

// ── INPUT CLASSES ─────────────────────────────────────────
const inputCls = (err) =>
  `h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 ${
    err ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'
  }`

// ════════════════════════════════════════════════════════
// SECTION 1 · Profil — modal ubah foto, nama, status
// ════════════════════════════════════════════════════════
const showEditProfilModal = ref(false)
const editProfilLoading   = ref(false)
const editProfilError     = ref('')
const editProfilErrors    = ref({})
const editProfilForm      = ref({ name: '', status: 'active', photo: null })
const photoPreview        = ref(null)

const openEditProfil = () => {
  editProfilForm.value = { name: caregiver.value.name || '', status: caregiver.value.status || 'active', photo: null }
  photoPreview.value      = caregiver.value.photo_profile || null
  editProfilError.value   = ''
  editProfilErrors.value  = {}
  showEditProfilModal.value = true
}
const onPhotoChange = (e) => {
  const file = e.target.files[0]; if (!file) return
  editProfilForm.value.photo = file
  photoPreview.value = URL.createObjectURL(file)
}
const confirmEditProfil = async () => {
  editProfilErrors.value = {}
  if (!editProfilForm.value.name.trim()) { editProfilErrors.value.name = 'Nama wajib diisi.'; return }
  editProfilLoading.value = true; editProfilError.value = ''
  try {
    const fd = new FormData()
    fd.append('name',   editProfilForm.value.name.trim())
    fd.append('status', editProfilForm.value.status)
    if (editProfilForm.value.photo) fd.append('photo_profile', editProfilForm.value.photo)
    const res = await axios.post(`/admin/caregivers/${route.params.id}?_method=PATCH`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditProfilModal.value = false
  } catch (err) {
    editProfilError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editProfilLoading.value = false }
}
const closeEditProfil = () => { if (editProfilLoading.value) return; showEditProfilModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 2 · Informasi Personal — modal ubah
// ════════════════════════════════════════════════════════
const showEditInfoModal = ref(false)
const editInfoLoading   = ref(false)
const editInfoError     = ref('')
const editInfoErrors    = ref({})
const editInfoForm      = ref({ name: '', gender: '', birth_place: '', birth_date: '', email: '', phone: '', nik: '' })

const openEditInfo = () => {
  const raw = caregiver.value.phone || ''
  editInfoForm.value = {
    name:        caregiver.value.name        || '',
    gender:      caregiver.value.gender      || '',
    birth_place: caregiver.value.birth_place || '',
    birth_date:  caregiver.value.birth_date  || '',
    email:       caregiver.value.user?.email || caregiver.value.email || '',
    phone:       raw.startsWith('0') ? raw.slice(1) : raw,
    nik:         caregiver.value.nik         || '',
  }
  editInfoError.value   = ''
  editInfoErrors.value  = {}
  showEditInfoModal.value = true
}
const validateEditInfo = () => {
  const e = {}
  if (!editInfoForm.value.name.trim()) e.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(editInfoForm.value.name)) e.name = 'Hanya huruf.'
  if (!editInfoForm.value.gender) e.gender = 'Wajib dipilih.'
  if (!editInfoForm.value.birth_place.trim()) e.birth_place = 'Wajib diisi.'
  if (!editInfoForm.value.birth_date) { e.birth_date = 'Wajib diisi.' }
  else {
    const today = new Date(), birth = new Date(editInfoForm.value.birth_date)
    let age = today.getFullYear() - birth.getFullYear()
    const m = today.getMonth() - birth.getMonth()
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
    if (age < 17) e.birth_date = 'Minimal berusia 17 tahun.'
  }
  if (!editInfoForm.value.email.trim()) e.email = 'Email wajib diisi.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(editInfoForm.value.email)) e.email = 'Format email tidak valid.'
  const p = editInfoForm.value.phone
  if (!p) e.phone = 'Wajib diisi.'
  else if (!/^\d+$/.test(p)) e.phone = 'Hanya angka.'
  else if (!p.startsWith('8')) e.phone = 'Harus diawali angka 8.'
  else if (p.length < 9 || p.length > 13) e.phone = 'Harus 9–13 digit.'
  if (!editInfoForm.value.nik) e.nik = 'NIK wajib diisi.'
  else if (!/^\d{16}$/.test(editInfoForm.value.nik)) e.nik = 'Harus 16 digit angka.'
  editInfoErrors.value = e
  return Object.keys(e).length === 0
}
const confirmEditInfo = async () => {
  if (!validateEditInfo()) return
  editInfoLoading.value = true; editInfoError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${route.params.id}`, {
      name:        editInfoForm.value.name.trim(),
      gender:      editInfoForm.value.gender,
      birth_place: editInfoForm.value.birth_place.trim(),
      birth_date:  editInfoForm.value.birth_date,
      email:       editInfoForm.value.email.trim(),
      phone:       '0' + editInfoForm.value.phone,
      nik:         editInfoForm.value.nik,
    })
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditInfoModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editInfoErrors.value = err.response.data.errors || {}
    else editInfoError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editInfoLoading.value = false }
}
const closeEditInfo = () => { if (editInfoLoading.value) return; showEditInfoModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 3 · Tentang Caregiver — modal ubah
// ════════════════════════════════════════════════════════
const showEditTentangModal = ref(false)
const editTentangLoading   = ref(false)
const editTentangError     = ref('')
const editTentangErrors    = ref({})
const editTentangForm      = ref({ profession: '', region_id: '', no_str: '', bidang_keahlian: [], description: '' })

// Region search (superadmin)
const authUser     = JSON.parse(localStorage.getItem('admin_user') ?? '{}')
const isSuperAdmin = authUser.role === 'superadmin'
const selectedRegion = ref(null)
const regionSearch   = ref({ keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null })
const onRegionInput = () => {
  regionSearch.value.showDropdown = true; selectedRegion.value = null; editTentangForm.value.region_id = ''
  clearTimeout(regionSearch.value.debounceTimer)
  if (regionSearch.value.keyword.length < 2) { regionSearch.value.results = []; return }
  regionSearch.value.debounceTimer = setTimeout(async () => {
    regionSearch.value.loading = true
    try {
      const res = await axios.get('/admin/regions', { params: { keyword: regionSearch.value.keyword, limit: 10 } })
      regionSearch.value.results = res.data.data || []
    } catch { regionSearch.value.results = [] }
    finally { regionSearch.value.loading = false }
  }, 400)
}
const selectRegion = (item) => {
  selectedRegion.value = item; editTentangForm.value.region_id = item.id
  regionSearch.value.showDropdown = false; regionSearch.value.keyword = ''
  delete editTentangErrors.value.region_id
}
const clearRegion = () => { selectedRegion.value = null; editTentangForm.value.region_id = ''; regionSearch.value.keyword = ''; regionSearch.value.results = [] }

// Keahlian tag input
const keahlianInput        = ref('')
const filteredKeahlian     = ref([])
const showKeahlianDropdown = ref(false)
const onKeahlianInput = () => {
  const q = keahlianInput.value.trim().toLowerCase()
  if (!q) { filteredKeahlian.value = []; return }
  filteredKeahlian.value = keahlianOptions.filter(k => k.toLowerCase().includes(q) && !editTentangForm.value.bidang_keahlian.includes(k))
  showKeahlianDropdown.value = true
}
const addKeahlian = (k) => {
  if (!editTentangForm.value.bidang_keahlian.includes(k)) editTentangForm.value.bidang_keahlian.push(k)
  keahlianInput.value = ''; filteredKeahlian.value = []; showKeahlianDropdown.value = false
}
const addKeahlianFromInput = () => {
  const v = keahlianInput.value.trim()
  if (v && !editTentangForm.value.bidang_keahlian.includes(v)) editTentangForm.value.bidang_keahlian.push(v)
  keahlianInput.value = ''; filteredKeahlian.value = []; showKeahlianDropdown.value = false
}
const removeKeahlian = (k) => { editTentangForm.value.bidang_keahlian = editTentangForm.value.bidang_keahlian.filter(x => x !== k) }

const openEditTentang = () => {
  editTentangForm.value = {
    profession:      caregiver.value.profession      || '',
    region_id:       caregiver.value.region?.id      || '',
    no_str:          caregiver.value.no_str           || '',
    bidang_keahlian: [...(caregiver.value.bidang_keahlian || [])],
    description:     caregiver.value.description     || '',
  }
  selectedRegion.value = caregiver.value.region
    ? { id: caregiver.value.region.id, name: caregiver.value.region.name, kabupaten: caregiver.value.region.kabupaten }
    : null
  editTentangError.value  = ''
  editTentangErrors.value = {}
  showEditTentangModal.value = true
}
const validateEditTentang = () => {
  const e = {}
  if (!editTentangForm.value.profession) e.profession = 'Wajib dipilih.'
  editTentangErrors.value = e
  return Object.keys(e).length === 0
}
const confirmEditTentang = async () => {
  if (!validateEditTentang()) return
  editTentangLoading.value = true; editTentangError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${route.params.id}`, {
      profession:      editTentangForm.value.profession,
      region_id:       editTentangForm.value.region_id || undefined,
      bidang_keahlian: editTentangForm.value.bidang_keahlian,
      description:     editTentangForm.value.description,
    })
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditTentangModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editTentangErrors.value = err.response.data.errors || {}
    else editTentangError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editTentangLoading.value = false }
}
const closeEditTentang = () => { if (editTentangLoading.value) return; showEditTentangModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 4 · Alamat Rumah — modal ubah
// ════════════════════════════════════════════════════════
const showEditAlamatRumahModal = ref(false)
const editAlamatRumahLoading   = ref(false)
const editAlamatRumahError     = ref('')
const editAlamatRumahErrors    = ref({})
const editAlamatRumahForm      = ref({
  home_province: '', home_city: '', home_district: '', home_sub_district: '',
  home_postal_code: '', home_street_address: '',
})

const homeCodes    = ref({ province: '', city: '', district: '' })
const homeOptions  = ref({ provinces: [], cities: [], districts: [], villages: [] })
const homeLoadings = ref({ provinces: false, cities: false, districts: false, villages: false })
const homeManual   = ref({ province: false, city: false, district: false, sub_district: false })

const loadHomeProvinces = async () => {
  homeLoadings.value.provinces = true
  try {
    const res = await axios.get('/api/satusehat/provinsi')
    homeOptions.value.provinces = res.data?.data ?? []
  } catch { homeOptions.value.provinces = [] }
  finally { homeLoadings.value.provinces = false }
}
const onHomeProvinceSelect = async (e) => {
  const selected = homeOptions.value.provinces.find(p => p.code === e.target.value)
  if (!selected) return
  homeCodes.value.province = selected.code; editAlamatRumahForm.value.home_province = selected.name
  editAlamatRumahForm.value.home_city = ''; editAlamatRumahForm.value.home_district = ''; editAlamatRumahForm.value.home_sub_district = ''
  homeCodes.value.city = ''; homeCodes.value.district = ''
  homeOptions.value.cities = []; homeOptions.value.districts = []; homeOptions.value.villages = []
  delete editAlamatRumahErrors.value.home_province
  homeLoadings.value.cities = true
  try {
    const res = await axios.get(`/api/satusehat/kabupaten/${selected.code}`)
    homeOptions.value.cities = res.data?.data ?? []
  } catch { homeOptions.value.cities = [] }
  finally { homeLoadings.value.cities = false }
}
const onHomeCitySelect = async (e) => {
  const selected = homeOptions.value.cities.find(c => c.code === e.target.value)
  if (!selected) return
  homeCodes.value.city = selected.code; editAlamatRumahForm.value.home_city = selected.name
  editAlamatRumahForm.value.home_district = ''; editAlamatRumahForm.value.home_sub_district = ''
  homeCodes.value.district = ''; homeOptions.value.districts = []; homeOptions.value.villages = []
  delete editAlamatRumahErrors.value.home_city
  homeLoadings.value.districts = true
  try {
    const res = await axios.get(`/api/satusehat/kecamatan/${selected.code}`)
    homeOptions.value.districts = res.data?.data ?? []
  } catch { homeOptions.value.districts = [] }
  finally { homeLoadings.value.districts = false }
}
const onHomeDistrictSelect = async (e) => {
  const selected = homeOptions.value.districts.find(d => d.code === e.target.value)
  if (!selected) return
  homeCodes.value.district = selected.code; editAlamatRumahForm.value.home_district = selected.name
  editAlamatRumahForm.value.home_sub_district = ''; homeOptions.value.villages = []
  delete editAlamatRumahErrors.value.home_district
  homeLoadings.value.villages = true
  try {
    const res = await axios.get(`/api/satusehat/kelurahan/${selected.code}`)
    homeOptions.value.villages = res.data?.data ?? []
  } catch { homeOptions.value.villages = [] }
  finally { homeLoadings.value.villages = false }
}
const onHomeVillageSelect = (e) => {
  editAlamatRumahForm.value.home_sub_district = e.target.value
  delete editAlamatRumahErrors.value.home_sub_district
}
const toggleHomeManual = (field) => {
  homeManual.value[field] = !homeManual.value[field]
  if (field === 'province') {
    editAlamatRumahForm.value.home_province = ''; editAlamatRumahForm.value.home_city = ''
    editAlamatRumahForm.value.home_district = ''; editAlamatRumahForm.value.home_sub_district = ''
    homeCodes.value = { province: '', city: '', district: '' }
    homeOptions.value = { provinces: homeOptions.value.provinces, cities: [], districts: [], villages: [] }
    homeManual.value.city = false; homeManual.value.district = false; homeManual.value.sub_district = false
  } else if (field === 'city') {
    editAlamatRumahForm.value.home_city = ''; editAlamatRumahForm.value.home_district = ''; editAlamatRumahForm.value.home_sub_district = ''
    homeCodes.value.city = ''; homeCodes.value.district = ''
    homeOptions.value.cities = []; homeOptions.value.districts = []; homeOptions.value.villages = []
    homeManual.value.district = false; homeManual.value.sub_district = false
  } else if (field === 'district') {
    editAlamatRumahForm.value.home_district = ''; editAlamatRumahForm.value.home_sub_district = ''
    homeCodes.value.district = ''; homeOptions.value.districts = []; homeOptions.value.villages = []
    homeManual.value.sub_district = false
  } else if (field === 'sub_district') {
    editAlamatRumahForm.value.home_sub_district = ''; homeOptions.value.villages = []
  }
}

const openEditAlamatRumah = async () => {
  const addr = caregiver.value.home_address || {}
  editAlamatRumahForm.value = {
    home_province:      addr.province      || '',
    home_city:          addr.city          || '',
    home_district:      addr.district      || '',
    home_sub_district:  addr.sub_district  || '',
    home_postal_code:   addr.postal_code   || '',
    home_street_address: addr.street_address || '',
  }
  homeCodes.value  = { province: '', city: '', district: '' }
  homeManual.value = { province: true, city: true, district: true, sub_district: true }
  editAlamatRumahError.value  = ''
  editAlamatRumahErrors.value = {}
  if (homeOptions.value.provinces.length === 0) await loadHomeProvinces()
  showEditAlamatRumahModal.value = true
}
const confirmEditAlamatRumah = async () => {
  editAlamatRumahErrors.value = {}
  if (!editAlamatRumahForm.value.home_province)      editAlamatRumahErrors.value.home_province     = 'Wajib diisi.'
  if (!editAlamatRumahForm.value.home_city)          editAlamatRumahErrors.value.home_city         = 'Wajib diisi.'
  if (!editAlamatRumahForm.value.home_district)      editAlamatRumahErrors.value.home_district     = 'Wajib diisi.'
  if (!editAlamatRumahForm.value.home_sub_district)  editAlamatRumahErrors.value.home_sub_district = 'Wajib diisi.'
  if (!editAlamatRumahForm.value.home_postal_code)   editAlamatRumahErrors.value.home_postal_code  = 'Wajib diisi.'
  if (!editAlamatRumahForm.value.home_street_address) editAlamatRumahErrors.value.home_street_address = 'Wajib diisi.'
  if (Object.keys(editAlamatRumahErrors.value).length > 0) return
  editAlamatRumahLoading.value = true; editAlamatRumahError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${route.params.id}`, editAlamatRumahForm.value)
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditAlamatRumahModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editAlamatRumahErrors.value = err.response.data.errors || {}
    else editAlamatRumahError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editAlamatRumahLoading.value = false }
}
const closeEditAlamatRumah = () => { if (editAlamatRumahLoading.value) return; showEditAlamatRumahModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 4 · Alamat Kerja — modal ubah
// ════════════════════════════════════════════════════════
const showEditAlamatKerjaModal = ref(false)
const editAlamatKerjaLoading   = ref(false)
const editAlamatKerjaError     = ref('')
const editAlamatKerjaErrors    = ref({})
const editAlamatKerjaForm      = ref({
  work_province: '', work_city: '', work_district: '', work_sub_district: '',
  work_postal_code: '', work_street_address: '',
})

const workCodes    = ref({ province: '', city: '', district: '' })
const workOptions  = ref({ provinces: [], cities: [], districts: [], villages: [] })
const workLoadings = ref({ provinces: false, cities: false, districts: false, villages: false })
const workManual   = ref({ province: false, city: false, district: false, sub_district: false })

const loadWorkProvinces = async () => {
  workLoadings.value.provinces = true
  try {
    const res = await axios.get('/api/satusehat/provinsi')
    workOptions.value.provinces = res.data?.data ?? []
  } catch { workOptions.value.provinces = [] }
  finally { workLoadings.value.provinces = false }
}
const onWorkProvinceSelect = async (e) => {
  const selected = workOptions.value.provinces.find(p => p.code === e.target.value)
  if (!selected) return
  workCodes.value.province = selected.code; editAlamatKerjaForm.value.work_province = selected.name
  editAlamatKerjaForm.value.work_city = ''; editAlamatKerjaForm.value.work_district = ''; editAlamatKerjaForm.value.work_sub_district = ''
  workCodes.value.city = ''; workCodes.value.district = ''
  workOptions.value.cities = []; workOptions.value.districts = []; workOptions.value.villages = []
  delete editAlamatKerjaErrors.value.work_province
  workLoadings.value.cities = true
  try {
    const res = await axios.get(`/api/satusehat/kabupaten/${selected.code}`)
    workOptions.value.cities = res.data?.data ?? []
  } catch { workOptions.value.cities = [] }
  finally { workLoadings.value.cities = false }
}
const onWorkCitySelect = async (e) => {
  const selected = workOptions.value.cities.find(c => c.code === e.target.value)
  if (!selected) return
  workCodes.value.city = selected.code; editAlamatKerjaForm.value.work_city = selected.name
  editAlamatKerjaForm.value.work_district = ''; editAlamatKerjaForm.value.work_sub_district = ''
  workCodes.value.district = ''; workOptions.value.districts = []; workOptions.value.villages = []
  delete editAlamatKerjaErrors.value.work_city
  workLoadings.value.districts = true
  try {
    const res = await axios.get(`/api/satusehat/kecamatan/${selected.code}`)
    workOptions.value.districts = res.data?.data ?? []
  } catch { workOptions.value.districts = [] }
  finally { workLoadings.value.districts = false }
}
const onWorkDistrictSelect = async (e) => {
  const selected = workOptions.value.districts.find(d => d.code === e.target.value)
  if (!selected) return
  workCodes.value.district = selected.code; editAlamatKerjaForm.value.work_district = selected.name
  editAlamatKerjaForm.value.work_sub_district = ''; workOptions.value.villages = []
  delete editAlamatKerjaErrors.value.work_district
  workLoadings.value.villages = true
  try {
    const res = await axios.get(`/api/satusehat/kelurahan/${selected.code}`)
    workOptions.value.villages = res.data?.data ?? []
  } catch { workOptions.value.villages = [] }
  finally { workLoadings.value.villages = false }
}
const onWorkVillageSelect = (e) => {
  editAlamatKerjaForm.value.work_sub_district = e.target.value
  delete editAlamatKerjaErrors.value.work_sub_district
}
const toggleWorkManual = (field) => {
  workManual.value[field] = !workManual.value[field]
  if (field === 'province') {
    editAlamatKerjaForm.value.work_province = ''; editAlamatKerjaForm.value.work_city = ''
    editAlamatKerjaForm.value.work_district = ''; editAlamatKerjaForm.value.work_sub_district = ''
    workCodes.value = { province: '', city: '', district: '' }
    workOptions.value = { provinces: workOptions.value.provinces, cities: [], districts: [], villages: [] }
    workManual.value.city = false; workManual.value.district = false; workManual.value.sub_district = false
  } else if (field === 'city') {
    editAlamatKerjaForm.value.work_city = ''; editAlamatKerjaForm.value.work_district = ''; editAlamatKerjaForm.value.work_sub_district = ''
    workCodes.value.city = ''; workCodes.value.district = ''
    workOptions.value.cities = []; workOptions.value.districts = []; workOptions.value.villages = []
    workManual.value.district = false; workManual.value.sub_district = false
  } else if (field === 'district') {
    editAlamatKerjaForm.value.work_district = ''; editAlamatKerjaForm.value.work_sub_district = ''
    workCodes.value.district = ''; workOptions.value.districts = []; workOptions.value.villages = []
    workManual.value.sub_district = false
  } else if (field === 'sub_district') {
    editAlamatKerjaForm.value.work_sub_district = ''; workOptions.value.villages = []
  }
}

// Fasyankes search
const selectedFasyankes = ref(null)
const fasyankesManual   = ref(false)
const fasyankes = ref({ keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null })
const onFasyankesInput = () => {
  fasyankes.value.showDropdown = true
  clearTimeout(fasyankes.value.debounceTimer)
  if (fasyankes.value.keyword.length < 3) { fasyankes.value.results = []; return }
  fasyankes.value.debounceTimer = setTimeout(async () => {
    fasyankes.value.loading = true
    try {
      const res = await axios.get('/api/satusehat/fasyankes', { params: { keyword: fasyankes.value.keyword, limit: 10 } })
      const items = res.data?.data ?? res.data ?? []
      fasyankes.value.results = items.map(i => ({ kode_satusehat: i.kode_satusehat, nama: i.nama, jenis_sarana: i.jenis_sarana, alamat: i.alamat }))
    } catch { fasyankes.value.results = [] }
    finally { fasyankes.value.loading = false }
  }, 400)
}
const selectFasyankes = (item) => {
  selectedFasyankes.value = item
  editAlamatKerjaForm.value.work_street_address = `${item.nama}, ${item.alamat}`
  fasyankes.value.showDropdown = false; fasyankes.value.keyword = ''
  delete editAlamatKerjaErrors.value.work_street_address
}
const clearFasyankes = () => {
  selectedFasyankes.value = null
  editAlamatKerjaForm.value.work_street_address = ''
  fasyankes.value.keyword = ''; fasyankes.value.results = []
}
const toggleFasyankesManual = () => { fasyankesManual.value = !fasyankesManual.value; clearFasyankes() }

const openEditAlamatKerja = async () => {
  const addr = caregiver.value.work_address || {}
  editAlamatKerjaForm.value = {
    work_province:      addr.province      || '',
    work_city:          addr.city          || '',
    work_district:      addr.district      || '',
    work_sub_district:  addr.sub_district  || '',
    work_postal_code:   addr.postal_code   || '',
    work_street_address: addr.street_address || '',
  }
  workCodes.value  = { province: '', city: '', district: '' }
  workManual.value = { province: true, city: true, district: true, sub_district: true }
  selectedFasyankes.value = null; fasyankesManual.value = true
  editAlamatKerjaError.value  = ''
  editAlamatKerjaErrors.value = {}
  if (workOptions.value.provinces.length === 0) await loadWorkProvinces()
  showEditAlamatKerjaModal.value = true
}
const confirmEditAlamatKerja = async () => {
  editAlamatKerjaErrors.value = {}
  if (!editAlamatKerjaForm.value.work_province)      editAlamatKerjaErrors.value.work_province     = 'Wajib diisi.'
  if (!editAlamatKerjaForm.value.work_city)          editAlamatKerjaErrors.value.work_city         = 'Wajib diisi.'
  if (!editAlamatKerjaForm.value.work_district)      editAlamatKerjaErrors.value.work_district     = 'Wajib diisi.'
  if (!editAlamatKerjaForm.value.work_sub_district)  editAlamatKerjaErrors.value.work_sub_district = 'Wajib diisi.'
  if (!editAlamatKerjaForm.value.work_postal_code)   editAlamatKerjaErrors.value.work_postal_code  = 'Wajib diisi.'
  if (!editAlamatKerjaForm.value.work_street_address) editAlamatKerjaErrors.value.work_street_address = 'Wajib diisi.'
  if (Object.keys(editAlamatKerjaErrors.value).length > 0) return
  editAlamatKerjaLoading.value = true; editAlamatKerjaError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${route.params.id}`, editAlamatKerjaForm.value)
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditAlamatKerjaModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editAlamatKerjaErrors.value = err.response.data.errors || {}
    else editAlamatKerjaError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editAlamatKerjaLoading.value = false }
}
const closeEditAlamatKerja = () => { if (editAlamatKerjaLoading.value) return; showEditAlamatKerjaModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 5 · Berkas Dokumen — modal KTP
// ════════════════════════════════════════════════════════
const showEditKtpModal = ref(false)
const editKtpLoading   = ref(false)
const editKtpError     = ref('')
const editKtpErrors    = ref({})
const ktpFile          = ref(null)
const ktpPreview       = ref(null)

const openEditKtp = () => {
  ktpFile.value = null; ktpPreview.value = caregiver.value.ktp || null
  editKtpError.value = ''; editKtpErrors.value = {}; showEditKtpModal.value = true
}
const onKtpChange = (e) => {
  const file = e.target.files[0]; if (!file) return
  if (!['image/jpeg','image/png'].includes(file.type)) { editKtpErrors.value.ktp = 'Harus JPG atau PNG.'; return }
  if (file.size > 10 * 1024 * 1024) { editKtpErrors.value.ktp = 'Maks 10MB.'; return }
  delete editKtpErrors.value.ktp
  ktpFile.value = file; ktpPreview.value = URL.createObjectURL(file)
}
const confirmEditKtp = async () => {
  if (!ktpFile.value) { editKtpErrors.value.ktp = 'Pilih file KTP terlebih dahulu.'; return }
  editKtpLoading.value = true; editKtpError.value = ''
  try {
    const fd = new FormData(); fd.append('ktp', ktpFile.value)
    const res = await axios.post(`/admin/caregivers/${route.params.id}?_method=PATCH`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditKtpModal.value = false
  } catch (err) {
    editKtpError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editKtpLoading.value = false }
}
const closeEditKtp = () => { if (editKtpLoading.value) return; showEditKtpModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 6 · Reset Password
// ════════════════════════════════════════════════════════
const showResetModal  = ref(false)
const resetLoading    = ref(false)
const resetError      = ref('')
const resetSuccess    = ref(false)
const newPassword     = ref('')
const showNewPassword = ref(false)
const resetErrors     = ref({})

const validateNewPassword = () => {
  const v = newPassword.value
  if (!v) resetErrors.value.password = 'Password wajib diisi.'
  else if (v.length < 8) resetErrors.value.password = 'Minimal 8 karakter.'
  else delete resetErrors.value.password
}
const confirmResetPassword = async () => {
  validateNewPassword(); if (Object.keys(resetErrors.value).length > 0) return
  resetLoading.value = true; resetError.value = ''; resetSuccess.value = false
  try {
    await axios.post(`/admin/caregivers/${route.params.id}/reset-password`, { password: newPassword.value })
    resetSuccess.value = true; newPassword.value = ''
    setTimeout(() => { showResetModal.value = false; resetSuccess.value = false }, 2000)
  } catch (err) {
    resetError.value = err.response?.data?.message || 'Gagal mengubah kata sandi.'
  } finally { resetLoading.value = false }
}
const closeResetModal = () => {
  if (resetLoading.value) return
  showResetModal.value = false; resetSuccess.value = false; resetError.value = ''; newPassword.value = ''; resetErrors.value = {}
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

      <template v-else-if="caregiver">

        <!-- ══ SECTION 1 · Profil ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">1</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Profil</h4>
              </div>
              <div class="flex items-center gap-2">
                <button @click="openEditProfil"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                  Ubah
                </button>
                <button @click="router.push('/caregiver')"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  Kembali
                </button>
                <button @click="showDeleteModal = true"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-error-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-error-600 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                  Hapus
                </button>
              </div>
            </div>
          </div>
          <div class="p-5">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
              <div class="shrink-0">
                <img :src="caregiver.photo_profile || '/images/user/default.jpg'" :alt="caregiver.name"
                  class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20" />
              </div>
              <div class="flex-1 text-center sm:text-left">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ caregiver.name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver.user?.email || caregiver.email || '—' }}</p>
                <div class="flex flex-wrap items-center gap-2 mt-3 justify-center sm:justify-start">
                  <span :class="statusClass(caregiver.status)" class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium">
                    {{ statusLabel(caregiver.status) }}
                  </span>
                  <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ caregiver.profession || '—' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ══ SECTION 2 · Informasi Personal ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">2</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Informasi Personal</h4>
              </div>
              <button @click="openEditInfo"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Ubah
              </button>
            </div>
          </div>
          <div class="p-5">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Nama</p>
                <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.name || '—' }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Jenis Kelamin</p>
                <p class="text-sm text-gray-800 dark:text-white/90">{{ genderLabel(caregiver.gender) }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Tempat, Tanggal Lahir</p>
                <p class="text-sm text-gray-800 dark:text-white/90">
                  {{ [caregiver.birth_place, formatDate(caregiver.birth_date)].filter(Boolean).join(', ') || '—' }}
                </p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Email</p>
                <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.user?.email || caregiver.email || '—' }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">No. Handphone</p>
                <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.phone || '—' }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">NIK</p>
                <p class="text-sm font-mono text-gray-800 dark:text-white/90">{{ caregiver.nik || '—' }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- ══ SECTION 3 · Tentang Caregiver ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">3</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Tentang Caregiver</h4>
              </div>
              <button @click="openEditTentang"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Ubah
              </button>
            </div>
          </div>
          <div class="p-5">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Profesi</p>
                <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.profession || '—' }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Wilayah</p>
                <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.region?.name || '—' }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">No. STR</p>
                <p class="text-sm font-mono text-gray-800 dark:text-white/90">{{ caregiver.no_str || '—' }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Bidang Keahlian</p>
                <div v-if="caregiver.bidang_keahlian?.length" class="flex flex-wrap gap-1.5 mt-1">
                  <span v-for="k in caregiver.bidang_keahlian" :key="k"
                    class="inline-flex items-center rounded-full bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/30 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:text-brand-300">
                    {{ k }}
                  </span>
                </div>
                <p v-else class="text-sm text-gray-400">—</p>
              </div>
              <div class="sm:col-span-2">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Deskripsi</p>
                <p class="text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.description || '—' }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- ══ SECTION 4 · Alamat ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-2">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">4</span>
              <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Alamat</h4>
            </div>
          </div>
          <div class="p-5">
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">

              <!-- Alamat Rumah -->
              <div>
                <div class="flex items-center justify-between mb-3">
                  <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Alamat Rumah</p>
                  <button @click="openEditAlamatRumah"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    Ubah
                  </button>
                </div>
                <dl class="space-y-3">
                  <template v-if="caregiver.home_address">
                    <div>
                      <dt class="text-xs text-gray-400 mb-0.5">Jalan</dt>
                      <dd class="text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.home_address.street_address || '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Kelurahan</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.home_address.sub_district || '—' }}</dd>
                      </div>
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Kecamatan</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.home_address.district || '—' }}</dd>
                      </div>
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Kab / Kota</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.home_address.city || '—' }}</dd>
                      </div>
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Provinsi</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.home_address.province || '—' }}</dd>
                      </div>
                    </div>
                    <div>
                      <dt class="text-xs text-gray-400 mb-0.5">Kode Pos</dt>
                      <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.home_address.postal_code || '—' }}</dd>
                    </div>
                  </template>
                  <dd v-else class="text-sm text-gray-400">—</dd>
                </dl>
              </div>

              <!-- Alamat Kerja -->
              <div>
                <div class="flex items-center justify-between mb-3">
                  <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Alamat Kerja (Fasyankes)</p>
                  <button @click="openEditAlamatKerja"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    Ubah
                  </button>
                </div>
                <dl class="space-y-3">
                  <template v-if="caregiver.work_address">
                    <div>
                      <dt class="text-xs text-gray-400 mb-0.5">Fasyankes</dt>
                      <dd class="text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.work_address.street_address || '—' }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Kelurahan</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_address.sub_district || '—' }}</dd>
                      </div>
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Kecamatan</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_address.district || '—' }}</dd>
                      </div>
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Kab / Kota</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_address.city || '—' }}</dd>
                      </div>
                      <div>
                        <dt class="text-xs text-gray-400 mb-0.5">Provinsi</dt>
                        <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_address.province || '—' }}</dd>
                      </div>
                    </div>
                    <div>
                      <dt class="text-xs text-gray-400 mb-0.5">Kode Pos</dt>
                      <dd class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_address.postal_code || '—' }}</dd>
                    </div>
                  </template>
                  <dd v-else class="text-sm text-gray-400">—</dd>
                </dl>
              </div>

            </div>
          </div>
        </div>

        <!-- ══ SECTION 5 · Berkas Dokumen ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center gap-2">
              <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">5</span>
              <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Berkas Dokumen</h4>
            </div>
          </div>
          <div class="p-5 space-y-5">
            <!-- Foto KTP -->
            <div>
              <div class="flex items-center justify-between mb-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Foto KTP</p>
                <button @click="openEditKtp"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                  Ubah
                </button>
              </div>
              <div v-if="caregiver.ktp" class="relative group w-fit">
                <img :src="caregiver.ktp" alt="Foto KTP" class="h-32 w-52 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
                <a :href="caregiver.ktp" target="_blank"
                  class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                  <span class="text-white text-xs font-medium">Lihat Penuh</span>
                </a>
              </div>
              <p v-else class="text-sm text-gray-400">—</p>
            </div>

            <hr class="border-gray-100 dark:border-gray-800" />

            <!-- Dokumen Lainnya -->
            <div>
              <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">Dokumen Lainnya</p>
              <DocumentUploader
                :caregiver-id="caregiver.user_id"
                :initial-documents="caregiver.documents || []"
              />
            </div>
          </div>
        </div>

        <!-- ══ SECTION 6 · Kata Sandi ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">6</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Kata Sandi</h4>
              </div>
              <button @click="showResetModal = true"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                Ubah
              </button>
            </div>
          </div>
          <div class="p-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">Atur ulang kata sandi akun caregiver ini.</p>
          </div>
        </div>

      </template>
    </div>

    <!-- ══ Modal Hapus ══ -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="!deleteLoading && (showDeleteModal = false)" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" /></svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Caregiver</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus akun <span class="font-semibold text-gray-700 dark:text-gray-300">{{ caregiver?.name }}</span>?
              <br />Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>
          <div v-if="deleteError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ deleteError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="showDeleteModal = false" :disabled="deleteLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmDelete" :disabled="deleteLoading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
              <span v-if="deleteLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Ubah Profil ══ -->
    <Teleport to="body">
      <div v-if="showEditProfilModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditProfil" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Profil</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Foto profil, nama, dan status.</p>
                </div>
              </div>
            </div>
          </div>
          <!-- Foto -->
          <div class="mb-5 flex flex-col items-center gap-3">
            <img :src="photoPreview || '/images/user/default.jpg'" alt="Foto Profil"
              class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20" />
            <label class="cursor-pointer inline-flex items-center gap-2 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
              Ganti Foto
              <input type="file" accept="image/*" class="hidden" @change="onPhotoChange" />
            </label>
          </div>
          <!-- Nama -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama <span class="text-red-500">*</span></label>
            <input v-model="editProfilForm.name" type="text" placeholder="Nama lengkap"
              :class="inputCls(editProfilErrors.name)" />
            <p v-if="editProfilErrors.name" class="mt-1.5 text-xs text-error-500">{{ editProfilErrors.name }}</p>
          </div>
          <!-- Status -->
          <div class="mb-2">
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-400">Status Akun</label>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
              <button v-for="opt in statusOptions" :key="opt.value" type="button"
                @click="editProfilForm.status = opt.value"
                :class="editProfilForm.status === opt.value
                  ? 'ring-2 ring-brand-500 border-brand-400 bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300'
                  : 'border-gray-300 text-gray-500 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800'"
                class="rounded-lg border px-3 py-2 text-xs font-medium transition text-center">
                {{ opt.label }}
              </button>
            </div>
          </div>
          <div v-if="editProfilError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editProfilError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditProfil" :disabled="editProfilLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditProfil" :disabled="editProfilLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editProfilLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Ubah Informasi Personal ══ -->
    <Teleport to="body">
      <div v-if="showEditInfoModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditInfo" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Informasi Personal</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Nama, gender, lahir, email, HP, NIK.</p>
                </div>
              </div>
            </div>
          </div>
          <!-- Nama -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap <span class="text-red-500">*</span></label>
            <input v-model="editInfoForm.name" type="text" placeholder="Nama lengkap" :class="inputCls(editInfoErrors.name)" />
            <p v-if="editInfoErrors.name" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.name }}</p>
          </div>
          <!-- Jenis Kelamin -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis Kelamin <span class="text-red-500">*</span></label>
            <div class="relative">
              <select v-model="editInfoForm.gender"
                :class="[inputCls(editInfoErrors.gender), 'appearance-none pr-10', editInfoForm.gender ? '' : 'text-gray-400']">
                <option value="" disabled>Pilih jenis kelamin</option>
                <option value="male">Laki-laki</option>
                <option value="female">Perempuan</option>
              </select>
              <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                <svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </span>
            </div>
            <p v-if="editInfoErrors.gender" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.gender }}</p>
          </div>
          <!-- Tempat Lahir -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tempat Lahir <span class="text-red-500">*</span></label>
            <input v-model="editInfoForm.birth_place" type="text" placeholder="Kota kelahiran" :class="inputCls(editInfoErrors.birth_place)" />
            <p v-if="editInfoErrors.birth_place" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.birth_place }}</p>
          </div>
          <!-- Tanggal Lahir -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tanggal Lahir <span class="text-red-500">*</span></label>
            <div class="relative">
              <flat-pickr v-model="editInfoForm.birth_date" :config="flatpickrConfig" placeholder="Pilih tanggal lahir"
                :class="inputCls(editInfoErrors.birth_date) + ' pr-11'" />
              <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" /></svg>
              </span>
            </div>
            <p v-if="editInfoErrors.birth_date" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.birth_date }}</p>
          </div>
          <!-- Email -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
            <input v-model="editInfoForm.email" type="email" placeholder="email@example.com" :class="inputCls(editInfoErrors.email)" />
            <p v-if="editInfoErrors.email" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.email }}</p>
          </div>
          <!-- No HP -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. Handphone <span class="text-red-500">*</span></label>
            <div class="relative">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500 pointer-events-none select-none">+62</span>
              <input v-model="editInfoForm.phone" type="text" placeholder="8xxxxxxxxxx" maxlength="13"
                :class="[inputCls(editInfoErrors.phone), 'pl-12']" />
            </div>
            <p v-if="editInfoErrors.phone" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.phone }}</p>
          </div>
          <!-- NIK -->
          <div class="mb-2">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">NIK <span class="text-red-500">*</span></label>
            <input v-model="editInfoForm.nik" type="text" placeholder="16 digit NIK" maxlength="16" :class="inputCls(editInfoErrors.nik)" />
            <p v-if="editInfoErrors.nik" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.nik }}</p>
          </div>
          <div v-if="editInfoError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editInfoError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditInfo" :disabled="editInfoLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditInfo" :disabled="editInfoLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editInfoLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Ubah Tentang Caregiver ══ -->
    <Teleport to="body">
      <div v-if="showEditTentangModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditTentang" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Tentang Caregiver</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Profesi, wilayah, STR, keahlian, deskripsi.</p>
                </div>
              </div>
            </div>
          </div>
          <!-- Profesi -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Profesi <span class="text-red-500">*</span></label>
            <div class="relative">
              <select v-model="editTentangForm.profession"
                :class="[inputCls(editTentangErrors.profession), 'appearance-none pr-10', editTentangForm.profession ? '' : 'text-gray-400']">
                <option value="" disabled>Pilih profesi</option>
                <option v-for="p in profesiOptions" :key="p" :value="p">{{ p }}</option>
              </select>
              <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                <svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
              </span>
            </div>
            <p v-if="editTentangErrors.profession" class="mt-1.5 text-xs text-error-500">{{ editTentangErrors.profession }}</p>
          </div>
          <!-- Wilayah (superadmin only) -->
          <div v-if="isSuperAdmin" class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Wilayah</label>
            <div v-if="selectedRegion" class="flex items-center gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-2.5 dark:border-brand-700 dark:bg-brand-500/10">
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedRegion.name }}</p>
                <p v-if="selectedRegion.kabupaten" class="text-xs text-gray-400 truncate">{{ selectedRegion.kabupaten.name }}</p>
              </div>
              <button type="button" @click="clearRegion" class="shrink-0 text-gray-400 hover:text-error-500 transition-colors">
                <svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
              </button>
            </div>
            <div v-else class="relative">
              <input v-model="regionSearch.keyword" type="text" placeholder="Ketik nama wilayah..."
                @input="onRegionInput" @focus="regionSearch.showDropdown = true"
                @blur="() => setTimeout(() => regionSearch.showDropdown = false, 150)"
                :class="inputCls(editTentangErrors.region_id) + ' pr-10'" />
              <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                <svg v-if="regionSearch.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z" /></svg>
              </span>
              <div v-if="regionSearch.showDropdown && regionSearch.results.length > 0"
                class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-52 overflow-y-auto">
                <button v-for="item in regionSearch.results" :key="item.id" type="button"
                  @mousedown.prevent="selectRegion(item)"
                  class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ item.name }}</p>
                  <p v-if="item.kabupaten" class="text-xs text-gray-400 mt-0.5">{{ item.kabupaten.name }}</p>
                </button>
              </div>
            </div>
          </div>
          <!-- No STR -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. STR</label>
            <div class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800 px-4 py-2.5 text-sm text-gray-500 dark:text-gray-400 flex items-center">
              {{ caregiver.no_str || '—' }}
            </div>
            <p class="mt-1 text-xs text-gray-400">No. STR tidak dapat diubah.</p>
          </div>
          <!-- Bidang Keahlian -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Bidang Keahlian</label>
            <div class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 flex flex-wrap gap-1.5 focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 transition">
              <span v-for="k in editTentangForm.bidang_keahlian" :key="k"
                class="inline-flex items-center gap-1 rounded-full bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/30 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:text-brand-300">
                {{ k }}
                <button type="button" @click="removeKeahlian(k)" class="hover:text-error-500 transition-colors">
                  <svg width="10" height="10" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                </button>
              </span>
              <input v-model="keahlianInput" type="text" placeholder="Ketik, tekan Enter..."
                @input="onKeahlianInput" @keydown.enter.prevent="addKeahlianFromInput"
                @focus="onKeahlianInput" @blur="() => setTimeout(() => showKeahlianDropdown = false, 150)"
                class="flex-1 min-w-[120px] bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none dark:text-white/90 dark:placeholder:text-white/30" />
            </div>
            <div v-if="showKeahlianDropdown && filteredKeahlian.length > 0"
              class="relative z-40 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto">
              <button v-for="k in filteredKeahlian" :key="k" type="button" @mousedown.prevent="addKeahlian(k)"
                class="w-full px-4 py-2.5 text-left text-sm text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">
                {{ k }}
              </button>
            </div>
          </div>
          <!-- Deskripsi -->
          <div class="mb-2">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi</label>
            <textarea v-model="editTentangForm.description" placeholder="Deskripsi singkat (opsional)" rows="3"
              class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
          </div>
          <div v-if="editTentangError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editTentangError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditTentang" :disabled="editTentangLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditTentang" :disabled="editTentangLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editTentangLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Ubah Alamat Rumah ══ -->
    <Teleport to="body">
      <div v-if="showEditAlamatRumahModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditAlamatRumah" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Alamat Rumah</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Provinsi, kota, kecamatan, kelurahan, kode pos, jalan.</p>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <!-- Provinsi -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleHomeManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.province ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!homeManual.province" class="relative">
                <select :value="homeCodes.province" @change="onHomeProvinceSelect" :disabled="homeLoadings.provinces"
                  :class="[inputCls(editAlamatRumahErrors.home_province), 'appearance-none pr-10', homeCodes.province ? '' : 'text-gray-400']">
                  <option value="">{{ homeLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                  <option v-for="p in homeOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="homeLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatRumahForm.home_province" type="text" placeholder="Ketik nama provinsi" :class="inputCls(editAlamatRumahErrors.home_province)" />
              <p v-if="editAlamatRumahErrors.home_province" class="mt-1 text-xs text-error-500">{{ editAlamatRumahErrors.home_province }}</p>
            </div>

            <!-- Kabupaten/Kota -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kab / Kota <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleHomeManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.city ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!homeManual.city" class="relative">
                <select :value="homeCodes.city" @change="onHomeCitySelect" :disabled="!homeCodes.province || homeLoadings.cities"
                  :class="[inputCls(editAlamatRumahErrors.home_city), 'appearance-none pr-10', homeCodes.city ? '' : 'text-gray-400']">
                  <option value="">{{ homeLoadings.cities ? 'Memuat...' : !homeCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kab/Kota --' }}</option>
                  <option v-for="c in homeOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="homeLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatRumahForm.home_city" type="text" placeholder="Ketik nama kota/kabupaten" :class="inputCls(editAlamatRumahErrors.home_city)" />
              <p v-if="editAlamatRumahErrors.home_city" class="mt-1 text-xs text-error-500">{{ editAlamatRumahErrors.home_city }}</p>
            </div>

            <!-- Kecamatan -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleHomeManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.district ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!homeManual.district" class="relative">
                <select :value="homeCodes.district" @change="onHomeDistrictSelect" :disabled="!homeCodes.city || homeLoadings.districts"
                  :class="[inputCls(editAlamatRumahErrors.home_district), 'appearance-none pr-10', homeCodes.district ? '' : 'text-gray-400']">
                  <option value="">{{ homeLoadings.districts ? 'Memuat...' : !homeCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                  <option v-for="d in homeOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="homeLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatRumahForm.home_district" type="text" placeholder="Ketik nama kecamatan" :class="inputCls(editAlamatRumahErrors.home_district)" />
              <p v-if="editAlamatRumahErrors.home_district" class="mt-1 text-xs text-error-500">{{ editAlamatRumahErrors.home_district }}</p>
            </div>

            <!-- Kelurahan -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleHomeManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ homeManual.sub_district ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!homeManual.sub_district" class="relative">
                <select :value="editAlamatRumahForm.home_sub_district" @change="onHomeVillageSelect" :disabled="!homeCodes.district || homeLoadings.villages"
                  :class="[inputCls(editAlamatRumahErrors.home_sub_district), 'appearance-none pr-10', editAlamatRumahForm.home_sub_district ? '' : 'text-gray-400']">
                  <option value="">{{ homeLoadings.villages ? 'Memuat...' : !homeCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                  <option v-for="v in homeOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="homeLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatRumahForm.home_sub_district" type="text" placeholder="Ketik nama kelurahan/desa" :class="inputCls(editAlamatRumahErrors.home_sub_district)" />
              <p v-if="editAlamatRumahErrors.home_sub_district" class="mt-1 text-xs text-error-500">{{ editAlamatRumahErrors.home_sub_district }}</p>
            </div>

            <!-- Kode Pos -->
            <div>
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kode Pos <span class="text-red-500">*</span></label>
              <input v-model="editAlamatRumahForm.home_postal_code" type="text" placeholder="Contoh: 68121" maxlength="10" :class="inputCls(editAlamatRumahErrors.home_postal_code)" />
              <p v-if="editAlamatRumahErrors.home_postal_code" class="mt-1 text-xs text-error-500">{{ editAlamatRumahErrors.home_postal_code }}</p>
            </div>

            <!-- Jalan -->
            <div class="sm:col-span-2">
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Jalan / Alamat Lengkap <span class="text-red-500">*</span></label>
              <textarea v-model="editAlamatRumahForm.home_street_address" placeholder="Contoh: Jl. Mawar No. 10 RT 01/RW 02" rows="2"
                :class="['w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30',
                  editAlamatRumahErrors.home_street_address
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700']"></textarea>
              <p v-if="editAlamatRumahErrors.home_street_address" class="mt-1 text-xs text-error-500">{{ editAlamatRumahErrors.home_street_address }}</p>
            </div>
          </div>

          <div v-if="editAlamatRumahError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editAlamatRumahError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditAlamatRumah" :disabled="editAlamatRumahLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditAlamatRumah" :disabled="editAlamatRumahLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editAlamatRumahLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Ubah Alamat Kerja ══ -->
    <Teleport to="body">
      <div v-if="showEditAlamatKerjaModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditAlamatKerja" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Alamat Kerja</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Fasyankes, provinsi, kota, kecamatan, kelurahan, kode pos.</p>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <!-- Provinsi Kerja -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Provinsi <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleWorkManual('province')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.province ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!workManual.province" class="relative">
                <select :value="workCodes.province" @change="onWorkProvinceSelect" :disabled="workLoadings.provinces"
                  :class="[inputCls(editAlamatKerjaErrors.work_province), 'appearance-none pr-10', workCodes.province ? '' : 'text-gray-400']">
                  <option value="">{{ workLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                  <option v-for="p in workOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="workLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatKerjaForm.work_province" type="text" placeholder="Ketik nama provinsi" :class="inputCls(editAlamatKerjaErrors.work_province)" />
              <p v-if="editAlamatKerjaErrors.work_province" class="mt-1 text-xs text-error-500">{{ editAlamatKerjaErrors.work_province }}</p>
            </div>

            <!-- Kab/Kota Kerja -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kab / Kota <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleWorkManual('city')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.city ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!workManual.city" class="relative">
                <select :value="workCodes.city" @change="onWorkCitySelect" :disabled="!workCodes.province || workLoadings.cities"
                  :class="[inputCls(editAlamatKerjaErrors.work_city), 'appearance-none pr-10', workCodes.city ? '' : 'text-gray-400']">
                  <option value="">{{ workLoadings.cities ? 'Memuat...' : !workCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kab/Kota --' }}</option>
                  <option v-for="c in workOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="workLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatKerjaForm.work_city" type="text" placeholder="Ketik nama kota/kabupaten" :class="inputCls(editAlamatKerjaErrors.work_city)" />
              <p v-if="editAlamatKerjaErrors.work_city" class="mt-1 text-xs text-error-500">{{ editAlamatKerjaErrors.work_city }}</p>
            </div>

            <!-- Kecamatan Kerja -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kecamatan <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleWorkManual('district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.district ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!workManual.district" class="relative">
                <select :value="workCodes.district" @change="onWorkDistrictSelect" :disabled="!workCodes.city || workLoadings.districts"
                  :class="[inputCls(editAlamatKerjaErrors.work_district), 'appearance-none pr-10', workCodes.district ? '' : 'text-gray-400']">
                  <option value="">{{ workLoadings.districts ? 'Memuat...' : !workCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                  <option v-for="d in workOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="workLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatKerjaForm.work_district" type="text" placeholder="Ketik nama kecamatan" :class="inputCls(editAlamatKerjaErrors.work_district)" />
              <p v-if="editAlamatKerjaErrors.work_district" class="mt-1 text-xs text-error-500">{{ editAlamatKerjaErrors.work_district }}</p>
            </div>

            <!-- Kelurahan Kerja -->
            <div>
              <div class="flex items-center justify-between mb-1">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kelurahan / Desa <span class="text-red-500">*</span></label>
                <button type="button" @click="toggleWorkManual('sub_district')" class="text-xs text-brand-500 hover:text-brand-600 transition">{{ workManual.sub_district ? 'Pilih dari data' : 'Isi manual' }}</button>
              </div>
              <div v-if="!workManual.sub_district" class="relative">
                <select :value="editAlamatKerjaForm.work_sub_district" @change="onWorkVillageSelect" :disabled="!workCodes.district || workLoadings.villages"
                  :class="[inputCls(editAlamatKerjaErrors.work_sub_district), 'appearance-none pr-10', editAlamatKerjaForm.work_sub_district ? '' : 'text-gray-400']">
                  <option value="">{{ workLoadings.villages ? 'Memuat...' : !workCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                  <option v-for="v in workOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg v-if="workLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <input v-else v-model="editAlamatKerjaForm.work_sub_district" type="text" placeholder="Ketik nama kelurahan/desa" :class="inputCls(editAlamatKerjaErrors.work_sub_district)" />
              <p v-if="editAlamatKerjaErrors.work_sub_district" class="mt-1 text-xs text-error-500">{{ editAlamatKerjaErrors.work_sub_district }}</p>
            </div>

            <!-- Kode Pos Kerja -->
            <div>
              <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kode Pos <span class="text-red-500">*</span></label>
              <input v-model="editAlamatKerjaForm.work_postal_code" type="text" placeholder="Contoh: 68121" maxlength="10" :class="inputCls(editAlamatKerjaErrors.work_postal_code)" />
              <p v-if="editAlamatKerjaErrors.work_postal_code" class="mt-1 text-xs text-error-500">{{ editAlamatKerjaErrors.work_postal_code }}</p>
            </div>

            <!-- Fasyankes -->
            <div class="sm:col-span-2">
              <div class="flex items-center justify-between mb-1.5">
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama & Alamat Fasyankes <span class="text-red-500">*</span></label>
                <button v-if="!selectedFasyankes" type="button" @click="toggleFasyankesManual" class="text-xs text-brand-500 hover:text-brand-600 transition">
                  {{ fasyankesManual ? 'Cari dari data' : 'Isi manual' }}
                </button>
              </div>
              <!-- Selected fasyankes -->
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
              <!-- Manual input -->
              <input v-else-if="fasyankesManual" v-model="editAlamatKerjaForm.work_street_address" type="text"
                placeholder="Nama dan alamat fasyankes" :class="inputCls(editAlamatKerjaErrors.work_street_address)" />
              <!-- Search -->
              <div v-else class="relative">
                <input v-model="fasyankes.keyword" type="text" placeholder="Ketik nama fasyankes..."
                  @input="onFasyankesInput" @focus="onFasyankesInput"
                  @blur="() => setTimeout(() => fasyankes.showDropdown = false, 150)"
                  :class="inputCls(editAlamatKerjaErrors.work_street_address) + ' pr-10'" />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                  <svg v-if="fasyankes.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/></svg>
                </span>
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
                  <div v-else-if="!fasyankes.loading" class="px-4 py-3 text-sm text-gray-400 text-center">Fasyankes tidak ditemukan</div>
                </div>
              </div>
              <p v-if="editAlamatKerjaErrors.work_street_address" class="mt-1 text-xs text-error-500">{{ editAlamatKerjaErrors.work_street_address }}</p>
            </div>
          </div>

          <div v-if="editAlamatKerjaError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editAlamatKerjaError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditAlamatKerja" :disabled="editAlamatKerjaLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditAlamatKerja" :disabled="editAlamatKerjaLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editAlamatKerjaLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Ubah Foto KTP ══ -->
    <Teleport to="body">
      <div v-if="showEditKtpModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditKtp" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Foto KTP</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">JPG atau PNG, maks 10MB.</p>
                </div>
              </div>
            </div>
          </div>
          <!-- Preview -->
          <div class="mb-5 flex flex-col items-center gap-3">
            <div v-if="ktpPreview" class="relative group">
              <img :src="ktpPreview" alt="Preview KTP" class="h-32 w-52 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
            </div>
            <div v-else class="h-32 w-52 rounded-lg bg-gray-100 dark:bg-gray-800 flex flex-col items-center justify-center gap-1 border border-dashed border-gray-300 dark:border-gray-700">
              <svg class="h-8 w-8 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" /></svg>
              <span class="text-xs text-gray-400">Belum ada foto KTP</span>
            </div>
          </div>
          <!-- Input File -->
          <input @change="onKtpChange" type="file" accept="image/jpg,image/jpeg,image/png"
            class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
          <p v-if="editKtpErrors.ktp" class="mt-1.5 text-xs text-error-500">{{ editKtpErrors.ktp }}</p>
          <div v-if="editKtpError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editKtpError }}</div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditKtp" :disabled="editKtpLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditKtp" :disabled="editKtpLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editKtpLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ══ Modal Reset Password ══ -->
    <Teleport to="body">
      <div v-if="showResetModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeResetModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-warning-100 dark:bg-warning-500/20">
                  <svg class="h-3.5 w-3.5 text-warning-600 dark:text-warning-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Kata Sandi</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">untuk <span class="font-medium text-gray-700 dark:text-gray-300">{{ caregiver?.name }}</span></p>
                </div>
              </div>
            </div>
          </div>
          <div v-if="resetSuccess" class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400 text-center">
            Kata sandi berhasil diubah.
          </div>
          <template v-else>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kata Sandi Baru</label>
              <div class="relative">
                <input :type="showNewPassword ? 'text' : 'password'" v-model="newPassword" placeholder="Minimal 8 karakter"
                  @input="validateNewPassword" @blur="validateNewPassword" :class="inputCls(resetErrors.password) + ' pr-11'" />
                <span @click="showNewPassword = !showNewPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                  <svg v-if="!showNewPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                  <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                </span>
              </div>
              <p v-if="resetErrors.password" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password }}</p>
            </div>
            <div v-if="resetError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ resetError }}</div>
            <div class="mt-6 flex gap-3">
              <button type="button" @click="closeResetModal" :disabled="resetLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
              <button type="button" @click="confirmResetPassword" :disabled="resetLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="resetLoading" class="flex items-center justify-center gap-2">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                  Menyimpan...
                </span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>
        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>