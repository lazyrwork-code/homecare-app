<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'

const route  = useRoute()
const router = useRouter()

const user        = ref(null)
const pageLoading = ref(true)
const pageError   = ref('')

const isDeleted = computed(() => user.value?.status === 'deleted')

// ── Reset password modal ──────────────────────────────────
const showResetModal  = ref(false)
const resetLoading    = ref(false)
const resetError      = ref('')
const resetSuccess    = ref(false)
const newPassword     = ref('')
const showNewPassword = ref(false)
const showNewPasswordConfirm = ref(false)
const newPasswordConfirm     = ref('')

const validateNewPasswordConfirm = () => {
  if (!newPasswordConfirm.value)
    resetErrors.value.password_confirmation = 'Wajib diisi.'
  else if (newPasswordConfirm.value !== newPassword.value)
    resetErrors.value.password_confirmation = 'Password tidak cocok.'
  else
    delete resetErrors.value.password_confirmation
}
const resetErrors     = ref({})

// ── Edit Profile modal ────────────────────────────────────
const showEditProfileModal = ref(false)
const editProfileLoading   = ref(false)
const editProfileError     = ref('')
const editProfileErrors    = ref({})
const editProfileForm      = ref({
  name: '', username: '', role: '', region_id: '', photo: null,
})
const photoPreview = ref(null)

// ── Toggle status ─────────────────────────────────────────
const toggleLoading = ref(false)
const showToggleModal = ref(false)

// ── Region autocomplete ───────────────────────────────────
const selectedRegion = ref(null)
const region = ref({
  keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null,
})

// ─────────────────────────────────────────────────────────

onMounted(async () => {
  try {
    const res  = await axios.get(`/admin/admins/${route.params.id}`)
    user.value = res.data.data || res.data
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data admin.'
  } finally {
    pageLoading.value = false
  }
})

