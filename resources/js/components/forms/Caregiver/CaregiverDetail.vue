<script setup>
import { ref, onMounted, computed, nextTick  } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import DocumentUploader from '@/components/common/DocumentUploader.vue'

const showFullDesc = ref(false)
const route  = useRoute()
const router = useRouter()

const previewPhoto = ref(null)
const previewPhotoType = ref('profile')
const caregiver   = ref(null)
const pageLoading = ref(true)
const pageError   = ref('')
// ── Preview Dokumen ────────────────────────────────────────
const previewDoc = ref(null)
// ── Helpers ───────────────────────────────────────────────
const formatDate  = (d) => d ? new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-'
const genderLabel = (v) => v === 'male' ? 'Laki-laki' : v === 'female' ? 'Perempuan' : '—'
const statusLabel = (v) => ({ active: 'Aktif', inactive: 'Nonaktif', suspended: 'Suspended', pending: 'Pending', request_delete: 'Request Delete' })[v] ?? v
const statusClass = (v) => ({
  active:         'bg-blue-50 text-blue-700 dark:bg-success-500/15 dark:text-success-500',
  inactive:       'bg-error-50 text-error-700 dark:bg-warning-500/15 dark:text-warning-400',
  suspended:      'bg-warning-50 text-warning-700 dark:bg-error-500/15 dark:text-error-400',
  pending:        'bg-success-50 text-success-700 dark:bg-blue-500/15 dark:text-blue-400',
  request_delete: 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
})[v] ?? 'bg-gray-100 text-gray-600'
const statusDot = (v) => ({
  active:         'bg-blue-500',
  inactive:       'bg-error-500',
  suspended:      'bg-warning-500',
  pending:        'bg-success-500',
  request_delete: 'bg-gray-400',
})[v] ?? 'bg-gray-400'

const maxBirthDate    = (() => { const d = new Date(); d.setFullYear(d.getFullYear() - 17); return d.toISOString().split('T')[0] })()
const flatpickrConfig = { locale: Indonesian, dateFormat: 'Y-m-d', maxDate: 'today' }

const keahlianOptions       = ref([])
const keahlianLoading       = ref(false)
const keahlianDebounce      = ref(null)

const loadKeahlian = async (keyword = '') => {
  keahlianLoading.value = true
  try {
    const res = await axios.get('/admin/keahlian', {
      params: { keyword, limit: 20 },
    })
    keahlianOptions.value = res.data.data.map((k) => k.name)
  } catch {
    keahlianOptions.value = []
  } finally {
    keahlianLoading.value = false
  }
}

const profesiOptions = ['Caregiver','Perawat','Dokter','Bidan','Fisioterapis']
const statusOptions  = [
  { value: 'active',         label: 'Aktif' },
  { value: 'inactive',       label: 'Nonaktif' },
  { value: 'suspended',      label: 'Suspended' },
  { value: 'pending',        label: 'Pending' },
  { value: 'request_delete', label: 'Request Delete' },
]

// ── Input class helper ────────────────────────────────────
const inputCls = (err) =>
  `h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 ${
    err ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'
  }`
const selectCls = (err, hasValue = true) =>
  `h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 ${
    err ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'
  } ${hasValue ? 'text-gray-800 dark:text-white/90' : 'text-gray-400'}`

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

// ════════════════════════════════════════════════════════
// MODAL — Ubah Status
// ════════════════════════════════════════════════════════
const showStatusModal  = ref(false)
const statusLoading    = ref(false)
const statusError      = ref('')
const selectedStatus   = ref('')

