<template>
  <!-- Card -->
  <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">Kata Sandi</h4>
        <!-- <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
          Terakhir diubah: {{ lastChanged }}
        </p> -->
      </div>
      <button class="edit-button shrink-0" @click="openModal">
        <svg class="fill-current" width="18" height="18" viewBox="0 0 18 18">
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M15.0911 2.78206C14.2125 1.90338 12.7878 1.90338 11.9092 2.78206L4.57524 10.116C4.26682 10.4244 4.0547 10.8158 3.96468 11.2426L3.31231 14.3352C3.25997 14.5833 3.33653 14.841 3.51583 15.0203C3.69512 15.1996 3.95286 15.2761 4.20096 15.2238L7.29355 14.5714C7.72031 14.4814 8.11172 14.2693 8.42013 13.9609L15.7541 6.62695C16.6327 5.74827 16.6327 4.32365 15.7541 3.44497L15.0911 2.78206ZM12.9698 3.84272C13.2627 3.54982 13.7376 3.54982 14.0305 3.84272L14.6934 4.50563C14.9863 4.79852 14.9863 5.2734 14.6934 5.56629L14.044 6.21573L12.3204 4.49215L12.9698 3.84272ZM11.2597 5.55281L5.6359 11.1766C5.53309 11.2794 5.46238 11.4099 5.43238 11.5522L5.01758 13.5185L6.98394 13.1037C7.1262 13.0737 7.25666 13.003 7.35947 12.9002L12.9833 7.27639L11.2597 5.55281Z"/>
        </svg>
        Ubah
      </button>
    </div>
  </div>

  <!-- Modal Ganti Password -->
  <div v-if="showModal" class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 px-4">
    <div class="relative w-full max-w-[400px] rounded-3xl bg-white dark:bg-gray-900 flex flex-col max-h-[90vh]">

      <!-- Header (sticky) -->
      <div class="px-6 pt-6 pb-4 lg:px-8 lg:pt-8 shrink-0">
        <!-- Close -->
        <button @click="showModal = false"
          class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.07]">
          <svg class="fill-current" width="20" height="20" viewBox="0 0 24 24">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
          </svg>
        </button>

        <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">Ubah Kata Sandi</h4>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Masukkan kata sandi lama untuk membuat kata sandi baru.</p>
      </div>

      <!-- Scrollable Body -->
      <div class="overflow-y-auto px-6 pb-6 lg:px-8 lg:pb-8 flex-1">

        <!-- Success -->
        <div v-if="successMsg"
          class="mb-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-600 dark:bg-green-500/10 dark:text-green-400">
          {{ successMsg }}
        </div>

        <!-- General Error -->
        <div v-if="generalError"
          class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-400">
          {{ generalError }}
        </div>

        <form @submit.prevent="savePassword" class="space-y-4">

          <!-- Password Lama -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kata Sandi Lama<span class="text-red-500">*</span></label>
            <div class="relative">
              <input v-model="form.current_password"
                :type="show.current ? 'text' : 'password'"
                placeholder="Password lama"
                @blur="validate('current_password')"
                :class="errors.current_password ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 pr-10 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
              <button type="button" @click="show.current = !show.current"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <svg v-if="!show.current" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                </svg>
                <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
                  <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
              </button>
            </div>
            <p v-if="errors.current_password" class="mt-1 text-xs text-red-500">{{ errors.current_password }}</p>
          </div>

          <!-- Password Baru -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kata Sandi Baru<span class="text-red-500">*</span></label>
            <div class="relative">
              <input v-model="form.new_password"
                :type="show.new ? 'text' : 'password'"
                placeholder="Password baru (min. 8 karakter)"
                @blur="validate('new_password')"
                @input="validate('new_password')"
                :class="errors.new_password ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 pr-10 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
              <button type="button" @click="show.new = !show.new"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <svg v-if="!show.new" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                </svg>
                <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
                  <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
              </button>
            </div>
            <p v-if="errors.new_password" class="mt-1 text-xs text-red-500">{{ errors.new_password }}</p>
          </div>

          <!-- Konfirmasi Password -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Kata Sandi Baru<span class="text-red-500">*</span></label>
            <div class="relative">
              <input v-model="form.new_password_confirmation"
                :type="show.confirm ? 'text' : 'password'"
                placeholder="Ulangi password baru"
                @blur="validate('new_password_confirmation')"
                :class="errors.new_password_confirmation ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 pr-10 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
              <button type="button" @click="show.confirm = !show.confirm"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                <svg v-if="!show.confirm" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                </svg>
                <svg v-else width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24"/>
                  <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
              </button>
            </div>
            <p v-if="errors.new_password_confirmation" class="mt-1 text-xs text-red-500">{{ errors.new_password_confirmation }}</p>
          </div>

          <!-- Actions -->
          <div class="flex justify-end gap-3 pt-2">
            <button type="button" @click="showModal = false"
              class="px-4 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="submit" :disabled="loading"
              class="px-4 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition">
              {{ loading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'

const emit = defineEmits(['notify'])

const showModal    = ref(false)
const loading      = ref(false)
const generalError = ref('')
const successMsg   = ref('')
const errors       = ref({})

const user = ref(JSON.parse(localStorage.getItem('admin_user') || 'null'))

const lastChanged = computed(() => {
  if (!user.value?.password_changed_at) return 'Belum pernah diubah'
  return new Date(user.value.password_changed_at).toLocaleDateString('id-ID', {
    day: 'numeric', month: 'long', year: 'numeric'
  })
})

const show = ref({ current: false, new: false, confirm: false })

const form = ref({
  current_password:          '',
  new_password:              '',
  new_password_confirmation: '',
})

const openModal = () => {
  form.value         = { current_password: '', new_password: '', new_password_confirmation: '' }
  errors.value       = {}
  generalError.value = ''
  successMsg.value   = ''
  show.value         = { current: false, new: false, confirm: false }
  showModal.value    = true
}

const validate = (field) => {
  if (field === 'current_password') {
    if (!form.value.current_password) errors.value.current_password = 'Password lama wajib diisi.'
    else delete errors.value.current_password  
  }
  if (field === 'new_password') {
    const v = form.value.new_password
    if (!v) {
      errors.value.new_password = 'Password baru wajib diisi.'
    } else if (v.length < 8) {
      errors.value.new_password = 'Password minimal 8 karakter.'
    } else if (v.length > 20) {
      errors.value.new_password = 'Password maksimal 20 karakter.'
    } else if (!/[a-z]/.test(v)) {
      errors.value.new_password = 'Password harus mengandung huruf kecil.'
    } else if (!/[A-Z]/.test(v)) {
      errors.value.new_password = 'Password harus mengandung huruf kapital.'
    } else if (!/[0-9]/.test(v)) {
      errors.value.new_password = 'Password harus mengandung angka.'
    } else if (!/[^a-zA-Z0-9]/.test(v)) {
      errors.value.new_password = 'Password harus mengandung karakter khusus (contoh: !@#$%).'
    } else {
      delete errors.value.new_password
    }
  }
  if (field === 'new_password_confirmation') {
    if (form.value.new_password_confirmation !== form.value.new_password)
      errors.value.new_password_confirmation = 'Konfirmasi password tidak cocok.'
    else delete errors.value.new_password_confirmation
  }
}

const savePassword = async () => {
  validate('current_password')
  validate('new_password')
  validate('new_password_confirmation')
  if (Object.keys(errors.value).filter(k => errors.value[k]).length > 0) return

  loading.value      = true
  generalError.value = ''
  successMsg.value   = ''

  try {
    await axios.put(`/admin/admins/${user.value.id}/password`, {
      current_password:          form.value.current_password,
      new_password:              form.value.new_password,
      new_password_confirmation: form.value.new_password_confirmation,
    })

    const updated = { ...user.value, password_changed_at: new Date().toISOString() }
    localStorage.setItem('admin_user', JSON.stringify(updated))
    user.value = updated

    successMsg.value = 'Kata sandi berhasil diubah.'
    form.value = { current_password: '', new_password: '', new_password_confirmation: '' }

    // Emit ke UserProfile
    emit('notify', { type: 'success', message: 'Kata sandi berhasil diubah.' })

    setTimeout(() => { showModal.value = false }, 1200)

  } catch (err) {
  if (err.response?.status === 422) {
    const data = err.response.data
    if (data.errors) {
      errors.value = data.errors
    } else {
      generalError.value = data.message || 'Validasi gagal.'
    }
  } else {
    const msg = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    generalError.value = msg
    emit('notify', { type: 'error', message: msg })
  }
}
}
</script>