// ── Toggle Status ─────────────────────────────────────────
const toggleStatus = async () => {
  toggleLoading.value = true
  try {
    const newStatus = user.value.status === 'active' ? 'inactive' : 'active'
    const res = await axios.patch(`/admin/admins/${route.params.id}`, { status: newStatus })
    user.value = { ...user.value, ...(res.data.data || res.data) }
  } catch (err) {
    // silent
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
}

const confirmToggleStatus = async () => {
  toggleLoading.value = true
  try {
    const newStatus = user.value.status === 'active' ? 'inactive' : 'active'
    const res = await axios.patch(`/admin/admins/${route.params.id}`, { status: newStatus })
    const updated = res.data.data || res.data

    // ← merge, tapi pertahankan region_name & region_id jika response tidak mengembalikannya
    user.value = {
      ...user.value,
      ...updated,
      region_id:   updated.region_id   ?? user.value.region_id,
      region_name: updated.region_name ?? user.value.region_name,
    }
    showToggleModal.value = false
  } catch (err) {
    // silent
  } finally {
    toggleLoading.value = false
  }
}

const confirmResetPassword = async () => {
  validateNewPassword()
  validateNewPasswordConfirm()
  if (Object.keys(resetErrors.value).length > 0) return
  resetLoading.value = true
  resetError.value   = ''
  resetSuccess.value = false
  try {
    await axios.post(`/admin/admins/${route.params.id}/reset-password`, {
      password: newPassword.value,
    })
    resetSuccess.value       = true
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
}

// ── Edit Profile ──────────────────────────────────────────
const openEditProfileModal = () => {
  editProfileForm.value = {
    name:      user.value.name      || '',
    username:  user.value.username  || '',
    role:      user.value.role      || '',
    region_id: user.value.region_id || '',
    photo:     null,
  }
  selectedRegion.value = user.value.region_id
    ? { id: user.value.region_id, name: user.value.region_name }
    : null
  photoPreview.value        = user.value.profile_photo_url || null
  region.value.keyword      = ''
  region.value.results      = []
  region.value.showDropdown = false
  editProfileError.value    = ''
  editProfileErrors.value   = {}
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
  if (!editProfileForm.value.username.trim())
    editProfileErrors.value.username = 'Username wajib diisi.'
  if (!editProfileForm.value.role.trim())
    editProfileErrors.value.role = 'Jabatan wajib diisi.'
}

const confirmEditProfile = async () => {
  validateEditProfile()
  if (Object.keys(editProfileErrors.value).length > 0) return
  editProfileLoading.value = true
  editProfileError.value   = ''
  try {
    const fd = new FormData()
    fd.append('name',     editProfileForm.value.name.trim())
    fd.append('username', editProfileForm.value.username.trim())
    fd.append('role',     editProfileForm.value.role.trim())
    if (editProfileForm.value.region_id)
      fd.append('region_id', editProfileForm.value.region_id)
    if (editProfileForm.value.photo)
      fd.append('photo', editProfileForm.value.photo)
    const res = await axios.post(`/admin/admins/${route.params.id}?_method=PATCH`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    user.value = { ...user.value, ...(res.data.data || res.data) }
    showEditProfileModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editProfileErrors.value = err.response.data.errors || {}
    else editProfileError.value = err.response?.data?.message || 'Gagal menyimpan perubahan.'
  } finally {
    editProfileLoading.value = false
  }
}

const closeEditProfileModal = () => {
  if (editProfileLoading.value) return
  showEditProfileModal.value = false
  photoPreview.value = null
}

// ── Region autocomplete ───────────────────────────────────
const onRegionFocus = async () => {
  region.value.showDropdown = true
  if (region.value.results.length === 0 && region.value.keyword.length === 0) {
    await searchRegion()
  }
}

const onRegionInput = () => {
  region.value.showDropdown        = true
  selectedRegion.value             = null
  editProfileForm.value.region_id  = ''
  clearTimeout(region.value.debounceTimer)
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
    region.value.results = (res.data.data || []).filter(item => item && item.id)
  } catch {
    region.value.results = []
  } finally {
    region.value.loading = false
  }
}

const selectRegion = (item) => {
  selectedRegion.value            = item
  editProfileForm.value.region_id = item.id
  region.value.showDropdown       = false
  region.value.keyword            = ''
  delete editProfileErrors.value.region_id
}

const clearRegion = () => {
  selectedRegion.value            = null
  editProfileForm.value.region_id = ''
  region.value.keyword            = ''
  region.value.results            = []
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Manajemen Profil"
      pageTitle="Manajemen Profil"
      currentPageTitle="Detail Admin"
      :breadcrumbs="[
        { label: 'Admin', to: '/admins' },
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
        <button @click="router.push('/admins')" class="ml-2 underline">Kembali</button>
      </div>

      <template v-else-if="user">

        <!-- ══════════════════════════════════════════
             Card Profil Admin
        ══════════════════════════════════════════ -->
        <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden">

          <!-- Card Header -->
          <div class="bg-white dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between">
              <!-- Kiri: tombol back + judul -->
              <div class="flex items-center gap-2">
                <button @click="router.push('/admins')"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-300 text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
                  title="Kembali">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                  </svg>
                </button>
                <h3 class="text-base font-semibold text-gray-700 dark:text-gray-200">Profil Admin</h3>
                <span
                  :class="{
                  'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500': user.status === 'active',
                  'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400': user.status === 'inactive',
                  'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400': user.status === 'deleted',
                }"
                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium">
                  <span
                    :class="user.status === 'active' ? 'bg-success-500' : 'bg-warning-500'"
                    class="h-1.5 w-1.5 rounded-full" />
                  {{ user.status === 'active' ? 'Aktif' : user.status === 'deleted' ? 'Dihapus' : 'Nonaktif' }}
                </span>
              </div>
              <!-- Kanan: badge status + tombol toggle -->
              <div class="flex items-center gap-2">
                <button
                  @click="!isDeleted && (showToggleModal = true)"
                  :class="[
                    isDeleted
                      ? 'opacity-40 cursor-not-allowed'
                      : user?.status === 'active'
                        ? 'bg-error-500 hover:bg-error-600'
                        : 'bg-success-500 hover:bg-success-600'
                  ]"
                  class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-white transition">
                  {{ user?.status === 'active' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </button>
              </div>
            </div>
          </div>

          <!-- ── Subseksi: Informasi Personal ── -->
          <div class="border-b border-gray-100 dark:border-gray-800">
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 dark:border-gray-800 bg-white dark:bg-transparent">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Informasi Personal</h5>
              <button @click="openEditProfileModal"
                :disabled="isDeleted"
                :class="isDeleted ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200 dark:hover:bg-gray-700'"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Ubah
              </button>
            </div>
            <div class="p-5 bg-white dark:bg-transparent">
              <!-- Foto, Nama, Username -->
              <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 mb-5">
                <div class="shrink-0">
                  <img
                    :src="user.profile_photo_url || '/images/user/default.jpg'"
                    :alt="user.name"
                    class="w-20 h-20 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                  />
                </div>
                <div class="flex-1 text-center sm:text-left">
                  <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ user.name }}</h2>
                  <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ user.username }}</p>
                </div>
              </div>
              <!-- Jabatan, Wilayah -->
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Jabatan</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ user.role || '—' }}</p>
                </div>
                <div>
                  <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 mb-1">Wilayah Kerja</p>
                  <p class="text-sm text-gray-800 dark:text-white/90">{{ user.region_name || '—' }}</p>
                </div>
              </div>
            </div>
          </div>

          <!-- ── Subseksi: Kata Sandi ── -->
          <div>
            <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 bg-white dark:border-gray-800">
              <h5 class="text-base font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Kata Sandi</h5>
              <button @click="showResetModal = true"
                :disabled="isDeleted"
                :class="isDeleted ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200 dark:hover:bg-gray-700'"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                Ubah
              </button>
            </div>
            <!-- <div class="px-5 py-4 bg-white dark:bg-transparent">
              <p class="text-sm text-gray-500 dark:text-gray-400">Atur ulang kata sandi akun ini.</p>
            </div> -->
          </div>

        </div>

      </template>
    </div>

    <!-- ════════════════════════════════════════════════════
         Modal — Ubah Profil
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showEditProfileModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditProfileModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">
      
          <!-- Header -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-4 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20">
                  <svg class="h-3.5 w-3.5 text-brand-600 dark:text-brand-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                  </svg>
                </div>
                <div>
                  <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Informasi Personal</h3>
                  <!-- <p class="text-xs text-gray-500 dark:text-gray-400">Nama, username, jabatan, wilayah, dan foto.</p> -->
                </div>
              </div>
            </div>
          </div>

          <div class="overflow-y-auto flex-1 px-6 pb-6">
            <!-- Nama -->
            <div class="mb-4">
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

            <!-- Username -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Username <span class="text-red-500">*</span>
              </label>
              <input v-model="editProfileForm.username" type="text" placeholder="Masukkan username"
                @input="validateEditProfile" @blur="validateEditProfile"
                :class="editProfileErrors.username
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editProfileErrors.username" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.username) ? editProfileErrors.username[0] : editProfileErrors.username }}
              </p>
            </div>

            <!-- Jabatan -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Jabatan <span class="text-red-500">*</span>
              </label>
              <input v-model="editProfileForm.role" type="text" placeholder="Jabatan" maxlength="50"
                @input="validateEditProfile" @blur="validateEditProfile"
                :class="editProfileErrors.role
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editProfileErrors.role" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editProfileErrors.role) ? editProfileErrors.role[0] : editProfileErrors.role }}
              </p>
            </div>

            <!-- Wilayah Kerja -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Wilayah Kerja</label>

              <!-- Sudah dipilih -->
              <div v-if="selectedRegion"
                class="flex items-center gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-2.5 dark:border-brand-700 dark:bg-brand-500/10">
                <p class="flex-1 text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedRegion.name }}</p>
                <button type="button" @click="clearRegion" class="shrink-0 text-gray-400 hover:text-error-500 transition-colors">
                  <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                    <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                </button>
              </div>

              <!-- Input search -->
              <div v-else class="relative">
                <input
                  v-model="region.keyword" type="text" placeholder="Ketik nama wilayah..."
                  @input="onRegionInput" @focus="onRegionFocus" @blur="onRegionBlur"
                  class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                  <svg v-if="region.loading" class="animate-spin h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z" />
                  </svg>
                </span>
                <div
                  v-if="region.showDropdown && (region.results.length > 0 || !region.loading)"
                  class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto">
                  <template v-if="region.results.length > 0">
                    <button
                      v-for="item in region.results" :key="item.id" type="button"
                      @mousedown.prevent="selectRegion(item)"
                      class="w-full px-4 py-2.5 text-left text-sm text-gray-800 hover:bg-gray-50 dark:text-white/90 dark:hover:bg-gray-800 transition border-b border-gray-100 dark:border-gray-800 last:border-0">
                      {{ item.name }}
                    </button>
                  </template>
                  <div v-else-if="!region.loading" class="px-4 py-3 text-sm text-gray-400 text-center">
                    Wilayah tidak ditemukan
                  </div>
                </div>
              </div>
              <p v-if="editProfileErrors.region_id" class="mt-1.5 text-xs text-error-500">{{ editProfileErrors.region_id }}</p>
            </div>

            <!-- Foto Profil -->
            <div class="mb-5">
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
                  <input
                    @change="onPhotoChange" type="file" accept="image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                  />
                  <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 2MB</p>
                </div>
              </div>
            </div>

            <div v-if="editProfileError" class="mb-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ editProfileError }}
            </div>

            <div class="flex gap-3">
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
      </div>
    </Teleport>

    <!-- ════════════════════════════════════════════════════
         Modal — Ubah Kata Sandi
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showResetModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeResetModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Header -->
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
                  <!-- <p class="text-xs text-gray-500 dark:text-gray-400">untuk <span class="font-medium text-gray-700 dark:text-gray-300">{{ user?.name }}</span></p> -->
                </div>
              </div>
            </div>
          </div>

          <div v-if="resetSuccess" class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400 text-center">
            Kata sandi berhasil diubah.
          </div>

          <template v-else>
            <!-- Kata Sandi Baru -->
            <div class="mb-4">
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

            <!-- Konfirmasi Kata Sandi -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Kata Sandi</label>
              <div class="relative">
                <input
                  :type="showNewPasswordConfirm ? 'text' : 'password'"
                  v-model="newPasswordConfirm"
                  placeholder="Ulangi kata sandi"
                  @input="validateNewPasswordConfirm"
                  @blur="validateNewPasswordConfirm"
                  :class="resetErrors.password_confirmation
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <span @click="showNewPasswordConfirm = !showNewPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                  <svg v-if="!showNewPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                  <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                </span>
              </div>
              <p v-if="resetErrors.password_confirmation" class="mt-1.5 text-xs text-error-500">{{ resetErrors.password_confirmation }}</p>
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
          Modal — Konfirmasi Aktifkan / Nonaktifkan Akun
    ═════════════════════════════════════════════════════ -->
    <Teleport to="body">
      <div v-if="showToggleModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="!toggleLoading && (showToggleModal = false)" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Icon -->
          <div class="mb-4 flex items-center justify-center">
            <div
              :class="user?.status === 'active'
                ? 'bg-error-50 dark:bg-error-500/10'
                : 'bg-success-50 dark:bg-success-500/10'"
              class="flex h-14 w-14 items-center justify-center rounded-full">
              <!-- Icon nonaktifkan -->
              <svg v-if="user?.status === 'active'" class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
              </svg>
              <!-- Icon aktifkan -->
              <svg v-else class="h-7 w-7 text-success-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>

          <!-- Teks -->
          <div class="text-center">
            <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
              {{ user?.status === 'active' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
            </h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              <template v-if="user?.status === 'active'">
                Apakah Anda yakin ingin menonaktifkan akun
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ user?.name }}</span>?
                Pengguna tidak akan dapat mengakses sistem selama akun dinonaktifkan.
              </template>
              <template v-else>
                Apakah Anda yakin ingin mengaktifkan akun
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ user?.name }}</span>?
                Pengguna akan dapat kembali mengakses sistem.
              </template>
            </p>
          </div>

          <!-- Tombol -->
          <div class="mt-6 flex gap-3">
            <button type="button" @click="showToggleModal = false" :disabled="toggleLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button type="button" @click="confirmToggleStatus" :disabled="toggleLoading"
              :class="user?.status === 'active'
                ? 'bg-error-500 hover:bg-error-600'
                : 'bg-success-500 hover:bg-success-600'"
              class="flex-1 rounded-lg px-4 py-2.5 text-sm font-medium text-white disabled:opacity-50 transition">
              <span v-if="toggleLoading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Memproses...
              </span>
              <span v-else>
                {{ user?.status === 'active' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
              </span>
            </button>
          </div>

        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>