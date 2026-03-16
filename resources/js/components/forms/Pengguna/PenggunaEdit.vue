<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route  = useRoute()
const router = useRouter()

const currentPageTitle    = ref('Edit Pengguna')
const pageLoading         = ref(true)
const pageError           = ref('')
const submitLoading       = ref(false)
const generalError        = ref('')
const errors              = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)
const photoPreview        = ref('')
const currentPhotoUrl     = ref('')

const form = ref({
  name:                  '',
  email:                 '',
  phone:                 '',
  password:              '',
  password_confirmation: '',
  photo:                 null,
})

onMounted(async () => {
  try {
    const res  = await axios.get(`/admin/pengguna/${route.params.id}`)
    const data = res.data.data || res.data

    form.value.name  = data.name  || ''
    form.value.email = data.email || ''
    form.value.phone = data.phone || ''

    currentPhotoUrl.value = data.profile_photo_url || ''
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data pengguna.'
  } finally {
    pageLoading.value = false
  }
})

const handlePhotoChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  validatePhoto(file)
  if (!errors.value.photo) {
    form.value.photo   = file
    photoPreview.value = URL.createObjectURL(file)
  }
}

const handleSubmit = async () => {
  validateName()
  validatePhone()
  if (form.value.password) {
    validatePassword()
    validatePasswordConfirm()
  }
  if (Object.keys(errors.value).length > 0) return

  submitLoading.value = true
  generalError.value  = ''

  try {
    await axios.put(`/admin/pengguna/${route.params.id}`, {
      name:  form.value.name,
      phone: form.value.phone,
      ...(form.value.password && {
        password:              form.value.password,
        password_confirmation: form.value.password_confirmation,
      }),
    })

    if (form.value.photo) {
      const fd = new FormData()
      fd.append('photo', form.value.photo)
      await axios.post(`/admin/pengguna/${route.params.id}/photo`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    }

    router.push(`/pengguna/${route.params.id}`)
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    submitLoading.value = false
  }
}

const validateName = () => {
  const v = form.value.name
  if (!v)                             errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.name = 'Hanya huruf.'
  else if (v.length > 255)           errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}

const validatePhone = () => {
  const v = form.value.phone
  if (!v) { delete errors.value.phone; return }
  if (!/^\d+$/.test(v))   errors.value.phone = 'Hanya angka.'
  else if (v.length > 20) errors.value.phone = 'Maks 20 digit.'
  else delete errors.value.phone
}

const validatePassword = () => {
  const v = form.value.password
  if (!v) { delete errors.value.password; return }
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

const validatePhoto = (file) => {
  if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.photo = 'Harus JPG atau PNG.'
  else if (file.size > 2 * 1024 * 1024)                 errors.value.photo = 'Maks 2MB.'
  else delete errors.value.photo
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
        <button @click="router.push('/pengguna')" class="ml-2 underline">Kembali</button>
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
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ form.name || 'Nama Pengguna' }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ form.email }}</p>
                <p v-if="errors.photo" class="mt-2 text-xs text-error-500">
                  {{ Array.isArray(errors.photo) ? errors.photo[0] : errors.photo }}
                </p>
                <p v-else class="mt-2 text-xs text-gray-400">Hover foto untuk mengganti</p>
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
                <button type="button" @click="router.push(`/pengguna/${route.params.id}`)"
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

            <!-- Data Diri -->
            <ComponentCard title="Data Diri">
              <div class="space-y-4">

                <!-- Nama -->
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Nama Lengkap</label>
                  <input
                    v-model="form.name"
                    type="text"
                    placeholder="Nama lengkap"
                    @input="validateName"
                    @blur="validateName"
                    :class="errors.name
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.name" class="mt-1 text-xs text-error-500">
                    {{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}
                  </p>
                </div>

                <!-- No. Telp -->
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">No. Telepon</label>
                  <input
                    v-model="form.phone"
                    type="text"
                    placeholder="08xxxxxxxxxx"
                    maxlength="20"
                    @input="validatePhone"
                    @blur="validatePhone"
                    :class="errors.phone
                      ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                      : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.phone" class="mt-1 text-xs text-error-500">
                    {{ Array.isArray(errors.phone) ? errors.phone[0] : errors.phone }}
                  </p>
                </div>

              </div>
            </ComponentCard>

            <!-- Informasi Akun -->
            <ComponentCard title="Informasi Akun">
              <div class="space-y-4">

                <!-- Email (disabled) -->
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Email</label>
                  <input
                    v-model="form.email"
                    type="email"
                    disabled
                    class="h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500"
                  />
                  <p class="mt-1 text-xs text-gray-400">Email tidak dapat diubah</p>
                </div>

                <!-- Password Baru -->
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    Password Baru <span class="normal-case font-normal">(opsional)</span>
                  </label>
                  <div class="relative">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="Kosongkan jika tidak ingin mengubah"
                      @input="validatePassword"
                      @blur="validatePassword"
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
                  <p v-if="errors.password" class="mt-1 text-xs text-error-500">
                    {{ Array.isArray(errors.password) ? errors.password[0] : errors.password }}
                  </p>
                </div>

                <!-- Konfirmasi Password -->
                <div>
                  <label class="mb-1.5 block text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                    Konfirmasi Password <span class="normal-case font-normal">(opsional)</span>
                  </label>
                  <div class="relative">
                    <input
                      :type="showPasswordConfirm ? 'text' : 'password'"
                      v-model="form.password_confirmation"
                      placeholder="Ulangi password baru"
                      @input="validatePasswordConfirm"
                      @blur="validatePasswordConfirm"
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
                  <p v-if="errors.password_confirmation" class="mt-1 text-xs text-error-500">
                    {{ Array.isArray(errors.password_confirmation) ? errors.password_confirmation[0] : errors.password_confirmation }}
                  </p>
                </div>

              </div>
            </ComponentCard>

          </div>
        </form>
      </template>
    </div>
  </AdminLayout>
</template>