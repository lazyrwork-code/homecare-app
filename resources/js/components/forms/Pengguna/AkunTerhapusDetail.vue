<!-- AkunTerhapusDetail.vue -->
<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'

const route  = useRoute()
const router = useRouter()

const formatDate = (dateStr) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}


const user        = ref(null)
const pageLoading = ref(true)
const pageError   = ref('')

const isDeleted = computed(() => user.value?.status === 'deleted')

// ── Toggle status ─────────────────────────────────────────
const toggleLoading   = ref(false)
const toggleError     = ref('')
const showToggleModal = ref(false)
const selectedStatus  = ref('')

const statusOptions = [
  { value: 'active',    label: 'Aktif',     color: 'text-success-700 bg-success-50 dark:bg-success-500/15 dark:text-success-400' },
  { value: 'inactive',  label: 'Nonaktif',  color: 'text-error-700 bg-error-50 dark:bg-error-500/15 dark:text-error-400' },
  { value: 'suspended', label: 'Suspended', color: 'text-warning-700 bg-warning-50 dark:bg-warning-500/15 dark:text-warning-400' },
]

const currentStatusOption = (val) => statusOptions.find(s => s.value === val) || statusOptions[0]

const openToggleModal = () => {
  selectedStatus.value  = user.value.status || 'active'
  toggleError.value     = ''
  showToggleModal.value = true
}

const closeToggleModal = () => {
  if (toggleLoading.value) return
  showToggleModal.value = false
}

// ── Reset password modal ──────────────────────────────────
const showResetModal        = ref(false)
const resetLoading          = ref(false)
const resetError            = ref('')
const resetSuccess          = ref(false)
const newPassword           = ref('')
const newPasswordConfirm    = ref('')
const showNewPassword       = ref(false)
const showPasswordConfirm   = ref(false)
const resetErrors           = ref({})

// ── Edit Profile modal ────────────────────────────────────
const showEditProfileModal = ref(false)
const editProfileLoading   = ref(false)
const editProfileError     = ref('')
const editProfileErrors    = ref({})
const editProfileForm      = ref({
  name:        '',
  photo:       null,
  email:       '',
  phone:       '',
  gender:      '',
  birth_place: '',
  birth_date:  '',
})
const photoPreview = ref(null)

const maxBirthDate = (() => {
  const d = new Date()
  d.setFullYear(d.getFullYear() - 17)
  return d.toISOString().split('T')[0]
})()

const flatpickrConfig = {
  locale:     Indonesian,
  dateFormat: 'Y-m-d',
  maxDate:    'today',
}

onMounted(async () => {
  try {
    const res = await axios.get(`/admin/pengguna-terhapus/${route.params.id}`)
    user.value = res.data.data || res.data
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data pengguna.'
  } finally {
    pageLoading.value = false
  }
})

// ── Toggle Status ─────────────────────────────────────────
const confirmToggleStatus = async () => {
  toggleLoading.value = true
  toggleError.value   = ''
  try {
    const res = await axios.patch(`/admin/pengguna/${route.params.id}`, { status: selectedStatus.value })
    const updated = res.data.data || res.data
    user.value = { ...user.value, ...updated }
    showToggleModal.value = false
  } catch (err) {
    toggleError.value = err.response?.data?.message || 'Gagal mengubah status akun.'
  } finally {
    toggleLoading.value = false
  }
}

// ── Reset Password ────────────────────────────────────────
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
  if (!newPasswordConfirm.value)
    resetErrors.value.password_confirmation = 'Konfirmasi password wajib diisi.'
  else if (newPasswordConfirm.value !== newPassword.value)
    resetErrors.value.password_confirmation = 'Password tidak cocok.'
  else
    delete resetErrors.value.password_confirmation
}

