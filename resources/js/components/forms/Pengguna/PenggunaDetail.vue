<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route  = useRoute()
const router = useRouter()

const formatDate = (dateStr) => {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}

const currentPageTitle = ref('Detail Pengguna')
const user             = ref(null)
const pageLoading      = ref(true)
const pageError        = ref('')

// ── Delete modal ──────────────────────────────────────────
const showDeleteModal = ref(false)
const deleteLoading   = ref(false)
const deleteError     = ref('')

// ── Reset password modal ──────────────────────────────────
const showResetModal  = ref(false)
const resetLoading    = ref(false)
const resetError      = ref('')
const resetSuccess    = ref(false)
const newPassword     = ref('')
const showNewPassword = ref(false)
const resetErrors     = ref({})

// ── Edit Header modal (foto, nama, status) ────────────────
const showEditHeaderModal = ref(false)
const editHeaderLoading   = ref(false)
const editHeaderError     = ref('')
const editHeaderErrors    = ref({})
const editHeaderForm      = ref({ name: '', status: 'active', photo: null })
const photoPreview        = ref(null)

// ── Edit Info modal ───────────────────────────────────────
const showEditInfoModal = ref(false)
const editInfoLoading   = ref(false)
const editInfoError     = ref('')
const editInfoErrors    = ref({})
const editInfoForm      = ref({
  email:       '',
  phone:       '',
  gender:      '',
  birth_place: '',
  birth_date:  '',
})

// ─────────────────────────────────────────────────────────

const maxBirthDate = (() => {
  const d = new Date()
  d.setFullYear(d.getFullYear() - 17)
  return d.toISOString().split('T')[0]
})()

const flatpickrConfig = {
  locale:     Indonesian,
  dateFormat: 'Y-m-d',
  maxDate:    maxBirthDate,
}

onMounted(async () => {
  try {
    const res  = await axios.get(`/admin/pengguna/${route.params.id}`)
    user.value = res.data.data || res.data
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data pengguna.'
  } finally {
    pageLoading.value = false
  }
})

// ── Delete ────────────────────────────────────────────────
const confirmDelete = async () => {
  deleteLoading.value = true
  deleteError.value   = ''
  try {
    await axios.delete(`/admin/pengguna/${route.params.id}`)
    router.push('/pengguna')
  } catch (err) {
    deleteError.value = err.response?.data?.message || 'Gagal menghapus pengguna.'
  } finally {
    deleteLoading.value = false
  }
}

// ── Reset Password ────────────────────────────────────────
const validateNewPassword = () => {
  const v = newPassword.value
  if (!v)                resetErrors.value.password = 'Password wajib diisi.'
  else if (v.length < 8) resetErrors.value.password = 'Password minimal 8 karakter.'
  else                   delete resetErrors.value.password
}