const openStatusModal = () => {
  selectedStatus.value = caregiver.value.status || 'active'
  statusError.value    = ''
  showStatusModal.value = true
}
const closeStatusModal = () => { if (statusLoading.value) return; showStatusModal.value = false }
const confirmStatus = async () => {
  statusLoading.value = true; statusError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${route.params.id}`, { status: selectedStatus.value })
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showStatusModal.value = false
  } catch (err) {
    statusError.value = err.response?.data?.message || 'Gagal mengubah status.'
  } finally { statusLoading.value = false }
}

// ════════════════════════════════════════════════════════
// SECTION 1 — Informasi Personal
// ════════════════════════════════════════════════════════
const showEditInfoModal  = ref(false)
const editInfoLoading    = ref(false)
const editInfoError      = ref('')
const editInfoErrors     = ref({})
const photoPreview       = ref(null)
const editInfoForm       = ref({
  name: '', gender: '', birth_place: '', birth_date: '',
  email: '', phone: '', nik: '', photo: null,
})

const parseBirthDate = (val) => {
  if (!val) return ''
  
  // Jika sudah format YYYY-MM-DD
  if (/^\d{4}-\d{2}-\d{2}/.test(val)) return val.slice(0, 10)
  
  // Jika format "24 Agustus 1999" atau "24 Agustus"
  const bulan = {
    'Januari':1,'Februari':2,'Maret':3,'April':4,'Mei':5,'Juni':6,
    'Juli':7,'Agustus':8,'September':9,'Oktober':10,'November':11,'Desember':12
  }
  const match = val.match(/(\d{1,2})\s+(\w+)(?:\s+(\d{4}))?/)
  if (match) {
    const d = match[1].padStart(2, '0')
    const m = String(bulan[match[2]] || 1).padStart(2, '0')
    const y = match[3] || new Date().getFullYear()
    return `${y}-${m}-${d}`
  }
  
  return ''
}

const openEditInfo = () => {
  const raw = caregiver.value.phone || ''
  editInfoForm.value = {
    name:        caregiver.value.name        || '',
    gender:      caregiver.value.gender      || '',
    birth_place: caregiver.value.birth_place || '',
    birth_date:  parseBirthDate(caregiver.value.birth_date || ''),
    email:       caregiver.value.user?.email || caregiver.value.email || '',
    phone:       raw.startsWith('0') ? raw.slice(1) : raw,
    nik:         caregiver.value.nik         || '',
    photo:       null,
  }
  photoPreview.value     = caregiver.value.photo_profile || null
  editInfoError.value    = ''
  editInfoErrors.value   = {}
  showEditInfoModal.value = true
}
const onPhotoChange = (e) => {
  const file = e.target.files[0]; if (!file) return
  editInfoForm.value.photo = file
  photoPreview.value = URL.createObjectURL(file)
}
const validateEditInfo = () => {
  const e = {}
  if (!editInfoForm.value.name.trim()) e.name = 'Nama wajib diisi.'
    else if (editInfoForm.value.name.length < 3 || editInfoForm.value.name.length > 60)
      e.name = 'Panjang nama harus antara 3-60 karakter.'
    else if (!/^[a-zA-Z\s]+$/.test(editInfoForm.value.name)) e.name = 'Hanya huruf.'

  if (!editInfoForm.value.gender) e.gender = 'Wajib dipilih.'

  if (!editInfoForm.value.birth_place.trim()) e.birth_place = 'Wajib diisi.'
  else if (editInfoForm.value.birth_place.length < 3 || editInfoForm.value.birth_place.length > 50)
    e.birth_place = 'Panjang tempat lahir harus antara 3-50 karakter.'
  else if (!/^[a-zA-Z\s]+$/.test(editInfoForm.value.birth_place))
    e.birth_place = 'Tempat lahir tidak boleh berupa angka.'

  if (!editInfoForm.value.birth_date) { e.birth_date = 'Wajib diisi.' }

  else {
    const today = new Date(), birth = new Date(editInfoForm.value.birth_date)
    let age = today.getFullYear() - birth.getFullYear()
    const m = today.getMonth() - birth.getMonth()
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
    // if (age < 17) e.birth_date = 'Minimal berusia 17 tahun.'
  }

  if (!editInfoForm.value.email.trim()) e.email = 'Email wajib diisi.'
  else if (editInfoForm.value.email.length < 5 || editInfoForm.value.email.length > 100)
    e.email = 'Email harus antara 5-100 karakter.'  // ✅
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(editInfoForm.value.email))
    e.email = 'Format email tidak valid.'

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
    let res
    if (editInfoForm.value.photo) {
      const fd = new FormData()
      fd.append('name',        editInfoForm.value.name.trim())
      fd.append('gender',      editInfoForm.value.gender)
      fd.append('birth_place', editInfoForm.value.birth_place.trim())
      fd.append('birth_date',  editInfoForm.value.birth_date)
      fd.append('email',       editInfoForm.value.email.trim())
      fd.append('phone',       '0' + editInfoForm.value.phone)
      fd.append('nik',         editInfoForm.value.nik)
      fd.append('photo_profile', editInfoForm.value.photo)
      res = await axios.post(`/admin/caregivers/${route.params.id}?_method=PATCH`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    } else {
      res = await axios.patch(`/admin/caregivers/${route.params.id}`, {
        name:        editInfoForm.value.name.trim(),
        gender:      editInfoForm.value.gender,
        birth_place: editInfoForm.value.birth_place.trim(),
        birth_date:  editInfoForm.value.birth_date,
        email:       editInfoForm.value.email.trim(),
        phone:       '0' + editInfoForm.value.phone,
        nik:         editInfoForm.value.nik,
      })
    }
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditInfoModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editInfoErrors.value = err.response.data.errors || {}
    else editInfoError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editInfoLoading.value = false }
}
const closeEditInfo = () => { if (editInfoLoading.value) return; showEditInfoModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 2 — Tentang Caregiver
// ════════════════════════════════════════════════════════
const showEditTentangModal = ref(false)
const editTentangLoading   = ref(false)
const editTentangError     = ref('')
const editTentangErrors    = ref({})
const editTentangForm      = ref({ profession: '', region_id: '', no_str: '',start_working_date: '', bidang_keahlian: [], description: '', no_str: '' })

const authUser     = JSON.parse(localStorage.getItem('admin_user') ?? '{}')
const isSuperAdmin = authUser.role_id == '1'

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

const onRegionFocus = async () => {
  regionSearch.value.showDropdown = true
  if (regionSearch.value.results.length === 0 && regionSearch.value.keyword.length === 0) {
    regionSearch.value.loading = true
    try {
      const res = await axios.get('/admin/regions', { params: { limit: 10 } })
      regionSearch.value.results = res.data.data || []
    } catch {
      regionSearch.value.results = []
    } finally {
      regionSearch.value.loading = false
    }
  }
}

const selectRegion = (item) => {
  selectedRegion.value = item; editTentangForm.value.region_id = item.id
  regionSearch.value.showDropdown = false; regionSearch.value.keyword = ''
  delete editTentangErrors.value.region_id
}
const clearRegion = () => { selectedRegion.value = null; editTentangForm.value.region_id = ''; regionSearch.value.keyword = ''; regionSearch.value.results = [] }

const keahlianInput        = ref('')
const filteredKeahlian     = ref([])
const showKeahlianDropdown = ref(false)

const onKeahlianInput = () => {
  const q = keahlianInput.value.trim().toLowerCase()
  clearTimeout(keahlianDebounce.value)

  if (!q) {
    filteredKeahlian.value     = []
    showKeahlianDropdown.value = false
    return
  }

  keahlianDebounce.value = setTimeout(async () => {
    await loadKeahlian(q)
    filteredKeahlian.value = keahlianOptions.value.filter(
      (k) => !editTentangForm.value.bidang_keahlian.includes(k)
    )
    showKeahlianDropdown.value = filteredKeahlian.value.length > 0
  }, 300)
}

const onKeahlianFocus = async () => {
  await loadKeahlian(keahlianInput.value.trim())
  filteredKeahlian.value = keahlianOptions.value.filter(
    (k) => !editTentangForm.value.bidang_keahlian.includes(k)
  )
  showKeahlianDropdown.value = filteredKeahlian.value.length > 0
}

const addKeahlianFromInput = async () => {
  const v = keahlianInput.value.trim()
  if (!v || editTentangForm.value.bidang_keahlian.includes(v)) {
    keahlianInput.value        = ''
    showKeahlianDropdown.value = false
    return
  }

  const existsInMaster = keahlianOptions.value.includes(v)
  if (!existsInMaster) {
    try {
      await axios.post('/admin/keahlian', { name: v })
    } catch (err) {
      if (err.response?.status !== 422) console.error('Gagal simpan keahlian', err)
    }
  }

  editTentangForm.value.bidang_keahlian.push(v)
  keahlianInput.value        = ''
  filteredKeahlian.value     = []
  showKeahlianDropdown.value = false
}

const addKeahlian = (k) => {
  if (!editTentangForm.value.bidang_keahlian.includes(k)) editTentangForm.value.bidang_keahlian.push(k)
  keahlianInput.value = ''; filteredKeahlian.value = []; showKeahlianDropdown.value = false
}

const removeKeahlian = (k) => { editTentangForm.value.bidang_keahlian = editTentangForm.value.bidang_keahlian.filter(x => x !== k) }

const openEditTentang = () => {
  editTentangForm.value = {
    profession:      caregiver.value.profession      || '',
    region_id:       caregiver.value.region?.id      || '',
    no_str:          caregiver.value.no_str           || '',
    start_working_date:  parseBirthDate(caregiver.value.start_working_date || ''),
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
  if (!editTentangForm.value.region_id) e.region_id = 'Wilayah wajib dipilih.'
  if (!editTentangForm.value.no_str) {
    e.no_str = 'Nomor STR wajib diisi.'
  } else if (editTentangForm.value.no_str.length < 7 || editTentangForm.value.no_str.length > 16) {
    e.no_str = 'Nomor STR harus antara 7-16 karakter.'
  }
  if (!editTentangForm.value.bidang_keahlian.length) {
    e.bidang_keahlian = 'Bidang keahlian wajib diisi minimal 1.'
  }
  if (!editTentangForm.value.description.trim()) {
    e.description = 'Deskripsi wajib diisi.'
  }
  if (!editTentangForm.value.start_working_date) {
    e.start_working_date = 'Tanggal mulai bekerja wajib diisi.'
  }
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
      no_str:          editTentangForm.value.no_str,
      bidang_keahlian: editTentangForm.value.bidang_keahlian,
      description:     editTentangForm.value.description,
      start_working_date: editTentangForm.value.start_working_date,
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
// SECTION 3 — Alamat (Rumah + Kerja dalam 1 modal)
// ════════════════════════════════════════════════════════
const showEditAlamatModal = ref(false)
const editAlamatLoading   = ref(false)
const editAlamatError     = ref('')
const editAlamatErrors    = ref({})
const sameAsHome          = ref(false)
const editAlamatForm      = ref({
  home_province: '', home_city: '', home_district: '', home_sub_district: '', home_postal_code: '', home_street_address: '',
  work_province: '', work_city: '', work_district: '', work_sub_district: '', work_postal_code: '', work_street_address: '',
})

// Home address cascade
const homeCodes    = ref({ province: '', city: '', district: '' })
const homeOptions  = ref({ provinces: [], cities: [], districts: [], villages: [] })
const homeLoadings = ref({ provinces: false, cities: false, districts: false, villages: false })
const homeManual   = ref({ province: false, city: false, district: false, sub_district: false })

const loadHomeProvinces = async () => {
  homeLoadings.value.provinces = true
  try { const res = await axios.get('/admin/wilayah/provinsi'); homeOptions.value.provinces = res.data?.data ?? [] }
  catch { homeOptions.value.provinces = [] } finally { homeLoadings.value.provinces = false }
}
const onHomeProvinceSelect = async (e) => {
  const sel = homeOptions.value.provinces.find(p => p.code === e.target.value); if (!sel) return
  homeCodes.value.province = sel.code; editAlamatForm.value.home_province = sel.name
  editAlamatForm.value.home_city = ''; editAlamatForm.value.home_district = ''; editAlamatForm.value.home_sub_district = ''
  homeCodes.value.city = ''; homeCodes.value.district = ''
  homeOptions.value.cities = []; homeOptions.value.districts = []; homeOptions.value.villages = []
  delete editAlamatErrors.value.home_province
  homeLoadings.value.cities = true
  try { const res = await axios.get(`/admin/wilayah/kabupaten/${sel.code}`); homeOptions.value.cities = res.data?.data ?? [] }
  catch { homeOptions.value.cities = [] } finally { homeLoadings.value.cities = false }
}
const onHomeCitySelect = async (e) => {
  const sel = homeOptions.value.cities.find(c => c.code === e.target.value); if (!sel) return
  homeCodes.value.city = sel.code; editAlamatForm.value.home_city = sel.name
  editAlamatForm.value.home_district = ''; editAlamatForm.value.home_sub_district = ''
  homeCodes.value.district = ''; homeOptions.value.districts = []; homeOptions.value.villages = []
  delete editAlamatErrors.value.home_city
  homeLoadings.value.districts = true
  try { const res = await axios.get(`/admin/wilayah/kecamatan/${sel.code}`); homeOptions.value.districts = res.data?.data ?? [] }
  catch { homeOptions.value.districts = [] } finally { homeLoadings.value.districts = false }
}
const onHomeDistrictSelect = async (e) => {
  const sel = homeOptions.value.districts.find(d => d.code === e.target.value); if (!sel) return
  homeCodes.value.district = sel.code; editAlamatForm.value.home_district = sel.name
  editAlamatForm.value.home_sub_district = ''; homeOptions.value.villages = []
  delete editAlamatErrors.value.home_district
  homeLoadings.value.villages = true
  try { const res = await axios.get(`/admin/wilayah/kelurahan/${sel.code}`); homeOptions.value.villages = res.data?.data ?? [] }
  catch { homeOptions.value.villages = [] } finally { homeLoadings.value.villages = false }
}
const onHomeVillageSelect = (e) => { editAlamatForm.value.home_sub_district = e.target.value; delete editAlamatErrors.value.home_sub_district }

// Work address cascade
const workCodes    = ref({ province: '', city: '', district: '' })
const workOptions  = ref({ provinces: [], cities: [], districts: [], villages: [] })
const workLoadings = ref({ provinces: false, cities: false, districts: false, villages: false })
const workManual   = ref({ province: false, city: false, district: false, sub_district: false })

const loadWorkProvinces = async () => {
  workLoadings.value.provinces = true
  try { const res = await axios.get('/admin/wilayah/provinsi'); workOptions.value.provinces = res.data?.data ?? [] }
  catch { workOptions.value.provinces = [] } finally { workLoadings.value.provinces = false }
}
const onWorkProvinceSelect = async (e) => {
  const sel = workOptions.value.provinces.find(p => p.code === e.target.value); if (!sel) return
  workCodes.value.province = sel.code; editAlamatForm.value.work_province = sel.name
  editAlamatForm.value.work_city = ''; editAlamatForm.value.work_district = ''; editAlamatForm.value.work_sub_district = ''
  workCodes.value.city = ''; workCodes.value.district = ''; workOptions.value.cities = []; workOptions.value.districts = []; workOptions.value.villages = []
  delete editAlamatErrors.value.work_province
  workLoadings.value.cities = true
  try { const res = await axios.get(`/admin/wilayah/kabupaten/${sel.code}`); workOptions.value.cities = res.data?.data ?? [] }
  catch { workOptions.value.cities = [] } finally { workLoadings.value.cities = false }
}
const onWorkCitySelect = async (e) => {
  const sel = workOptions.value.cities.find(c => c.code === e.target.value); if (!sel) return
  workCodes.value.city = sel.code; editAlamatForm.value.work_city = sel.name
  editAlamatForm.value.work_district = ''; editAlamatForm.value.work_sub_district = ''
  workCodes.value.district = ''; workOptions.value.districts = []; workOptions.value.villages = []
  delete editAlamatErrors.value.work_city
  workLoadings.value.districts = true
  try { const res = await axios.get(`/admin/wilayah/kecamatan/${sel.code}`); workOptions.value.districts = res.data?.data ?? [] }
  catch { workOptions.value.districts = [] } finally { workLoadings.value.districts = false }
}
const onWorkDistrictSelect = async (e) => {
  const sel = workOptions.value.districts.find(d => d.code === e.target.value); if (!sel) return
  workCodes.value.district = sel.code; editAlamatForm.value.work_district = sel.name
  editAlamatForm.value.work_sub_district = ''; workOptions.value.villages = []
  delete editAlamatErrors.value.work_district
  workLoadings.value.villages = true
  try { const res = await axios.get(`/admin/wilayah/kelurahan/${sel.code}`); workOptions.value.villages = res.data?.data ?? [] }
  catch { workOptions.value.villages = [] } finally { workLoadings.value.villages = false }
}
const onWorkVillageSelect = (e) => { editAlamatForm.value.work_sub_district = e.target.value; delete editAlamatErrors.value.work_sub_district }

// Fasyankes
const selectedFasyankes = ref(null)
const fasyankesManual   = ref(false)
const fasyankes = ref({ keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null })
const onFasyankesInput = () => {
  fasyankes.value.showDropdown = true; clearTimeout(fasyankes.value.debounceTimer)
  if (fasyankes.value.keyword.length < 3) { fasyankes.value.results = []; return }
  fasyankes.value.debounceTimer = setTimeout(async () => {
    fasyankes.value.loading = true
    try {
      const res = await axios.get('/api/satusehat/fasyankes', { params: { keyword: fasyankes.value.keyword, limit: 10 } })
      const items = res.data?.data ?? res.data ?? []
      fasyankes.value.results = items.map(i => ({ kode_satusehat: i.kode_satusehat, nama: i.nama, jenis_sarana: i.jenis_sarana, alamat: i.alamat }))
    } catch { fasyankes.value.results = [] } finally { fasyankes.value.loading = false }
  }, 400)
}
const selectFasyankes = (item) => {
  selectedFasyankes.value = item
  editAlamatForm.value.work_street_address = `${item.nama}, ${item.alamat}`
  fasyankes.value.showDropdown = false; fasyankes.value.keyword = ''
  delete editAlamatErrors.value.work_street_address
}
const clearFasyankes = () => {
  selectedFasyankes.value = null; editAlamatForm.value.work_street_address = ''
  fasyankes.value.keyword = ''; fasyankes.value.results = []
}
const toggleFasyankesManual = () => { fasyankesManual.value = !fasyankesManual.value; clearFasyankes() }

// watch sameAsHome
import { watch } from 'vue'
watch(sameAsHome, (val) => {
  if (val) {
    editAlamatForm.value.work_province        = editAlamatForm.value.home_province
    editAlamatForm.value.work_city            = editAlamatForm.value.home_city
    editAlamatForm.value.work_district        = editAlamatForm.value.home_district
    editAlamatForm.value.work_sub_district    = editAlamatForm.value.home_sub_district
    editAlamatForm.value.work_postal_code     = editAlamatForm.value.home_postal_code
    editAlamatForm.value.work_street_address  = editAlamatForm.value.home_street_address
    workCodes.value.province                  = homeCodes.value.province
    workCodes.value.city                      = homeCodes.value.city
    workCodes.value.district                  = homeCodes.value.district
    workOptions.value.cities                  = homeOptions.value.cities
    workOptions.value.districts               = homeOptions.value.districts
    workOptions.value.villages                = homeOptions.value.villages
  } else {
    editAlamatForm.value.work_province        = ''; editAlamatForm.value.work_city = ''
    editAlamatForm.value.work_district        = ''; editAlamatForm.value.work_sub_district = ''
    editAlamatForm.value.work_postal_code     = ''; editAlamatForm.value.work_street_address = ''
    workCodes.value                           = { province: '', city: '', district: '' }
    workOptions.value                         = { provinces: workOptions.value.provinces, cities: [], districts: [], villages: [] }
  }
})

const openEditAlamat = async () => {
  const ha = caregiver.value.home_address || {}
  const wa = caregiver.value.work_address || {}

  editAlamatForm.value = {
    home_province:       ha.province       || '',
    home_city:           ha.city           || '',
    home_district:       ha.district       || '',
    home_sub_district:   ha.sub_district   || '',
    home_postal_code:    ha.postal_code    || '',
    home_street_address: ha.street_address || '',
    work_province:       wa.province       || '',
    work_city:           wa.city           || '',
    work_district:       wa.district       || '',
    work_sub_district:   wa.sub_district   || '',
    work_postal_code:    wa.postal_code    || '',
    work_street_address: wa.street_address || '',
  }

  homeCodes.value   = { province: '', city: '', district: '' }
  workCodes.value   = { province: '', city: '', district: '' }
  homeOptions.value = { provinces: [], cities: [], districts: [], villages: [] }
  workOptions.value = { provinces: [], cities: [], districts: [], villages: [] }
  sameAsHome.value        = false
  selectedFasyankes.value = null
  fasyankesManual.value   = true
  editAlamatError.value   = ''
  editAlamatErrors.value  = {}

  await Promise.all([loadHomeProvinces(), loadWorkProvinces()])

  console.log('=== DEBUG ALAMAT ===')
  console.log('home_address dari backend:', ha)
  console.log('work_address dari backend:', wa)
  console.log('sample provinces dari API:', homeOptions.value.provinces.slice(0, 3))

  // ── Restore Home Cascade ──────────────────────────────
  if (ha.province) {
    const hp = homeOptions.value.provinces.find(p => p.name === ha.province)
    console.log('match home provinsi:', hp, '| cari:', ha.province)
    if (hp) {
      homeCodes.value.province = hp.code
      homeLoadings.value.cities = true
      try {
        const res = await axios.get(`/admin/wilayah/kabupaten/${hp.code}`)
        homeOptions.value.cities = res.data?.data ?? []
        console.log('sample home cities:', homeOptions.value.cities.slice(0, 3))
      } catch {
        homeOptions.value.cities = []
      } finally {
        homeLoadings.value.cities = false
      }
    }
  }

  if (ha.city && homeOptions.value.cities.length) {
    const hc = homeOptions.value.cities.find(c => c.name === ha.city)
    console.log('match home city:', hc, '| cari:', ha.city)
    if (hc) {
      homeCodes.value.city = hc.code
      homeLoadings.value.districts = true
      try {
        const res = await axios.get(`/admin/wilayah/kecamatan/${hc.code}`)
        homeOptions.value.districts = res.data?.data ?? []
        console.log('sample home districts:', homeOptions.value.districts.slice(0, 3))
      } catch {
        homeOptions.value.districts = []
      } finally {
        homeLoadings.value.districts = false
      }
    }
  }

  if (ha.district && homeOptions.value.districts.length) {
    const hd = homeOptions.value.districts.find(d => d.name === ha.district)
    console.log('match home district:', hd, '| cari:', ha.district)
    if (hd) {
      homeCodes.value.district = hd.code
      homeLoadings.value.villages = true
      try {
        const res = await axios.get(`/admin/wilayah/kelurahan/${hd.code}`)
        homeOptions.value.villages = res.data?.data ?? []
        console.log('sample home villages:', homeOptions.value.villages.slice(0, 3))
      } catch {
        homeOptions.value.villages = []
      } finally {
        homeLoadings.value.villages = false
      }
    }
  }

  if (ha.sub_district && homeOptions.value.villages.length) {
    const hv = homeOptions.value.villages.find(v => v.name === ha.sub_district)
    console.log('match home sub_district:', hv, '| cari:', ha.sub_district)
  }

  // ── Restore Work Cascade ──────────────────────────────
  if (wa.province) {
    const wp = workOptions.value.provinces.find(p => p.name === wa.province)
    console.log('match work provinsi:', wp, '| cari:', wa.province)
    if (wp) {
      workCodes.value.province = wp.code
      workLoadings.value.cities = true
      try {
        const res = await axios.get(`/admin/wilayah/kabupaten/${wp.code}`)
        workOptions.value.cities = res.data?.data ?? []
        console.log('sample work cities:', workOptions.value.cities.slice(0, 3))
      } catch {
        workOptions.value.cities = []
      } finally {
        workLoadings.value.cities = false
      }
    }
  }

  if (wa.city && workOptions.value.cities.length) {
    const wc = workOptions.value.cities.find(c => c.name === wa.city)
    console.log('match work city:', wc, '| cari:', wa.city)
    if (wc) {
      workCodes.value.city = wc.code
      workLoadings.value.districts = true
      try {
        const res = await axios.get(`/admin/wilayah/kecamatan/${wc.code}`)
        workOptions.value.districts = res.data?.data ?? []
        console.log('sample work districts:', workOptions.value.districts.slice(0, 3))
      } catch {
        workOptions.value.districts = []
      } finally {
        workLoadings.value.districts = false
      }
    }
  }

  if (wa.district && workOptions.value.districts.length) {
    const wd = workOptions.value.districts.find(d => d.name === wa.district)
    console.log('match work district:', wd, '| cari:', wa.district)
    if (wd) {
      workCodes.value.district = wd.code
      workLoadings.value.villages = true
      try {
        const res = await axios.get(`/admin/wilayah/kelurahan/${wd.code}`)
        workOptions.value.villages = res.data?.data ?? []
        console.log('sample work villages:', workOptions.value.villages.slice(0, 3))
      } catch {
        workOptions.value.villages = []
      } finally {
        workLoadings.value.villages = false
      }
    }
  }

  if (wa.sub_district && workOptions.value.villages.length) {
    const wv = workOptions.value.villages.find(v => v.name === wa.sub_district)
    console.log('match work sub_district:', wv, '| cari:', wa.sub_district)
  }

  console.log('=== END DEBUG ===')

  showEditAlamatModal.value = true
}

const confirmEditAlamat = async () => {
  editAlamatErrors.value = {}
  const f = editAlamatForm.value
  if (!f.home_province)      editAlamatErrors.value.home_province     = 'Wajib diisi.'
  if (!f.home_city)          editAlamatErrors.value.home_city         = 'Wajib diisi.'
  if (!f.home_district)      editAlamatErrors.value.home_district     = 'Wajib diisi.'
  if (!f.home_sub_district)  editAlamatErrors.value.home_sub_district = 'Wajib diisi.'
  if (!f.home_postal_code)   editAlamatErrors.value.home_postal_code  = 'Wajib diisi.'
  if (!f.work_province)      editAlamatErrors.value.work_province     = 'Wajib diisi.'
  if (!f.work_city)          editAlamatErrors.value.work_city         = 'Wajib diisi.'
  if (!f.work_district)      editAlamatErrors.value.work_district     = 'Wajib diisi.'
  if (!f.work_sub_district)  editAlamatErrors.value.work_sub_district = 'Wajib diisi.'
  if (!f.work_postal_code)   editAlamatErrors.value.work_postal_code  = 'Wajib diisi.'
  if (!f.home_street_address)
    editAlamatErrors.value.home_street_address = 'Wajib diisi.'
  else if (f.home_street_address.length < 10 || f.home_street_address.length > 200)
    editAlamatErrors.value.home_street_address = 'Panjang alamat rumah harus antara 10-200 karakter.'

  if (!f.work_street_address)
    editAlamatErrors.value.work_street_address = 'Wajib diisi.'
  else if (f.work_street_address.length < 10 || f.work_street_address.length > 200)
    editAlamatErrors.value.work_street_address = 'Panjang alamat kerja harus antara 10-200 karakter.'

  if (Object.keys(editAlamatErrors.value).length > 0) return
  editAlamatLoading.value = true; editAlamatError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${route.params.id}`, f)
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditAlamatModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editAlamatErrors.value = err.response.data.errors || {}
    else editAlamatError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editAlamatLoading.value = false }
}
const closeEditAlamat = () => { if (editAlamatLoading.value) return; showEditAlamatModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 4 — Berkas Dokumen (KTP + Dokumen lainnya dalam 1 modal)
// ════════════════════════════════════════════════════════
const showEditBerkasModal = ref(false)
const editBerkasLoading   = ref(false)
const editBerkasError     = ref('')
const editBerkasErrors    = ref({})
const ktpFile             = ref(null)
const ktpPreview          = ref(null)

const openEditBerkas = () => {
  ktpFile.value = null; ktpPreview.value = caregiver.value.ktp || null
  editBerkasError.value = ''; editBerkasErrors.value = {}; showEditBerkasModal.value = true
}
const onKtpChange = (e) => {
  const file = e.target.files[0]; if (!file) return
  if (!['image/jpeg','image/png'].includes(file.type)) { editBerkasErrors.value.ktp = 'Harus JPG atau PNG.'; return }
  if (file.size > 5 * 1024 * 1024) { editBerkasErrors.value.ktp = 'Maks 5MB.'; return }
  delete editBerkasErrors.value.ktp
  ktpFile.value = file; ktpPreview.value = URL.createObjectURL(file)
}
const confirmEditBerkas = async () => {
  editBerkasErrors.value = {}
  if (!ktpFile.value && !caregiver.value.ktp) { editBerkasErrors.value.ktp = 'Pilih file KTP terlebih dahulu.'; return }
  if (!ktpFile.value) { showEditBerkasModal.value = false; return }
  editBerkasLoading.value = true; editBerkasError.value = ''
  try {
    const fd = new FormData(); fd.append('ktp', ktpFile.value)
    const res = await axios.post(`/admin/caregivers/${route.params.id}?_method=PATCH`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    caregiver.value = { ...caregiver.value, ...(res.data.data || res.data) }
    showEditBerkasModal.value = false
  } catch (err) {
    editBerkasError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { editBerkasLoading.value = false }
}
const closeEditBerkas = () => { if (editBerkasLoading.value) return; showEditBerkasModal.value = false }

// ════════════════════════════════════════════════════════
// SECTION 5 — Kata Sandi
// ════════════════════════════════════════════════════════
const showResetModal       = ref(false)
const resetLoading         = ref(false)
const resetError           = ref('')
const resetSuccess         = ref(false)
const newPassword          = ref('')
const newPasswordConfirm   = ref('')
const showNewPassword      = ref(false)
const showPasswordConfirm  = ref(false)
const resetErrors          = ref({})

const validateNewPassword = () => {
  const v = newPassword.value

  if (!v) {
    resetErrors.value.password = 'Password wajib diisi.'
  } else if (v.length < 8) {
    resetErrors.value.password = 'Password minimal 8 karakter.'
  } else if (v.length > 20) {
    resetErrors.value.password = 'Password maksimal 20 karakter.'
  } else if (!/[a-z]/.test(v)) {
    resetErrors.value.password = 'Password harus mengandung huruf kecil.'
  } else if (!/[A-Z]/.test(v)) {
    resetErrors.value.password = 'Password harus mengandung huruf kapital.'
  } else if (!/[0-9]/.test(v)) {
    resetErrors.value.password = 'Password harus mengandung angka.'
  } else if (!/[^a-zA-Z0-9]/.test(v)) {
    resetErrors.value.password = 'Password harus mengandung karakter khusus (contoh: !@#$%).'
  } else {
    delete resetErrors.value.password
  }

  if (newPasswordConfirm.value) validatePasswordConfirm()
}
const validatePasswordConfirm = () => {
  if (!newPasswordConfirm.value) resetErrors.value.password_confirmation = 'Konfirmasi password wajib diisi.'
  else if (newPasswordConfirm.value !== newPassword.value) resetErrors.value.password_confirmation = 'Password tidak cocok.'
  else delete resetErrors.value.password_confirmation
}
const confirmResetPassword = async () => {
  validateNewPassword(); validatePasswordConfirm()
  if (Object.keys(resetErrors.value).length > 0) return
  resetLoading.value = true; resetError.value = ''; resetSuccess.value = false
  try {
    await axios.post(`/admin/caregivers/${route.params.id}/reset-password`, { password: newPassword.value })
    resetSuccess.value = true; newPassword.value = ''; newPasswordConfirm.value = ''
    setTimeout(() => { showResetModal.value = false; resetSuccess.value = false }, 2000)
  } catch (err) {
    resetError.value = err.response?.data?.message || 'Gagal mengubah kata sandi.'
  } finally { resetLoading.value = false }
}
const closeResetModal = () => {
  if (resetLoading.value) return
  showResetModal.value = false; resetSuccess.value = false; resetError.value = ''
  newPassword.value = ''; newPasswordConfirm.value = ''; resetErrors.value = {}
  showNewPassword.value = false; showPasswordConfirm.value = false
}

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
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      pageTitle="Detail Caregiver"
      currentPageTitle="Detail Caregiver"
      :breadcrumbs="[
        { label: 'Caregiver', to: '/caregiver' },
      ]"
    />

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

        <!-- ══ CARD UTAMA ══ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">

          <!-- Card Header -->
          <div class="bg-white dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <button @click="router.push('/caregiver')"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition" title="Kembali">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>
                <h3 class="text-base font-semibold text-gray-700 dark:text-gray-200">Profil Caregiver</h3>
                <span :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium', statusClass(caregiver.status)]">
                  <span :class="['h-1.5 w-1.5 rounded-full', statusDot(caregiver.status)]" />
                  {{ statusLabel(caregiver.status) }}
                </span>
              </div>
              <div class="flex items-center gap-2">
                <button @click="openStatusModal"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 px-3 py-1.5 text-xs font-medium text-gray-700 dark:text-gray-300 transition">
                  <!-- <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                  </svg> -->
                  Ubah Status Akun
                </button>
                <!-- <button @click="showDeleteModal = true"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-error-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-error-600 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                  Hapus
                </button> -->
              </div>
            </div>
          </div>

          <!-- ── SECTION 1 · Informasi Personal ── -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Informasi Personal</h5>
              <button @click="openEditInfo"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Ubah
              </button>
            </div>
            <div class="p-5 bg-white dark:bg-transparent">
              <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 mb-5">
                <div class="shrink-0">
                  <div
                    class="relative group cursor-pointer w-20 h-20"
                    @click="previewPhoto = caregiver.photo_profile || '/images/user/default.jpg'; previewPhotoType = 'profile'"
                  >
                    <img
                      :src="caregiver.photo_profile || '/images/user/default.jpg'"
                      :alt="caregiver.name"
                      class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                    />
                    <div class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                      <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943
                            9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                      </svg>
                    </div>
                  </div>
                </div>
                <div class="flex-1 text-center sm:text-left">
                  <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ caregiver.name }}</h2>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver.user?.email || caregiver.email || '—' }}</p>
                </div>
              </div>
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Nama</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.name }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Jenis Kelamin</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.gender }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Tempat, Tanggal Lahir</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">
                    {{ [caregiver.birth_place, caregiver.birth_date].filter(Boolean).join(', ') || '—' }}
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

          <!-- ── SECTION 2 · Tentang Caregiver ── -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Tentang Caregiver</h5>
              <button @click="openEditTentang"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Ubah
              </button>
            </div>
            <div class="p-5 bg-white dark:bg-transparent">
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Tanggal Mulai Bekerja</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ caregiver.start_working_date ? formatDate(caregiver.start_working_date) : '—' }}</p>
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
                  <template v-if="caregiver.description">
                    <p class="text-sm text-gray-800 dark:text-white/90 leading-relaxed">
                      {{ showFullDesc || caregiver.description.length <= 150
                          ? caregiver.description
                          : caregiver.description.slice(0, 150) + '...' }}
                    </p>
                    <button v-if="caregiver.description.length > 150"
                      @click="showFullDesc = !showFullDesc"
                      class="mt-1 text-xs text-brand-500 hover:text-brand-600 transition font-medium">
                      {{ showFullDesc ? 'Sembunyikan' : 'Baca selengkapnya' }}
                    </button>
                  </template>
                  <p v-else class="text-sm text-gray-400">—</p>
                </div>
              </div>
            </div>
          </div>

          <!-- ── SECTION 3 · Alamat ── -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Alamat</h5>
              <button @click="openEditAlamat"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Ubah
              </button>
            </div>
            <div class="p-5 bg-white dark:bg-transparent">
              <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                <!-- Alamat Rumah -->
                <div>
                  <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">Alamat Rumah</p>
                  <dl class="space-y-3">
                    <template v-if="caregiver.home_address">
                      <div><dd class="text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.home_address.street_address || '—' }}, {{ caregiver.home_address.sub_district || '—' }}, {{ caregiver.home_address.district || '—' }}, {{ caregiver.home_address.city || '—' }}, {{ caregiver.home_address.province || '—' }}, {{ caregiver.home_address.postal_code || '—' }}</dd></div>
                    </template>
                    <dd v-else class="text-sm text-gray-400">—</dd>
                  </dl>
                </div>

                <!-- Alamat Kerja -->
                <div>
                  <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">Alamat Kerja</p>
                  <dl class="space-y-3">
                    <template v-if="caregiver.work_address">
                      <div><dd class="text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.work_address.street_address || '—' }}, {{ caregiver.work_address.sub_district || '—' }}, {{ caregiver.work_address.district || '—' }}, {{ caregiver.work_address.city || '—' }}, {{ caregiver.work_address.province || '—' }}, {{ caregiver.work_address.postal_code || '—' }}</dd></div>
                    </template>
                    <dd v-else class="text-sm text-gray-400">—</dd>
                  </dl>
                </div>
              </div>
            </div>
          </div>

          <!-- ── SECTION 4 · Berkas Dokumen ── -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Berkas Dokumen</h5>
              <button @click="openEditBerkas"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                Ubah
              </button>
            </div>
            <div class="p-5 bg-white dark:bg-transparent space-y-5">
              <!-- Foto KTP -->
              <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-2">Foto KTP</p>
                <div v-if="caregiver.ktp" class="relative group w-fit cursor-pointer"
                  @click="previewPhoto = caregiver.ktp; previewPhotoType = 'ktp'">
                  <img
                    :src="caregiver.ktp"
                    alt="Foto KTP"
                    class="h-32 w-52 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  />
                  <div class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                    <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                  </div>
                </div>
                <p v-else class="text-sm text-gray-400">—</p>
              </div>
              <hr class="border-gray-100 dark:border-gray-800" />
              <!-- Dokumen Lainnya -->
              <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-3">Dokumen Lainnya</p>

                <div v-if="!caregiver.documents?.length" class="text-sm text-gray-400">—</div>

                <ul v-else class="space-y-2">
                  <li v-for="doc in caregiver.documents" :key="doc.id"
                    class="flex items-center gap-3 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/40 px-4 py-3">
                    <div class="shrink-0 flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 dark:bg-brand-500/10">
                      <svg class="h-4 w-4 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                      </svg>
                    </div>
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ doc.name || 'Dokumen' }}</p>
                      <p class="text-xs text-gray-400 mt-0.5">{{ doc.type || '-' }}</p>
                    </div>
                    <button type="button" @click="previewDoc = doc"
                      class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 text-blue-500 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 transition"
                      title="Lihat dokumen">
                      <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </button>
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <!-- ── SECTION 5 · Kata Sandi ── -->
          <div>
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Kata Sandi</h5>
              <button @click="showResetModal = true"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                Ubah
              </button>
            </div>
            <!-- <div class="px-5 py-4 bg-white dark:bg-transparent">
              <p class="text-sm text-gray-500 dark:text-gray-400">Atur ulang kata sandi akun caregiver ini.</p>
            </div> -->
          </div>

        </div><!-- end card utama -->

      </template>
    </div>

    <!-- ════ MODAL HAPUS ════ -->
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

    <!-- ════ MODAL UBAH STATUS ════ -->
    <Teleport to="body">
      <div v-if="showStatusModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeStatusModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col">
          <div class="px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Status Akun</h3>
                <!-- <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver?.name }}</p> -->
              </div>
              <button @click="closeStatusModal" class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/></svg>
              </button>
            </div>
          </div>
          <div class="px-6 py-5 space-y-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Silakan pilih status akun yang ingin diterapkan. Perubahan status akan memengaruhi akses pengguna ke sistem.</p>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status Akun <span class="text-red-500">*</span></label>
              <div class="relative">
                <select v-model="selectedStatus" :class="selectCls(false, true)">
                  <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </span>
              </div>
              <!-- <div class="mt-2 flex items-center gap-2">
                <span class="text-xs text-gray-400">Preview:</span>
                <span :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium', statusClass(selectedStatus)]">
                  <span :class="['h-1.5 w-1.5 rounded-full', statusDot(selectedStatus)]" />
                  {{ statusLabel(selectedStatus) }}
                </span>
              </div> -->
            </div>
            <div v-if="statusError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ statusError }}</div>
          </div>
          <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeStatusModal" :disabled="statusLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmStatus" :disabled="statusLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="statusLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                Menyimpan...
              </span>
              <span v-else>Simpan Perubahan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ════ MODAL UBAH INFORMASI PERSONAL ════ -->
    <Teleport to="body">
      <div v-if="showEditInfoModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditInfo" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Informasi Personal</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver?.name }}</p>
              </div>
              <button @click="closeEditInfo" class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/></svg>
              </button>
            </div>
          </div>
          <div class="overflow-y-auto flex-1 px-6 py-5 space-y-4">
            <!-- Foto Profil -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Profil</label>
              <div class="flex items-center gap-4">
                <div class="shrink-0">
                  <div v-if="photoPreview" class="relative w-11 h-11">
                    <img :src="photoPreview" alt="Preview" class="w-11 h-11 rounded-full object-cover ring-2 ring-brand-200 dark:ring-brand-500/30" />
                    <button type="button" @click="photoPreview = null; editInfoForm.photo = null"
                      class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition">
                      <svg width="8" height="8" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                    </button>
                  </div>
                  <div v-else class="w-11 h-11 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center ring-2 ring-gray-100 dark:ring-gray-700">
                    <svg class="h-5 w-5 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <input @change="onPhotoChange" type="file" accept="image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
                  <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 5MB</p>
                </div>
              </div>
            </div>
            <!-- Nama -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap <span class="text-red-500">*</span></label>
              <input v-model="editInfoForm.name" type="text" placeholder="Nama lengkap" maxlength="60" :class="inputCls(editInfoErrors.name)" />
              <p v-if="editInfoErrors.name" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.name }}</p>
            </div>
            <!-- Jenis Kelamin -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis Kelamin <span class="text-red-500">*</span></label>
              <div class="relative">
                <select v-model="editInfoForm.gender" :class="selectCls(editInfoErrors.gender, !!editInfoForm.gender)">
                  <option value="" disabled>Pilih jenis kelamin</option>
                  <option value="Laki-laki">Laki-laki</option>
                  <option value="Perempuan">Perempuan</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"><svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg></span>
              </div>
              <p v-if="editInfoErrors.gender" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.gender }}</p>
            </div>
            <!-- Tempat Lahir -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tempat Lahir <span class="text-red-500">*</span></label>
              <input v-model="editInfoForm.birth_place" type="text" placeholder="Kota kelahiran" maxlength="50" :class="inputCls(editInfoErrors.birth_place)" />
              <p v-if="editInfoErrors.birth_place" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.birth_place }}</p>
            </div>
            <!-- Tanggal Lahir -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tanggal Lahir <span class="text-red-500">*</span></label>
              <div class="relative">
                <flat-pickr v-model="editInfoForm.birth_date" :config="flatpickrConfig" placeholder="Pilih tanggal lahir" :class="inputCls(editInfoErrors.birth_date) + ' pr-11'" />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"><svg class="fill-current" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" /></svg></span>
              </div>
              <p v-if="editInfoErrors.birth_date" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.birth_date }}</p>
            </div>
            <!-- Email -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
              <input v-model="editInfoForm.email" type="email" placeholder="email@example.com" :class="inputCls(editInfoErrors.email)" />
              <p v-if="editInfoErrors.email" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.email }}</p>
            </div>
            <!-- No HP -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. Handphone <span class="text-red-500">*</span></label>
              <div class="flex">
                <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">+62</span>
                <input v-model="editInfoForm.phone" type="text" placeholder="8xxxxxxxxxx" maxlength="13"
                  :class="[editInfoErrors.phone ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                    'h-11 flex-1 rounded-r-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90']" />
              </div>
              <p v-if="editInfoErrors.phone" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.phone }}</p>
            </div>
            <!-- NIK -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">NIK <span class="text-red-500">*</span></label>
              <input v-model="editInfoForm.nik" type="text" placeholder="16 digit NIK" maxlength="16" :class="inputCls(editInfoErrors.nik)" />
              <p v-if="editInfoErrors.nik" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.nik }}</p>
            </div>
            <div v-if="editInfoError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editInfoError }}</div>
          </div>
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeEditInfo" :disabled="editInfoLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditInfo" :disabled="editInfoLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editInfoLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ════ MODAL UBAH TENTANG CAREGIVER ════ -->
    <Teleport to="body">
      <div v-if="showEditTentangModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditTentang" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Tentang Caregiver</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Profesi, wilayah, keahlian, deskripsi.</p>
              </div>
              <button @click="closeEditTentang" class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/></svg>
              </button>
            </div>
          </div>
          <div class="overflow-y-auto flex-1 px-6 py-5 space-y-4">
            <!-- Profesi -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Profesi <span class="text-red-500">*</span></label>
              <div class="relative">
                <select v-model="editTentangForm.profession" :class="selectCls(editTentangErrors.profession, !!editTentangForm.profession)">
                  <option value="" disabled>Pilih profesi</option>
                  <option v-for="p in profesiOptions" :key="p" :value="p">{{ p }}</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"><svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg></span>
              </div>
              <p v-if="editTentangErrors.profession" class="mt-1.5 text-xs text-error-500">{{ editTentangErrors.profession }}</p>
            </div>

            <!-- Wilayah -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Wilayah<span class="text-red-500">*</span>
              </label>

              <!-- Superadmin: bisa ubah wilayah -->
              <template v-if="isSuperAdmin">
                <div v-if="selectedRegion"
                  class="flex items-center gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-2.5 dark:border-brand-700 dark:bg-brand-500/10">
                  <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedRegion.name }}</p>
                    <p v-if="selectedRegion.kabupaten" class="text-xs text-gray-400 truncate">
                      {{ selectedRegion.kabupaten.name }}
                    </p>
                  </div>
                  <button type="button" @click="clearRegion"
                    class="shrink-0 text-gray-400 hover:text-error-500 transition-colors">
                    <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                    </svg>
                  </button>
                </div>

                <div v-else class="relative">
                  <input
                    v-model="regionSearch.keyword"
                    type="text"
                    placeholder="Ketik nama wilayah..."
                    @input="onRegionInput"
                    @focus="onRegionFocus"
                    @blur="() => setTimeout(() => regionSearch.showDropdown = false, 150)"
                    :class="inputCls(editTentangErrors.region_id) + ' pr-10'"
                  />
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                    <svg v-if="regionSearch.loading" class="animate-spin text-gray-400" width="18" height="18"
                      viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" clip-rule="evenodd"
                        d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/>
                    </svg>
                  </span>

                  <div
                    v-if="regionSearch.showDropdown && regionSearch.results.length > 0"
                    class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-52 overflow-y-auto"
                  >
                    <button
                      v-for="item in regionSearch.results"
                      :key="item.id"
                      type="button"
                      @mousedown.prevent="selectRegion(item)"
                      class="w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0"
                    >
                      <p class="text-sm text-gray-800 dark:text-white/90">{{ item.name }}</p>
                      <p v-if="item.kabupaten" class="text-xs text-gray-400 mt-0.5">{{ item.kabupaten.name }}</p>
                    </button>
                  </div>
                </div>
              </template>

              <!-- Admin biasa: readonly -->
              <div v-else
                class="flex items-center gap-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-gray-700 dark:bg-gray-800/50 cursor-not-allowed">
                <p class="flex-1 text-sm text-gray-500 dark:text-gray-400 truncate">
                  {{ selectedRegion?.name || caregiver?.region?.name || 'Wilayah tidak ditemukan' }}
                </p>
                <svg class="shrink-0 text-gray-300 dark:text-gray-600" width="16" height="16"
                  viewBox="0 0 24 24" fill="none">
                  <path d="M12 15v2m0 0v2m0-2h2m-2 0H10M9 11V7a3 3 0 016 0v4"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                  <rect x="5" y="11" width="14" height="10" rx="2"
                    stroke="currentColor" stroke-width="2"/>
                </svg>
              </div>

              <p v-if="editTentangErrors.region_id" class="mt-1.5 text-xs text-error-500">
                {{ editTentangErrors.region_id }}
              </p>
            </div>

            <!-- No. STR  -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. STR<span class="text-red-500">*</span></label>
              <!-- <div class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-800 px-4 py-2.5 text-sm text-gray-500 dark:text-gray-400 flex items-center"> -->
                <input v-model="editTentangForm.no_str" type="text" placeholder="Nomor STR" maxlength="16" :class="inputCls(editTentangErrors.no_str)" />
              <!-- </div> -->
              <!-- <p class="mt-1 text-xs text-gray-400">No. STR tidak dapat diubah.</p> -->
               <p v-if="editTentangErrors.no_str" class="mt-1.5 text-xs text-error-500">{{ editTentangErrors.no_str }}</p>
            </div>
            <!-- Tanggal Mulai Bekerja -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tanggal Mulai Bekerja <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <flat-pickr
                  v-model="editTentangForm.start_working_date"
                  :config="flatpickrConfig"
                  placeholder="Pilih tanggal mulai bekerja"
                  :class="inputCls(editTentangErrors.start_working_date) + ' pr-11'"
                />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" />
                  </svg>
                </span>
              </div>
              <p v-if="editTentangErrors.start_working_date" class="mt-1.5 text-xs text-error-500">
                {{ editTentangErrors.start_working_date }}
              </p>
            </div>
            <!-- Bidang Keahlian -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Bidang Keahlian<span class="text-red-500">*</span></label>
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
                  @focus="onKeahlianFocus" @blur="() => setTimeout(() => showKeahlianDropdown = false, 150)"
                  class="flex-1 min-w-[120px] bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none dark:text-white/90 dark:placeholder:text-white/30" />
              </div>
              <div v-if="showKeahlianDropdown && filteredKeahlian.length > 0"
                class="relative z-40 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto">
                <button v-for="k in filteredKeahlian" :key="k" type="button" @mousedown.prevent="addKeahlian(k)"
                  class="w-full px-4 py-2.5 text-left text-sm text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">{{ k }}</button>
              </div>
              <p v-if="editTentangErrors.bidang_keahlian" class="mt-1.5 text-xs text-error-500">{{ editTentangErrors.bidang_keahlian }}</p>
            </div>
            <!-- Deskripsi -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi<span class="text-red-500">*</span></label>
              <textarea v-model="editTentangForm.description" placeholder="Deskripsi singkat (opsional)" rows="3"
                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                <p v-if="editTentangErrors.description" class="mt-1.5 text-xs text-error-500">{{ editTentangErrors.description }}</p>
            </div>

            <div v-if="editTentangError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editTentangError }}</div>
          </div>
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeEditTentang" :disabled="editTentangLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditTentang" :disabled="editTentangLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editTentangLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ════ MODAL UBAH ALAMAT (Rumah + Kerja) ════ -->
    <Teleport to="body">
      <div v-if="showEditAlamatModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditAlamat" />
        <div class="relative z-10 mx-4 w-full max-w-2xl rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Alamat</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Alamat rumah dan alamat kerja</p>
              </div>
              <button @click="closeEditAlamat" class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/></svg>
              </button>
            </div>
          </div>
          <div class="overflow-y-auto flex-1 px-6 py-5 space-y-6">

            <!-- ── Alamat Rumah ── -->
          <div>
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200 mb-4">Alamat Rumah</h4>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

              <!-- Provinsi -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Provinsi <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="homeCodes.province" @change="onHomeProvinceSelect"
                    :disabled="homeLoadings.provinces"
                    :class="selectCls(editAlamatErrors.home_province, !!homeCodes.province)">
                    <option value="">{{ homeLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                    <option v-for="p in homeOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="homeLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.home_province" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.home_province }}</p>
              </div>

              <!-- Kab / Kota -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kab / Kota <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="homeCodes.city" @change="onHomeCitySelect"
                    :disabled="!homeCodes.province || homeLoadings.cities"
                    :class="selectCls(editAlamatErrors.home_city, !!homeCodes.city)">
                    <option value="">{{ homeLoadings.cities ? 'Memuat...' : !homeCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kab/Kota --' }}</option>
                    <option v-for="c in homeOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="homeLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.home_city" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.home_city }}</p>
              </div>

              <!-- Kecamatan -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kecamatan <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="homeCodes.district" @change="onHomeDistrictSelect"
                    :disabled="!homeCodes.city || homeLoadings.districts"
                    :class="selectCls(editAlamatErrors.home_district, !!homeCodes.district)">
                    <option value="">{{ homeLoadings.districts ? 'Memuat...' : !homeCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                    <option v-for="d in homeOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="homeLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.home_district" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.home_district }}</p>
              </div>

              <!-- Kelurahan / Desa -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kelurahan / Desa <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="editAlamatForm.home_sub_district" @change="onHomeVillageSelect"
                    :disabled="!homeCodes.district || homeLoadings.villages"
                    :class="selectCls(editAlamatErrors.home_sub_district, !!editAlamatForm.home_sub_district)">
                    <option value="">{{ homeLoadings.villages ? 'Memuat...' : !homeCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                    <option v-for="v in homeOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="homeLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.home_sub_district" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.home_sub_district }}</p>
              </div>

              <!-- Kode Pos -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kode Pos <span class="text-red-500">*</span>
                </label>
                <input v-model="editAlamatForm.home_postal_code" type="text" placeholder="Contoh: 68121"
                  maxlength="10" :class="inputCls(editAlamatErrors.home_postal_code)" />
                <p v-if="editAlamatErrors.home_postal_code" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.home_postal_code }}</p>
              </div>

                <!-- Jalan / Alamat Lengkap -->
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                    Jalan / Alamat Lengkap <span class="text-red-500">*</span>
                  </label>
                  <textarea v-model="editAlamatForm.home_street_address" maxlength="200"
                    placeholder="Contoh: Jl. Mawar No. 10 RT 01/RW 02" rows="2"
                    :class="['w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30',
                      editAlamatErrors.home_street_address
                        ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700']">
                  </textarea>
                  <p v-if="editAlamatErrors.home_street_address" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.home_street_address }}</p>
                </div>

            </div>
          </div>

            <hr class="border-gray-100 dark:border-gray-800" />

            <!-- ── Alamat Kerja ── -->
          <div>
            <div class="flex items-center justify-between mb-4">
              <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Alamat Kerja</h4>
              <label class="flex items-center gap-2 cursor-pointer select-none">
                <div class="relative">
                  <input type="checkbox" v-model="sameAsHome" class="sr-only peer" />
                  <div class="h-4 w-4 rounded border-2 border-gray-300 dark:border-gray-600 peer-checked:border-brand-500 peer-checked:bg-brand-500 transition-colors flex items-center justify-center">
                    <svg v-if="sameAsHome" class="text-white" width="10" height="10" viewBox="0 0 12 12" fill="none">
                      <path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </div>
                </div>
                <span class="text-xs text-gray-600 dark:text-gray-400">Sama dengan alamat rumah</span>
              </label>
            </div>

            <div :class="sameAsHome ? 'opacity-50 pointer-events-none' : ''"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 transition-opacity">

              <!-- Provinsi -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Provinsi <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="workCodes.province" @change="onWorkProvinceSelect"
                    :disabled="workLoadings.provinces"
                    :class="selectCls(editAlamatErrors.work_province, !!workCodes.province)">
                    <option value="">{{ workLoadings.provinces ? 'Memuat...' : '-- Pilih Provinsi --' }}</option>
                    <option v-for="p in workOptions.provinces" :key="p.code" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="workLoadings.provinces" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.work_province" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.work_province }}</p>
              </div>

              <!-- Kab / Kota -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kab / Kota <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="workCodes.city" @change="onWorkCitySelect"
                    :disabled="!workCodes.province || workLoadings.cities"
                    :class="selectCls(editAlamatErrors.work_city, !!workCodes.city)">
                    <option value="">{{ workLoadings.cities ? 'Memuat...' : !workCodes.province ? '-- Pilih provinsi dulu --' : '-- Pilih Kab/Kota --' }}</option>
                    <option v-for="c in workOptions.cities" :key="c.code" :value="c.code">{{ c.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="workLoadings.cities" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.work_city" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.work_city }}</p>
              </div>

              <!-- Kecamatan -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kecamatan <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="workCodes.district" @change="onWorkDistrictSelect"
                    :disabled="!workCodes.city || workLoadings.districts"
                    :class="selectCls(editAlamatErrors.work_district, !!workCodes.district)">
                    <option value="">{{ workLoadings.districts ? 'Memuat...' : !workCodes.city ? '-- Pilih kota dulu --' : '-- Pilih Kecamatan --' }}</option>
                    <option v-for="d in workOptions.districts" :key="d.code" :value="d.code">{{ d.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="workLoadings.districts" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.work_district" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.work_district }}</p>
              </div>

              <!-- Kelurahan / Desa -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kelurahan / Desa <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select :value="editAlamatForm.work_sub_district" @change="onWorkVillageSelect"
                    :disabled="!workCodes.district || workLoadings.villages"
                    :class="selectCls(editAlamatErrors.work_sub_district, !!editAlamatForm.work_sub_district)">
                    <option value="">{{ workLoadings.villages ? 'Memuat...' : !workCodes.district ? '-- Pilih kecamatan dulu --' : '-- Pilih Kelurahan/Desa --' }}</option>
                    <option v-for="v in workOptions.villages" :key="v.code" :value="v.name">{{ v.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg v-if="workLoadings.villages" class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    <svg v-else class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                  </span>
                </div>
                <p v-if="editAlamatErrors.work_sub_district" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.work_sub_district }}</p>
              </div>

              <!-- Kode Pos -->
              <div>
                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                  Kode Pos <span class="text-red-500">*</span>
                </label>
                <input v-model="editAlamatForm.work_postal_code" type="text" placeholder="Contoh: 68121"
                  maxlength="10" :class="inputCls(editAlamatErrors.work_postal_code)" />
                <p v-if="editAlamatErrors.work_postal_code" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.work_postal_code }}</p>
              </div>

              <!-- Jalan / Alamat Lengkap -->
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">
                    Jalan / Alamat Lengkap <span class="text-red-500">*</span>
                  </label>
                  <textarea v-model="editAlamatForm.work_street_address"
                    placeholder="Contoh: Jl. Mawar No. 10 RT 01/RW 02" rows="2" maxlength="200"
                    :class="['w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30',
                      editAlamatErrors.work_street_address
                        ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700']">
                  </textarea>
                  <p v-if="editAlamatErrors.work_street_address" class="mt-1 text-xs text-error-500">{{ editAlamatErrors.work_street_address }}</p>
                </div>

            </div>
          </div>

            <div v-if="editAlamatError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editAlamatError }}</div>
          </div>
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeEditAlamat" :disabled="editAlamatLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditAlamat" :disabled="editAlamatLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editAlamatLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ════ MODAL UBAH BERKAS DOKUMEN ════ -->
    <Teleport to="body">
      <div v-if="showEditBerkasModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditBerkas" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Berkas Dokumen</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Foto KTP dan dokumen lainnya.</p>
              </div>
              <button @click="closeEditBerkas" class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/></svg>
              </button>
            </div>
          </div>
          <div class="overflow-y-auto flex-1 px-6 py-5 space-y-5">
            <!-- Foto KTP -->
            <div>
              <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto KTP</label>
              <div class="flex flex-col items-center gap-3 mb-3">
                <div v-if="ktpPreview" class="relative group">
                  <img :src="ktpPreview" alt="Preview KTP" class="h-32 w-52 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
                  <a v-if="caregiver?.ktp && ktpPreview === caregiver?.ktp" :href="ktpPreview" target="_blank"
                    class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                    <span class="text-white text-xs font-medium">Lihat Penuh</span>
                  </a>
                </div>
                <div v-else class="h-32 w-52 rounded-lg bg-gray-100 dark:bg-gray-800 flex flex-col items-center justify-center gap-1 border border-dashed border-gray-300 dark:border-gray-700">
                  <svg class="h-8 w-8 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" /></svg>
                  <span class="text-xs text-gray-400">Belum ada foto KTP</span>
                </div>
              </div>
              <input @change="onKtpChange" type="file" accept="image/jpg,image/jpeg,image/png"
                class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
              <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 10MB</p>
              <p v-if="editBerkasErrors.ktp" class="mt-1.5 text-xs text-error-500">{{ editBerkasErrors.ktp }}</p>
            </div>
            <hr class="border-gray-100 dark:border-gray-800" />
            <!-- Dokumen Lainnya -->
            <div>
              <p class="text-sm font-medium text-gray-700 dark:text-gray-400 mb-3">Dokumen Lainnya</p>
              <DocumentUploader
                :caregiver-id="caregiver?.user_id"
                :initial-documents="caregiver?.documents || []"
              />
            </div>
            <div v-if="editBerkasError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ editBerkasError }}</div>
          </div>
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeEditBerkas" :disabled="editBerkasLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button type="button" @click="confirmEditBerkas" :disabled="editBerkasLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editBerkasLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ════ MODAL UBAH KATA SANDI ════ -->
    <Teleport to="body">
      <div v-if="showResetModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeResetModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Kata Sandi</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver?.name }}</p>
              </div>
              <button @click="closeResetModal" class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/></svg>
              </button>
            </div>
          </div>
          <div class="px-6 py-5 space-y-4">
            <div v-if="resetSuccess" class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400 text-center">
              Kata sandi berhasil diubah.
            </div>
            <template v-else>
              <!-- Password Baru -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kata Sandi Baru <span class="text-red-500">*</span></label>
                <div class="relative">
                  <input :type="showNewPassword ? 'text' : 'password'" v-model="newPassword" placeholder="Minimal 8 karakter"
                    @input="validateNewPassword" @blur="validateNewPassword"
                    :class="[resetErrors.password ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      'h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90']" />
                  <span @click="showNewPassword = !showNewPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                    <svg v-if="!showNewPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                    <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                  </span>
                </div>
                <p v-if="resetErrors.password" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password }}</p>
              </div>
              <!-- Konfirmasi Password -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Kata Sandi <span class="text-red-500">*</span></label>
                <div class="relative">
                  <input :type="showPasswordConfirm ? 'text' : 'password'" v-model="newPasswordConfirm" placeholder="Ulangi kata sandi"
                    @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                    :class="[resetErrors.password_confirmation ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      'h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90']" />
                  <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                    <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                    <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                  </span>
                </div>
                <p v-if="resetErrors.password_confirmation" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password_confirmation }}</p>
              </div>
              <div v-if="resetError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ resetError }}</div>
            </template>
          </div>
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeResetModal" :disabled="resetLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
            <button v-if="!resetSuccess" type="button" @click="confirmResetPassword" :disabled="resetLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="resetLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
              <span v-else>Simpan</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- View Document Modal -->
    <Teleport to="body">
      <div v-if="previewDoc" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/70" @click="previewDoc = null" />
        <div class="relative z-10 mx-4 w-full max-w-3xl rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-800 shrink-0">
            <div>
              <p class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ previewDoc.name || 'Dokumen' }}</p>
              <p class="text-xs text-gray-400 mt-0.5">{{ previewDoc.type || '-' }}</p>
            </div>
            <button @click="previewDoc = null"
              class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
              <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
              </svg>
            </button>
          </div>
          <div class="flex-1 overflow-auto p-4">
            <!-- Gambar -->
            <template v-if="previewDoc.url?.match(/\.(jpg|jpeg|png|gif|webp)$/i)">
              <div class="flex items-center justify-center p-4">
                <img :src="previewDoc.url" :alt="previewDoc.name"
                  style="max-height: 70vh; max-width: 100%; width: auto; height: auto;"
                  class="rounded-lg" />
              </div>
            </template>
            <!-- PDF -->
            <template v-else-if="previewDoc.url?.match(/\.pdf$/i)">
              <iframe :src="previewDoc.url + '#toolbar=0'"
                style="width: 100%; height: 70vh; border: none;"
                class="rounded-lg" />
            </template>
            <!-- Lainnya -->
            <template v-else>
              <div class="flex flex-col items-center justify-center py-12 gap-3">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gray-100 dark:bg-gray-800">
                  <svg class="h-8 w-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  </svg>
                </div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ previewDoc.name || 'Dokumen' }}</p>
                <a :href="previewDoc.url" target="_blank"
                  class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition">
                  <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                  </svg>
                  Buka di tab baru
                </a>
              </div>
            </template>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ════ MODAL PREVIEW FOTO PROFIL / KTP ════ -->
    <Teleport to="body">
      <div
        v-if="previewPhoto"
        class="fixed inset-0 z-[99999] flex items-center justify-center p-4"
      >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/80" @click="previewPhoto = null" />

        <!-- Content -->
        <div class="relative z-10 flex flex-col items-center gap-3 w-full"
          :class="previewPhotoType === 'ktp' ? 'max-w-lg' : 'max-w-sm'"
        >
          <!-- Tombol Close -->
          <div class="w-full flex justify-end">
            <button
              @click="previewPhoto = null"
              class="flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/25 transition"
            >
              <svg class="fill-current" width="14" height="14" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd"
                  d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465
                    7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347
                    17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955
                    16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439
                    17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987
                    10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289
                    6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845
                    12.0002L6.04289 16.5418Z"/>
              </svg>
            </button>
          </div>

          <!-- Foto Profil (bulat) -->
          <template v-if="previewPhotoType === 'profile'">
            <img
              :src="previewPhoto"
              :alt="caregiver?.name"
              class="w-64 h-64 rounded-full object-cover ring-4 ring-white/20 shadow-2xl"
            />
            <div class="text-center mt-1">
              <p class="text-white font-semibold text-base">{{ caregiver?.name }}</p>
              <span :class="['inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium mt-1.5', statusClass(caregiver?.status)]">
                <span :class="['h-1.5 w-1.5 rounded-full', statusDot(caregiver?.status)]" />
                {{ statusLabel(caregiver?.status) }}
              </span>
            </div>
          </template>

          <!-- Foto KTP (persegi) -->
          <template v-else-if="previewPhotoType === 'ktp'">
            <img
              :src="previewPhoto"
              alt="Foto KTP"
              class="object-contain shadow-2xl"
              style="max-height: 75vh; max-width: 90vw; width: auto; height: auto;"
            />
            <p class="text-white/70 text-xs">Foto KTP — {{ caregiver?.name }}</p>
          </template>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>