const confirmResetPassword = async () => {
  validateNewPassword()
  validatePasswordConfirm()
  if (Object.keys(resetErrors.value).length > 0) return
  resetLoading.value = true
  resetError.value   = ''
  resetSuccess.value = false
  try {
    await axios.post(`/admin/pengguna/${route.params.id}/reset-password`, {
      password: newPassword.value,
    })
    resetSuccess.value = true
    newPassword.value        = ''
    newPasswordConfirm.value = ''
    setTimeout(() => {
      showResetModal.value = false
      resetSuccess.value   = false
    }, 2000)
  } catch (err) {
    resetError.value = err.response?.data?.message || 'Gagal mengubah kata sandi.'
  } finally {
    resetLoading.value = false
  }
}

const closeResetModal = () => {
  if (resetLoading.value) return
  showResetModal.value     = false
  resetSuccess.value       = false
  resetError.value         = ''
  newPassword.value        = ''
  newPasswordConfirm.value = ''
  resetErrors.value        = {}
  showNewPassword.value      = false
  showPasswordConfirm.value  = false
}

// ── Edit Profile ──────────────────────────────────────────
const openEditProfileModal = () => {
  const rawPhone     = user.value.phone || ''
  const phoneDisplay = rawPhone.startsWith('0') ? rawPhone.slice(1) : rawPhone

  editProfileForm.value = {
    name:        user.value.name        || '',
    photo:       null,
    email:       user.value.email       || '',
    phone:       phoneDisplay,
    gender:      user.value.gender      || '',
    birth_place: user.value.birth_place || '',
    birth_date:  user.value.birth_date  || '',
  }
  photoPreview.value      = user.value.profile_photo_url || null
  editProfileError.value  = ''
  editProfileErrors.value = {}
  showEditProfileModal.value = true
}

const onPhotoChange = (e) => {
  const file = e.target.files[0]
  if (!file) return
  editProfileForm.value.photo = file
  photoPreview.value = URL.createObjectURL(file)
}

const validateEditProfile = () => {
  editProfileErrors.value = {}

  if (!editProfileForm.value.name.trim())
    editProfileErrors.value.name = 'Nama wajib diisi.'

  if (!editProfileForm.value.email.trim())
    editProfileErrors.value.email = 'Email wajib diisi.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(editProfileForm.value.email))
    editProfileErrors.value.email = 'Format email tidak valid.'

  const p = editProfileForm.value.phone
  if (!p)
    editProfileErrors.value.phone = 'No. Handphone wajib diisi.'
  else if (!/^\d+$/.test(p))
    editProfileErrors.value.phone = 'Hanya angka.'
  else if (!p.startsWith('8'))
    editProfileErrors.value.phone = 'Nomor harus diawali angka 8.'
  else if (p.length < 9 || p.length > 13)
    editProfileErrors.value.phone = 'Nomor harus 9–13 digit (tanpa +62).'

  if (!editProfileForm.value.gender)
    editProfileErrors.value.gender = 'Jenis kelamin wajib dipilih.'

  if (!editProfileForm.value.birth_place.trim())
    editProfileErrors.value.birth_place = 'Tempat lahir wajib diisi.'

  if (!editProfileForm.value.birth_date) {
    editProfileErrors.value.birth_date = 'Tanggal lahir wajib diisi.'
  } else {
    const today = new Date()
    const birth = new Date(editProfileForm.value.birth_date)
    let age = today.getFullYear() - birth.getFullYear()
    const m = today.getMonth() - birth.getMonth()
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
    // if (age < 17) editProfileErrors.value.birth_date = 'Pengguna harus berusia minimal 17 tahun.'
  }
}

const confirmEditProfile = async () => {
  validateEditProfile()
  if (Object.keys(editProfileErrors.value).length > 0) return

  editProfileLoading.value = true
  editProfileError.value   = ''
  try {
    const fd = new FormData()
    fd.append('name',        editProfileForm.value.name.trim())
    fd.append('email',       editProfileForm.value.email.trim())
    fd.append('phone',       '0' + editProfileForm.value.phone)
    fd.append('gender',      editProfileForm.value.gender)
    fd.append('birth_place', editProfileForm.value.birth_place.trim())
    fd.append('birth_date',  editProfileForm.value.birth_date)
    if (editProfileForm.value.photo)
      fd.append('photo', editProfileForm.value.photo)

    const res = await axios.post(
      `/admin/pengguna/${route.params.id}?_method=PATCH`,
      fd,
      { headers: { 'Content-Type': 'multipart/form-data' } }
    )
    user.value = { ...user.value, ...(res.data.data || res.data) }
    showEditProfileModal.value = false
  } catch (err) {
    if (err.response?.status === 422)
      editProfileErrors.value = err.response.data.errors || {}
    else
      editProfileError.value = err.response?.data?.message || 'Gagal menyimpan perubahan.'
  } finally {
    editProfileLoading.value = false
  }
}