const confirmResetPassword = async () => {
  validateNewPassword()
  if (Object.keys(resetErrors.value).length > 0) return
  resetLoading.value = true
  resetError.value   = ''
  resetSuccess.value = false
  try {
    await axios.post(`/admin/pengguna/${route.params.id}/reset-password`, {
      password: newPassword.value,
    })
    resetSuccess.value = true
    newPassword.value  = ''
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
  showResetModal.value = false
  resetSuccess.value   = false
  resetError.value     = ''
  newPassword.value    = ''
  resetErrors.value    = {}
}

// ── Edit Header ───────────────────────────────────────────
const openEditHeaderModal = () => {
  editHeaderForm.value = {
    name:   user.value.name   || '',
    status: user.value.status || 'active',
    photo:  null,
  }
  photoPreview.value        = user.value.profile_photo_url || null
  editHeaderError.value     = ''
  editHeaderErrors.value    = {}
  showEditHeaderModal.value = true
}

const onPhotoChange = (e) => {
  const file = e.target.files[0]
  if (!file) return
  editHeaderForm.value.photo = file
  photoPreview.value = URL.createObjectURL(file)
}

const validateEditHeader = () => {
  editHeaderErrors.value = {}
  if (!editHeaderForm.value.name.trim())
    editHeaderErrors.value.name = 'Nama wajib diisi.'
}

const confirmEditHeader = async () => {
  validateEditHeader()
  if (Object.keys(editHeaderErrors.value).length > 0) return
  editHeaderLoading.value = true
  editHeaderError.value   = ''
  try {
    const fd = new FormData()
    fd.append('name',   editHeaderForm.value.name.trim())
    fd.append('status', editHeaderForm.value.status)
    if (editHeaderForm.value.photo)
      fd.append('photo', editHeaderForm.value.photo)
    const res = await axios.post(`/admin/pengguna/${route.params.id}?_method=PATCH`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    user.value = { ...user.value, ...(res.data.data || res.data) }
    showEditHeaderModal.value = false
  } catch (err) {
    editHeaderError.value = err.response?.data?.message || 'Gagal menyimpan perubahan.'
  } finally {
    editHeaderLoading.value = false
  }
}

const closeEditHeaderModal = () => {
  if (editHeaderLoading.value) return
  showEditHeaderModal.value = false
  photoPreview.value = null
}

// ── Edit Info ─────────────────────────────────────────────
const openEditInfoModal = () => {
  const rawPhone = user.value.phone || ''
  const phoneDisplay = rawPhone.startsWith('0') ? rawPhone.slice(1) : rawPhone
  editInfoForm.value = {
    email:       user.value.email       || '',
    phone:       phoneDisplay,
    gender:      user.value.gender      || '',
    birth_place: user.value.birth_place || '',
    birth_date:  user.value.birth_date  || '',
  }
  editInfoError.value     = ''
  editInfoErrors.value    = {}
  showEditInfoModal.value = true
}

const validateEditInfo = () => {
  editInfoErrors.value = {}
  if (!editInfoForm.value.email.trim())
    editInfoErrors.value.email = 'Email wajib diisi.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(editInfoForm.value.email))
    editInfoErrors.value.email = 'Format email tidak valid.'

  const p = editInfoForm.value.phone
  if (!p)
    editInfoErrors.value.phone = 'No. Handphone wajib diisi.'
  else if (!/^\d+$/.test(p))
    editInfoErrors.value.phone = 'Hanya angka.'
  else if (!p.startsWith('8'))
    editInfoErrors.value.phone = 'Nomor harus diawali angka 8.'
  else if (p.length < 9 || p.length > 13)
    editInfoErrors.value.phone = 'Nomor harus 9–13 digit (tanpa +62).'

  if (!editInfoForm.value.gender)
    editInfoErrors.value.gender = 'Jenis kelamin wajib dipilih.'

  if (!editInfoForm.value.birth_place.trim())
    editInfoErrors.value.birth_place = 'Tempat lahir wajib diisi.'

  if (!editInfoForm.value.birth_date) {
    editInfoErrors.value.birth_date = 'Tanggal lahir wajib diisi.'
  } else {
    const today = new Date()
    const birth = new Date(editInfoForm.value.birth_date)
    let age = today.getFullYear() - birth.getFullYear()
    const m = today.getMonth() - birth.getMonth()
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
    if (age < 17) editInfoErrors.value.birth_date = 'Pengguna harus berusia minimal 17 tahun.'
  }
}

const confirmEditInfo = async () => {
  validateEditInfo()
  if (Object.keys(editInfoErrors.value).length > 0) return
  editInfoLoading.value = true
  editInfoError.value   = ''
  try {
    const res = await axios.patch(`/admin/pengguna/${route.params.id}`, {
      email:       editInfoForm.value.email.trim(),
      phone:       '0' + editInfoForm.value.phone,
      gender:      editInfoForm.value.gender,
      birth_place: editInfoForm.value.birth_place.trim(),
      birth_date:  editInfoForm.value.birth_date,
    })
    user.value = { ...user.value, ...(res.data.data || res.data) }
    showEditInfoModal.value = false
  } catch (err) {
    editInfoError.value = err.response?.data?.message || 'Gagal menyimpan perubahan.'
  } finally {
    editInfoLoading.value = false
  }
}

const closeEditInfoModal = () => {
  if (editInfoLoading.value) return
  showEditInfoModal.value = false
}

// ── Helper ────────────────────────────────────────────────
const genderLabel = (val) => val === 'male' ? 'Laki-laki' : val === 'female' ? 'Perempuan' : '—'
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
        <button @click="router.push('/pengguna')" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="user">

        <!-- ══════════════════════════════════════════
             SECTION 1 · Profil
        ══════════════════════════════════════════ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">1</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Profil</h4>
              </div>
              <div class="flex items-center gap-2">
                <button @click="openEditHeaderModal"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                  Ubah
                </button>
                <button @click="router.push('/pengguna')"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  Kembali
                </button>
                <button @click="showDeleteModal = true"
                  class="inline-flex items-center gap-1.5 rounded-lg bg-error-500 px-3 py-1.5 text-xs font-medium text-white hover:bg-error-600 transition">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                  Hapus
                </button>
              </div>
            </div>
          </div>
          <div class="p-5">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
              <div class="shrink-0">
                <img
                  :src="user.profile_photo_url || '/images/user/default.jpg'"
                  :alt="user.name"
                  class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                />
              </div>
              <div class="flex-1 text-center sm:text-left">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ user.name }}</h2>
                <div class="flex flex-wrap items-center gap-2 mt-3 justify-center sm:justify-start">
                  <span
                    :class="user.status === 'active'
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'"
                    class="inline-flex items-center rounded-full px-3 py-1 text-xs font-medium"
                  >
                    {{ user.status === 'active' ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ══════════════════════════════════════════
             SECTION 2 · Informasi Personal
        ══════════════════════════════════════════ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">2</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Informasi Personal</h4>
              </div>
              <button @click="openEditInfoModal"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ubah
              </button>
            </div>
          </div>
          <div class="p-5">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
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
                <p class="text-sm text-gray-800 dark:text-white/90">{{ genderLabel(user.gender) }}</p>
              </div>
              <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Tempat, Tanggal Lahir</p>
                <p class="text-sm text-gray-800 dark:text-white/90">
                  {{ (user.birth_place && formatDate(user.birth_date)) ? `${user.birth_place}, ${formatDate(user.birth_date)}` : (user.birth_place || formatDate(user.birth_date) || '—') }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- ══════════════════════════════════════════
             SECTION 3 · Kata Sandi
        ══════════════════════════════════════════ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">
          <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">3</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Kata Sandi</h4>
              </div>
              <button @click="showResetModal = true"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                Ubah
              </button>
            </div>
          </div>
          <div class="p-5">
            <p class="text-sm text-gray-500 dark:text-gray-400">Atur ulang kata sandi akun ini.</p>
          </div>
        </div>

      </template>
    </div>

    <!-- ════════════════════════════════════════════════════
         Modal — Hapus Pengguna
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="!deleteLoading && (showDeleteModal = false)" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Pengguna</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus akun
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ user?.name }}</span>?
              <br />Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>
          <div v-if="deleteError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteError }}
          </div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="showDeleteModal = false" :disabled="deleteLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmDelete" :disabled="deleteLoading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
              <span v-if="deleteLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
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
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Header modal -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-warning-100 dark:bg-warning-500/20">
                  <svg class="h-3.5 w-3.5 text-warning-600 dark:text-warning-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                  </svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Kata Sandi</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">untuk <span class="font-medium text-gray-700 dark:text-gray-300">{{ user?.name }}</span></p>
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
                <input
                  :type="showNewPassword ? 'text' : 'password'"
                  v-model="newPassword"
                  placeholder="Minimal 8 karakter"
                  @input="validateNewPassword"
                  @blur="validateNewPassword"
                  :class="resetErrors.password
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <span @click="showNewPassword = !showNewPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                  <svg v-if="!showNewPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                  <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                </span>
              </div>
              <p v-if="resetErrors.password" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password }}</p>
            </div>
            <div v-if="resetError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ resetError }}
            </div>
            <div class="mt-6 flex gap-3">
              <button type="button" @click="closeResetModal" :disabled="resetLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
                Batal
              </button>
              <button type="button" @click="confirmResetPassword" :disabled="resetLoading"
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
          </template>

        </div>
      </div>
    </Teleport>

    <!-- ════════════════════════════════════════════════════
         Modal — Ubah Profil (foto, nama, status)
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showEditHeaderModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditHeaderModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Header modal -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Profil</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Foto, nama, dan status akun.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Foto -->
          <div class="mb-5 flex flex-col items-center gap-3">
            <img
              :src="photoPreview || '/images/user/default.jpg'"
              alt="Foto Profil"
              class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
            />
            <label class="cursor-pointer inline-flex items-center gap-2 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
              </svg>
              Ganti Foto
              <input type="file" accept="image/*" class="hidden" @change="onPhotoChange" />
            </label>
          </div>

          <!-- Nama -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama</label>
            <input v-model="editHeaderForm.name" type="text" placeholder="Masukkan nama" @blur="validateEditHeader"
              :class="editHeaderErrors.name
                ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
            />
            <p v-if="editHeaderErrors.name" class="mt-1.5 text-xs text-error-500">{{ editHeaderErrors.name }}</p>
          </div>

          <!-- Status -->
          <div class="mb-2">
            <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-400">Status Akun</label>
            <div class="flex gap-3">
              <button type="button" @click="editHeaderForm.status = 'active'"
                :class="editHeaderForm.status === 'active'
                  ? 'bg-success-50 border-success-400 text-success-700 dark:bg-success-500/15 dark:border-success-500 dark:text-success-400'
                  : 'border-gray-300 text-gray-500 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800'"
                class="flex-1 flex items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-medium transition">
                <span :class="editHeaderForm.status === 'active' ? 'bg-success-500' : 'bg-gray-300 dark:bg-gray-600'" class="inline-block h-2 w-2 rounded-full" />
                Aktif
              </button>
              <button type="button" @click="editHeaderForm.status = 'inactive'"
                :class="editHeaderForm.status === 'inactive'
                  ? 'bg-warning-50 border-warning-400 text-warning-700 dark:bg-warning-500/15 dark:border-warning-500 dark:text-warning-400'
                  : 'border-gray-300 text-gray-500 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800'"
                class="flex-1 flex items-center justify-center gap-2 rounded-lg border px-4 py-2.5 text-sm font-medium transition">
                <span :class="editHeaderForm.status === 'inactive' ? 'bg-warning-500' : 'bg-gray-300 dark:bg-gray-600'" class="inline-block h-2 w-2 rounded-full" />
                Nonaktif
              </button>
            </div>
          </div>

          <div v-if="editHeaderError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ editHeaderError }}
          </div>

          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditHeaderModal" :disabled="editHeaderLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmEditHeader" :disabled="editHeaderLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editHeaderLoading" class="flex items-center justify-center gap-2">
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
         Modal — Ubah Informasi Personal
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showEditInfoModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditInfoModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">

          <!-- Header modal -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div>
                  <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Ubah Informasi Personal</h3>
                  <p class="text-xs text-gray-500 dark:text-gray-400">Email, no. handphone, jenis kelamin, dan tanggal lahir.</p>
                </div>
              </div>
            </div>
          </div>

          <!-- Email -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Email <span class="text-red-500">*</span>
            </label>
            <input
              v-model="editInfoForm.email" type="email" placeholder="email@example.com"
              @input="validateEditInfo" @blur="validateEditInfo"
              :class="editInfoErrors.email
                ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
            />
            <p v-if="editInfoErrors.email" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.email }}</p>
          </div>

          <!-- No. Handphone -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              No. Handphone <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400 pointer-events-none select-none">+62</span>
              <input
                v-model="editInfoForm.phone" type="text" placeholder="8xxxxxxxxxx" maxlength="13"
                @input="validateEditInfo" @blur="validateEditInfo"
                :class="editInfoErrors.phone
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent pl-12 pr-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
            </div>
            <p v-if="editInfoErrors.phone" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.phone }}</p>
          </div>

          <!-- Jenis Kelamin -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Jenis Kelamin <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <select
                v-model="editInfoForm.gender" @change="validateEditInfo"
                :class="[
                  editInfoErrors.gender
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                  editInfoForm.gender ? 'text-gray-800 dark:text-white/90' : 'text-gray-400',
                ]"
                class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900"
              >
                <option value="" disabled>Pilih jenis kelamin</option>
                <option value="male"   class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Laki-laki</option>
                <option value="female" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Perempuan</option>
              </select>
              <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                  <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </span>
            </div>
            <p v-if="editInfoErrors.gender" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.gender }}</p>
          </div>

          <!-- Tempat Lahir -->
          <div class="mb-4">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Tempat Lahir <span class="text-red-500">*</span>
            </label>
            <input
              v-model="editInfoForm.birth_place" type="text" placeholder="Kota kelahiran"
              @input="validateEditInfo" @blur="validateEditInfo"
              :class="editInfoErrors.birth_place
                ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
            />
            <p v-if="editInfoErrors.birth_place" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.birth_place }}</p>
          </div>

          <!-- Tanggal Lahir -->
          <div class="mb-2">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Tanggal Lahir <span class="text-red-500">*</span>
            </label>
            <div class="relative">
              <flat-pickr
                v-if="flatpickrConfig"
                v-model="editInfoForm.birth_date"
                :config="flatpickrConfig"
                placeholder="Pilih tanggal lahir"
                @on-change="validateEditInfo"
                :class="editInfoErrors.birth_date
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
            <p v-if="editInfoErrors.birth_date" class="mt-1.5 text-xs text-error-500">{{ editInfoErrors.birth_date }}</p>
          </div>

          <div v-if="editInfoError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ editInfoError }}
          </div>

          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeEditInfoModal" :disabled="editInfoLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmEditInfo" :disabled="editInfoLoading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
              <span v-if="editInfoLoading" class="flex items-center justify-center gap-2">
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

  </AdminLayout>
</template>