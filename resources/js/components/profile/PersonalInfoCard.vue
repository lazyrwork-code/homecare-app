<template>
  <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
      <div>
        <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90 lg:mb-6">
          Personal Information
        </h4>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-7 2xl:gap-x-32">
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Nama Lengkap</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.name || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Username</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.username || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Email</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.email || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">No. Telepon</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.phone || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Tempat Lahir</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.birth_place || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Tanggal Lahir</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.birth_date || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Jenis Kelamin</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">
              {{ user?.gender === 'male' ? 'Laki-laki' : user?.gender === 'female' ? 'Perempuan' : '-' }}
            </p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Role</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.role || '-' }}</p>
          </div>
        </div>
      </div>

      <button class="edit-button" @click="openModal">
        <svg class="fill-current" width="18" height="18" viewBox="0 0 18 18" fill="none">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M15.0911 2.78206C14.2125 1.90338 12.7878 1.90338 11.9092 2.78206L4.57524 10.116C4.26682 10.4244 4.0547 10.8158 3.96468 11.2426L3.31231 14.3352C3.25997 14.5833 3.33653 14.841 3.51583 15.0203C3.69512 15.1996 3.95286 15.2761 4.20096 15.2238L7.29355 14.5714C7.72031 14.4814 8.11172 14.2693 8.42013 13.9609L15.7541 6.62695C16.6327 5.74827 16.6327 4.32365 15.7541 3.44497L15.0911 2.78206ZM12.9698 3.84272C13.2627 3.54982 13.7376 3.54982 14.0305 3.84272L14.6934 4.50563C14.9863 4.79852 14.9863 5.2734 14.6934 5.56629L14.044 6.21573L12.3204 4.49215L12.9698 3.84272ZM11.2597 5.55281L5.6359 11.1766C5.53309 11.2794 5.46238 11.4099 5.43238 11.5522L5.01758 13.5185L6.98394 13.1037C7.1262 13.0737 7.25666 13.003 7.35947 12.9002L12.9833 7.27639L11.2597 5.55281Z" fill="" />
        </svg>
        Edit
      </button>
    </div>
  </div>

  <!-- Modal Edit -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="relative w-full max-w-[400px] rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-8 mx-4">
      <!-- Close btn -->
      <button
        @click="showModal = false"
        class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.07]"
      >
        <svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" fill="none">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z" fill="" />
        </svg>
      </button>

      <div class="mb-6">
        <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">Edit Nama</h4>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Perubahan data lain silakan hubungi superadmin.</p>
      </div>

      <!-- General Error -->
      <div v-if="generalError" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-400">
        {{ generalError }}
      </div>

      <form @submit.prevent="saveProfile" class="space-y-4">
        <div>
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap</label>
          <input v-model="form.name" type="text" placeholder="Nama lengkap"
            @input="validateName" @blur="validateName"
            :class="errors.name ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
            class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
          <p v-if="errors.name" class="mt-1 text-xs text-red-500">{{ errors.name }}</p>
        </div>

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
</template>

<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'

const showModal     = ref(false)
const loading       = ref(false)
const generalError  = ref('')
const errors        = ref({})

const user = computed(() => {
  const data = localStorage.getItem('admin_user')
  const parsed = data ? JSON.parse(data) : null
  return parsed
})

const form = ref({ name: '' })

const openModal = () => {
  form.value.name    = user.value?.name || ''
  errors.value       = {}
  generalError.value = ''
  showModal.value    = true
}

const saveProfile = async () => {
  validateName()
  if (Object.keys(errors.value).length > 0) return

  loading.value      = true
  generalError.value = ''

  try {
    await axios.put(`/admin/admins/${user.value.id}`, {
      name: form.value.name,
    })

    const updated = { ...user.value, name: form.value.name }
    localStorage.setItem('admin_user', JSON.stringify(updated))
    showModal.value = false
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    loading.value = false
  }
}

const validateName = () => {
  const v = form.value.name
  if (!v)                             errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.name = 'Hanya huruf.'
  else if (v.length > 255)           errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}
</script>