const closeEditProfileModal = () => {
  if (editProfileLoading.value) return
  showEditProfileModal.value = false
  photoPreview.value = null
}

const genderLabel = (val) => val === 'male' ? 'Laki-laki' : val === 'female' ? 'Perempuan' : '—'

// ── Restore ───────────────────────────────────────────────
const showRestoreModal  = ref(false)
const restoreLoading    = ref(false)
const restoreError      = ref('')

const confirmRestore = async () => {
  restoreLoading.value = true
  restoreError.value   = ''
  try {
    await axios.patch(`/admin/pengguna-terhapus/${route.params.id}/restore`)
    router.push('/akun-terhapus')
  } catch (err) {
    restoreError.value = err.response?.data?.message || 'Gagal memulihkan akun.'
  } finally {
    restoreLoading.value = false
  }
}

// ── Hard Delete ───────────────────────────────────────────
const showForceDeleteModal  = ref(false)
const forceDeleteLoading    = ref(false)
const forceDeleteError      = ref('')

const confirmForceDelete = async () => {
  forceDeleteLoading.value = true
  forceDeleteError.value   = ''
  try {
    await axios.delete(`/admin/pengguna-terhapus/${route.params.id}/force`)
    router.push('/akun-terhapus')
  } catch (err) {
    forceDeleteError.value = err.response?.data?.message || 'Gagal menghapus akun.'
  } finally {
    forceDeleteLoading.value = false
  }
}

