<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'

const router = useRouter()

const currentPageTitle    = ref('Tambah Pengguna')
const loading             = ref(false)
const generalError        = ref('')
const errors              = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)
const showSuccessModal    = ref(false)
const photoPreview        = ref('')

const form = ref({
  name:                  '',
  email:                 '',
  phone:                 '',
  gender:                '',
  birth_place:           '',
  birth_date:            '',
  password:              '',
  password_confirmation: '',
  photo_profile:         null,
})

// ── File Handler ──────────────────────────────────────────
const handlePhotoProfileChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  validatePhotoProfile(event)
  if (!errors.value.photo_profile) {
    form.value.photo_profile = file
    photoPreview.value       = URL.createObjectURL(file)
  }
}

// ── Submit ────────────────────────────────────────────────
const handleSubmit = async () => {
  validateName()
  validateEmail()
  validatePhone()
  validateGender()
  validateBirthPlace()
  validateBirthDate()
  validatePassword()
  validatePasswordConfirm()
  if (Object.keys(errors.value).length > 0) return

  loading.value      = true
  generalError.value = ''

  try {
    const fd = new FormData()
    const phoneVal = '0' + form.value.phone
    fd.append('name',                  form.value.name)
    fd.append('email',                 form.value.email)
    fd.append('phone',                 phoneVal)
    fd.append('gender',                form.value.gender)
    fd.append('birth_place',           form.value.birth_place)
    fd.append('birth_date',            form.value.birth_date)
    fd.append('password',              form.value.password)
    fd.append('password_confirmation', form.value.password_confirmation)
    if (form.value.photo_profile)
      fd.append('photo_profile', form.value.photo_profile)

    const res = await axios.post('/admin/pengguna', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    const user_id = res.data.data?.id
    showSuccessModal.value = true
    setTimeout(() => {
      showSuccessModal.value = false
      router.push(user_id ? `/pengguna/${user_id}` : '/pengguna')
    }, 2000)
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    loading.value = false
  }
}

// ── Validasi ──────────────────────────────────────────────
const validateName = () => {
  const v = form.value.name.trim()
  if (!v)                errors.value.name = 'Nama wajib diisi.'
  else if (v.length < 3) errors.value.name = 'Minimal 3 karakter.'
  else if (v.length > 60) errors.value.name = 'Maks 60 karakter.'
  else                   delete errors.value.name
}

const validateEmail = () => {
  const v = form.value.email
  if (!v)                                            errors.value.email = 'Email wajib diisi.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v))  errors.value.email = 'Format email tidak valid.'
  else                                               delete errors.value.email
}

const validatePhone = () => {
  const v = form.value.phone
  if (!v)                          errors.value.phone = 'No. Telp wajib diisi.'
  else if (!/^\d+$/.test(v))       errors.value.phone = 'Hanya angka.'
  else if (!v.startsWith('8'))     errors.value.phone = 'Nomor harus diawali angka 8.'
  else if (v.length < 9 || v.length > 13) errors.value.phone = 'Nomor harus 9–13 digit (tanpa +62).'
  else                             delete errors.value.phone
}

const validateGender = () => {
  if (!form.value.gender) errors.value.gender = 'Jenis kelamin wajib dipilih.'
  else                    delete errors.value.gender
}

const validateBirthPlace = () => {
  const v = form.value.birth_place.trim()
  if (!v) errors.value.birth_place = 'Tempat lahir wajib diisi.'
  else    delete errors.value.birth_place
}

const validateBirthDate = () => {
  const v = form.value.birth_date
  if (!v) {
    errors.value.birth_date = 'Tanggal lahir wajib diisi.'
    return
  }
  const today = new Date()
  const birth = new Date(v)
  let age = today.getFullYear() - birth.getFullYear()
  const m = today.getMonth() - birth.getMonth()
  if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
  if (age < 17) errors.value.birth_date = 'Pengguna harus berusia minimal 17 tahun.'
  else          delete errors.value.birth_date
}

const validatePassword = () => {
  const v = form.value.password
  if (!v)                errors.value.password = 'Password wajib diisi.'
  else if (v.length < 8) errors.value.password = 'Password minimal 8 karakter.'
  else                   delete errors.value.password
  if (form.value.password_confirmation) validatePasswordConfirm()
}

const validatePasswordConfirm = () => {
  if (!form.value.password_confirmation)
    errors.value.password_confirmation = 'Wajib diisi.'
  else if (form.value.password_confirmation !== form.value.password)
    errors.value.password_confirmation = 'Password tidak cocok.'
  else
    delete errors.value.password_confirmation
}

const validatePhotoProfile = (event) => {
  const file = event.target.files[0]
  if (!file)                                                 errors.value.photo_profile = 'Foto profil wajib diupload.'
  else if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.photo_profile = 'Harus JPG atau PNG.'
  else if (file.size > 2 * 1024 * 1024)                     errors.value.photo_profile = 'Maks 2MB.'
  else                                                       delete errors.value.photo_profile
}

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
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      :pageTitle="currentPageTitle"
      :breadcrumbs="[{ label: 'Pengguna', to: '/pengguna' }]"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Tambah Pengguna">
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

              <!-- Baris 1: Nama & Email -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <!-- Nama -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Nama Lengkap <span class="text-red-500">*</span>
                  </label>
                  <input
                    v-model="form.name" type="text" placeholder="Nama lengkap"
                    @input="validateName" @blur="validateName"
                    :class="errors.name
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.name" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}
                  </p>
                </div>

                <!-- Email -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Email <span class="text-red-500">*</span>
                  </label>
                  <input
                    v-model="form.email" type="email" placeholder="email@example.com"
                    @input="validateEmail" @blur="validateEmail"
                    :class="errors.email
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.email" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.email) ? errors.email[0] : errors.email }}
                  </p>
                </div>

              </div>

              <!-- Baris 2: No. Telp & Jenis Kelamin -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <!-- No. Telp -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    No. Handphone <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400 pointer-events-none select-none">
                      +62
                    </span>
                    <input
                      v-model="form.phone" type="text" placeholder="8xxxxxxxxxx" maxlength="13"
                      @input="validatePhone" @blur="validatePhone"
                      :class="errors.phone
                        ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent pl-12 pr-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                  </div>
                  <p v-if="errors.phone" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.phone) ? errors.phone[0] : errors.phone }}
                  </p>
                </div>

                <!-- Jenis Kelamin -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Jenis Kelamin <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <select
                      v-model="form.gender" @change="validateGender"
                      :class="[
                        errors.gender
                          ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                          : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                        form.gender ? 'text-gray-800 dark:text-white/90' : 'text-gray-400',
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
                  <p v-if="errors.gender" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.gender) ? errors.gender[0] : errors.gender }}
                  </p>
                </div>

              </div>

              <!-- Baris 3: Tempat Lahir & Tanggal Lahir -->
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <!-- Tempat Lahir -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Tempat Lahir <span class="text-red-500">*</span>
                  </label>
                  <input
                    v-model="form.birth_place" type="text" placeholder="Kota kelahiran"
                    @input="validateBirthPlace" @blur="validateBirthPlace"
                    :class="errors.birth_place
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.birth_place" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.birth_place) ? errors.birth_place[0] : errors.birth_place }}
                  </p>
                </div>

                <!-- Tanggal Lahir -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Tanggal Lahir <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <flat-pickr
                      v-if="flatpickrConfig"
                      v-model="form.birth_date"
                      :config="flatpickrConfig"
                      placeholder="Pilih tanggal lahir"
                      @on-change="validateBirthDate"
                      :class="errors.birth_date
                        ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" />
                      </svg>
                    </span>
                  </div>
                  <p v-if="errors.birth_date" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.birth_date) ? errors.birth_date[0] : errors.birth_date }}
                  </p>
                </div>

              </div>

              <!-- Baris 4: Foto Profil -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Foto Profil
                </label>
                <div class="flex items-center gap-4">
                  <div class="shrink-0">
                    <div v-if="photoPreview" class="relative w-11 h-11">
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
                    <input
                      @change="handlePhotoProfileChange" type="file" accept="image/jpg,image/jpeg,image/png"
                      class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                    />
                    <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 2MB</p>
                    <p v-if="errors.photo_profile" class="mt-1 text-xs text-error-500">
                      {{ Array.isArray(errors.photo_profile) ? errors.photo_profile[0] : errors.photo_profile }}
                    </p>
                  </div>
                </div>
              </div>

            </div>
          </div>

          <!-- ══════════════════════════════════════════
               SUBSECTION 2 · Keamanan Akun
          ══════════════════════════════════════════ -->
          <div class="rounded-xl border border-gray-100 dark:border-gray-800 overflow-hidden mb-5">
            <div class="bg-gray-50 dark:bg-gray-800/50 px-5 py-3 border-b border-gray-100 dark:border-gray-800">
              <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-brand-100 dark:bg-brand-500/20 text-xs font-bold text-brand-600 dark:text-brand-400">2</span>
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Keamanan Akun</h4>
              </div>
            </div>
            <div class="p-5">
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <!-- Kata Sandi -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Kata Sandi <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password" placeholder="Min. 8 karakter"
                      @input="validatePassword" @blur="validatePassword"
                      :class="errors.password
                        ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                      <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.password) ? errors.password[0] : errors.password }}
                  </p>
                </div>

                <!-- Konfirmasi Kata Sandi -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <input
                      :type="showPasswordConfirm ? 'text' : 'password'"
                      v-model="form.password_confirmation" placeholder="Ulangi kata sandi"
                      @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                      :class="errors.password_confirmation
                        ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                        : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                      <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1.5 text-xs text-error-500">
                    {{ Array.isArray(errors.password_confirmation) ? errors.password_confirmation[0] : errors.password_confirmation }}
                  </p>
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
            <button type="button" @click="router.push('/pengguna')"
              class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="submit" :disabled="loading"
              class="inline-flex items-center gap-2 px-6 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition font-medium">
              <svg v-if="loading" class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
              </svg>
              {{ loading ? 'Menyimpan...' : 'Simpan Pengguna' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>

    <!-- Success Modal -->
    <Teleport to="body">
      <div v-if="showSuccessModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" />
        <div class="relative z-10 mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="flex flex-col items-center text-center gap-3">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/10">
              <svg class="h-7 w-7 text-success-500" viewBox="0 0 24 24" fill="none">
                <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </div>
            <div>
              <h4 class="text-base font-semibold text-gray-800 dark:text-white/90">Pengguna Berhasil Ditambahkan!</h4>
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Data pengguna telah berhasil disimpan.</p>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>