</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Manajemen Profil"
      pageTitle="Manajemen Profil"
      currentPageTitle="Detail Pengguna"
      :breadcrumbs="[{ label: 'Akun Terhapus', to: '/akun-terhapus' }]"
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
        <button @click="router.push('/akun-terhapus')" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="user">

        <!-- Card Profil Pengguna -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">

          <!-- Card Header -->
          <div class="bg-white dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <button @click="router.push('/akun-terhapus')"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
                  title="Kembali">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>
                <h3 class="text-base font-semibold text-gray-700 dark:text-gray-200">Profil Pengguna</h3>
                <!-- Badge status dinamis -->
                <span
                  :class="[
                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                    user.status === 'active'    ? 'bg-blue-50 text-blue-700 dark:bg-success-500/15 dark:text-success-500'  : '',
                    user.status === 'inactive'  ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'          : '',
                    user.status === 'suspended' ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'  : '',
                    user.status === 'deleted'   ? 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400'  : '',
                  ]">
                  <span
                    :class="[
                      'h-1.5 w-1.5 rounded-full',
                      user.status === 'active'    ? 'bg-blue-500'  : '',
                      user.status === 'inactive'  ? 'bg-error-500'    : '',
                      user.status === 'suspended' ? 'bg-warning-500'  : '',
                      user.status === 'deleted'   ? 'bg-red-500'  : '',
                    ]" />
                  {{ user.status === 'active' ? 'Aktif' : user.status === 'inactive' ? 'Nonaktif' : user.status === 'suspended' ? 'Suspended' : 'Dihapus' }}
                </span>
              </div>
              <div class="flex items-center gap-2">
                <!-- Tombol Restore -->
                <button
                  @click="showRestoreModal = true"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-success-50 px-3 py-1.5 text-xs font-medium text-success-700 hover:bg-success-100 dark:bg-success-500/15 dark:text-success-400 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                  </svg>
                  Pulihkan Akun
                </button>

                <!-- Tombol Hard Delete -->
                <button
                  @click="showForceDeleteModal = true"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-100 dark:bg-red-500/15 dark:text-red-400 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                  Hapus Permanen
                </button>
              </div>
            </div>
          </div>

          <!-- Subseksi: Informasi Personal -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Informasi Personal</h5>
              <!-- <button @click="openEditProfileModal"
               :disabled="isDeleted"
               :class="isDeleted ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200 dark:hover:bg-gray-700'"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ubah
              </button> -->
            </div>
            <div class="p-5 bg-white dark:bg-transparent">
              <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 mb-5">
                <div class="shrink-0">
                  <img
                    :src="user.profile_photo_url || '/images/user/default.png'"
                    :alt="user.name"
                    class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                  />
                </div>
                <div class="flex-1 text-center sm:text-left">
                  <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ user.name }}</h2>
                </div>
              </div>
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Email</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ user.email || '—' }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">No. Handphone</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ user.phone || '—' }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Jenis Kelamin</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ user.gender }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Tempat, Tanggal Lahir</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">
                    {{ (user.birth_place && formatDate(user.birth_date))
                      ? `${user.birth_place}, ${formatDate(user.birth_date)}`
                      : (user.birth_place || formatDate(user.birth_date) || '—') }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Subseksi: Kata Sandi -->
          <div>
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 bg-white dark:border-gray-800 dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Kata Sandi</h5>
              <!-- <button 
                @click="showResetModal = true" 
                :class="isDeleted ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200 dark:hover:bg-gray-700'"
                :disabled="isDeleted"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                Ubah
              </button> -->
            </div>
            <!-- <div class="px-5 py-4 bg-white dark:bg-transparent">
              <p class="text-sm text-gray-500 dark:text-gray-400">Atur ulang kata sandi akun ini.</p>
            </div> -->
          </div>

        </div>

      </template>
    </div>

    <!-- ════════════════════════════════════════════════════
         Modal — Ubah Informasi Personal
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showEditProfileModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditProfileModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">

          <!-- Header -->
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Informasi Personal</h3>
                <!-- <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ user?.name }}</p> -->
              </div>
              <button @click="closeEditProfileModal"
                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
                </svg>
              </button>
            </div>
          </div>

          <!-- Body scroll -->
          <div class="overflow-y-auto flex-1 px-6 py-5 space-y-4">

            <!-- Nama -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Nama <span class="text-red-500">*</span>
              </label>
              <input v-model="editProfileForm.name" type="text" placeholder="Masukkan nama"
                @input="validateEditProfile" @blur="validateEditProfile"
                :class="editProfileErrors.name
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editProfileErrors.name" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.name) ? editProfileErrors.name[0] : editProfileErrors.name }}
              </p>
            </div>

            <!-- Email -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Email <span class="text-red-500">*</span>
              </label>
              <input v-model="editProfileForm.email" type="email" placeholder="contoh@email.com"
                @input="validateEditProfile" @blur="validateEditProfile"
                :class="editProfileErrors.email
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editProfileErrors.email" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.email) ? editProfileErrors.email[0] : editProfileErrors.email }}
              </p>
            </div>

            <!-- No. Handphone -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                No. Handphone <span class="text-red-500">*</span>
              </label>
              <div class="flex">
                <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                  +62
                </span>
                <input v-model="editProfileForm.phone" type="text" placeholder="8xxxxxxxxxx"
                  @input="validateEditProfile" @blur="validateEditProfile"
                  :class="editProfileErrors.phone
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 flex-1 rounded-r-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
              </div>
              <p v-if="editProfileErrors.phone" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.phone) ? editProfileErrors.phone[0] : editProfileErrors.phone }}
              </p>
            </div>

            <!-- Foto Profil -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Profil</label>
              <div class="flex items-center gap-4">
                <div class="shrink-0">
                  <div v-if="photoPreview" class="relative w-11 h-11">
                    <img :src="photoPreview" alt="Preview" class="w-11 h-11 rounded-full object-cover ring-2 ring-brand-200 dark:ring-brand-500/30" />
                    <button type="button" @click="photoPreview = null; editProfileForm.photo = null"
                      class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition">
                      <svg width="8" height="8" viewBox="0 0 20 20" fill="none">
                        <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                      </svg>
                    </button>
                  </div>
                  <div v-else class="w-11 h-11 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center ring-2 ring-gray-100 dark:ring-gray-700">
                    <svg class="h-5 w-5 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <input @change="onPhotoChange" type="file" accept="image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                  />
                  <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 2MB</p>
                </div>
              </div>
            </div>

            <!-- Jenis Kelamin -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Jenis Kelamin <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <select v-model="editProfileForm.gender" @change="validateEditProfile"
                  :class="[
                    editProfileErrors.gender
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                    editProfileForm.gender ? 'text-gray-800 dark:text-white/90' : 'text-gray-400',
                  ]"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900"
                >
                  <option value="" disabled>Pilih jenis kelamin</option>
                  <option value="Laki-laki"   class="text-gray-700 bg-white dark:text-gray-400">Laki-laki</option>
                  <option value="Perempuan" class="text-gray-700 bg-white dark:text-gray-400">Perempuan</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
              <p v-if="editProfileErrors.gender" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.gender) ? editProfileErrors.gender[0] : editProfileErrors.gender }}
              </p>
            </div>

            <!-- Tempat Lahir -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tempat Lahir <span class="text-red-500">*</span>
              </label>
              <input v-model="editProfileForm.birth_place" type="text" placeholder="Kota kelahiran"
                @input="validateEditProfile" @blur="validateEditProfile"
                :class="editProfileErrors.birth_place
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editProfileErrors.birth_place" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.birth_place) ? editProfileErrors.birth_place[0] : editProfileErrors.birth_place }}
              </p>
            </div>

            <!-- Tanggal Lahir -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tanggal Lahir <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <flat-pickr
                  v-model="editProfileForm.birth_date"
                  :config="flatpickrConfig"
                  placeholder="Pilih tanggal lahir"
                  @on-change="validateEditProfile"
                  :class="editProfileErrors.birth_date
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" />
                  </svg>
                </span>
              </div>
              <p v-if="editProfileErrors.birth_date" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.birth_date) ? editProfileErrors.birth_date[0] : editProfileErrors.birth_date }}
              </p>
            </div>

            <!-- Error umum -->
            <div v-if="editProfileError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ editProfileError }}
            </div>

          </div>

          <!-- Footer -->
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeEditProfileModal" :disabled="editProfileLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmEditProfile" :disabled="editProfileLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editProfileLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

    <!-- ════════════════════════════════════════════════════
         Modal — Ubah Kata Sandi
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showResetModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeResetModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">

          <!-- Header -->
          <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Kata Sandi</h3>
                <!-- <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ user?.name }}</p> -->
              </div>
              <button @click="closeResetModal"
                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
                </svg>
              </button>
            </div>
          </div>

          <div class="px-6 py-5 space-y-4">

            <div v-if="resetSuccess" class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400 text-center">
              Kata sandi berhasil diubah.
            </div>

            <template v-else>

              <!-- Kata Sandi Baru -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Kata Sandi Baru <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <input
                    :type="showNewPassword ? 'text' : 'password'"
                    v-model="newPassword"
                    placeholder="Minimal 8 karakter"
                    @input="validateNewPassword" @blur="validateNewPassword"
                    :class="resetErrors.password
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                  />
                  <span @click="showNewPassword = !showNewPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                    <svg v-if="!showNewPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" />
                    </svg>
                    <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" />
                    </svg>
                  </span>
                </div>
                <p v-if="resetErrors.password" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password }}</p>
              </div>

              <!-- Konfirmasi Kata Sandi -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <input
                    :type="showPasswordConfirm ? 'text' : 'password'"
                    v-model="newPasswordConfirm"
                    placeholder="Ulangi kata sandi"
                    @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                    :class="resetErrors.password_confirmation
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                  />
                  <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                    <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" />
                    </svg>
                    <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" />
                    </svg>
                  </span>
                </div>
                <p v-if="resetErrors.password_confirmation" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password_confirmation }}</p>
              </div>

              <!-- Error umum -->
              <div v-if="resetError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
                {{ resetError }}
              </div>

            </template>
          </div>

          <!-- Footer -->
          <div class="shrink-0 px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeResetModal" :disabled="resetLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button v-if="!resetSuccess" type="button" @click="confirmResetPassword" :disabled="resetLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="resetLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

    <!-- ════════════════════════════════════════════════════
         Modal — Ubah Status Akun
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showToggleModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeToggleModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col">

          <!-- Header -->
          <div class="px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Status Akun</h3>
                <!-- <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ user?.name }}</p> -->
              </div>
              <button @click="closeToggleModal"
                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
                </svg>
              </button>
            </div>
          </div>

          <!-- Body -->
          <div class="px-6 py-5 space-y-4">

            <p class="text-sm text-gray-500 dark:text-gray-400">
              Silakan pilih status akun yang ingin diterapkan. Perubahan status akan memengaruhi akses pengguna ke sistem.
            </p>

            <!-- Dropdown Status -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Status Akun <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <select
                  v-model="selectedStatus"
                  class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="active">Aktif</option>
                  <option value="inactive">Nonaktif</option>
                  <option value="suspended">Suspended</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
              <!-- Preview badge status yang dipilih -->
              <!-- <div class="mt-2 flex items-center gap-2">
                <span class="text-xs text-gray-400 dark:text-gray-500">Preview:</span>
                <span
                  :class="[
                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium',
                    selectedStatus === 'active'    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'  : '',
                    selectedStatus === 'inactive'  ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'          : '',
                    selectedStatus === 'suspended' ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'  : '',
                  ]">
                  <span
                    :class="[
                      'h-1.5 w-1.5 rounded-full',
                      selectedStatus === 'active'    ? 'bg-success-500'  : '',
                      selectedStatus === 'inactive'  ? 'bg-error-500'    : '',
                      selectedStatus === 'suspended' ? 'bg-warning-500'  : '',
                    ]" />
                  {{ selectedStatus === 'active' ? 'Aktif' : selectedStatus === 'inactive' ? 'Nonaktif' : 'Suspended' }}
                </span>
              </div> -->
            </div>

            <!-- Error -->
            <div v-if="toggleError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ toggleError }}
            </div>

          </div>

          <!-- Footer -->
          <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="closeToggleModal" :disabled="toggleLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmToggleStatus" :disabled="toggleLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="toggleLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Simpan Perubahan</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>
    
    <!-- Modal — Pulihkan Akun -->
    <Teleport to="body">
      <div v-if="showRestoreModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="showRestoreModal = false" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900">

          <div class="px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Pulihkan Akun</h3>
            <button @click="showRestoreModal = false"
              class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
              <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
              </svg>
            </button>
          </div>

          <div class="px-6 py-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">
              Akun <span class="font-medium text-gray-800 dark:text-white/90">{{ user?.name }}</span> akan dipulihkan dan dapat digunakan kembali.
            </p>
            <div v-if="restoreError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ restoreError }}
            </div>
          </div>

          <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="showRestoreModal = false" :disabled="restoreLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmRestore" :disabled="restoreLoading"
              class="flex-1 rounded-lg bg-success-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-success-600 disabled:opacity-50 transition">
              <span v-if="restoreLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Memulihkan...
              </span>
              <span v-else>Ya, Pulihkan</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

    <!-- Modal — Hapus Permanen -->
    <Teleport to="body">
      <div v-if="showForceDeleteModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="showForceDeleteModal = false" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900">

          <div class="px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
            <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Hapus Permanen</h3>
            <button @click="showForceDeleteModal = false"
              class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
              <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
              </svg>
            </button>
          </div>

          <div class="px-6 py-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">
              Akun <span class="font-medium text-gray-800 dark:text-white/90">{{ user?.name }}</span> akan dihapus secara permanen dan tidak dapat dipulihkan kembali.
            </p>
            <div v-if="forceDeleteError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ forceDeleteError }}
            </div>
          </div>

          <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800 flex gap-3">
            <button type="button" @click="showForceDeleteModal = false" :disabled="forceDeleteLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmForceDelete" :disabled="forceDeleteLoading"
              class="flex-1 rounded-lg bg-red-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-600 disabled:opacity-50 transition">
              <span v-if="forceDeleteLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus Permanen</span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>