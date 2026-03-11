<template>
  <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6">
    <div class="flex flex-col items-center gap-5 xl:flex-row xl:items-center xl:justify-between">
      <div class="flex flex-col items-center w-full gap-6 xl:flex-row">
        <!-- Foto -->
        <div class="relative w-20 h-20 group">
          <div class="w-20 h-20 overflow-hidden border border-gray-200 rounded-full dark:border-gray-800">
            <img
              :src="photoUrl || '/images/user/default.png'"
              :alt="user?.name || 'User'"
              class="w-full h-full object-cover"
            />
          </div>
          <!-- Overlay upload -->
          <label
            class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40 opacity-0 group-hover:opacity-100 transition cursor-pointer"
            title="Ganti foto"
          >
            <svg class="text-white" width="20" height="20" viewBox="0 0 24 24" fill="none">
              <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <input type="file" accept="image/jpg,image/jpeg,image/png" class="hidden" @change="handlePhotoChange" />
          </label>
          <!-- Loading spinner -->
          <div v-if="photoLoading" class="absolute inset-0 flex items-center justify-center rounded-full bg-black/50">
            <svg class="animate-spin text-white" width="20" height="20" viewBox="0 0 24 24" fill="none">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
          </div>
        </div>

        <!-- Info -->
        <div>
          <h4 class="mb-2 text-lg font-semibold text-center text-gray-800 dark:text-white/90 xl:text-left">
            {{ user?.name || '-' }}
          </h4>
          <div class="flex flex-col items-center gap-1 text-center xl:flex-row xl:gap-3 xl:text-left">
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ user?.role || '-' }}</p>
            <div class="hidden h-3.5 w-px bg-gray-300 dark:bg-gray-700 xl:block"></div>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ user?.email || '-' }}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Error foto -->
    <p v-if="photoError" class="mt-3 text-xs text-red-500">{{ photoError }}</p>
    <!-- Sukses foto -->
    <p v-if="photoSuccess" class="mt-3 text-xs text-green-500">Foto profil berhasil diperbarui.</p>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import axios from 'axios'

const photoLoading = ref(false)
const photoError   = ref('')
const photoSuccess = ref(false)

const user = computed(() => {
  const data = localStorage.getItem('admin_user')
  return data ? JSON.parse(data) : null
})

const photoUrl = computed(() => {
  if (!user.value) return null
  const path = user.value.profile_photo_path
  console.log('path:', path)
  console.log('photoUrl result:', path?.startsWith('images/') ? `/${path}` : `/storage/${path}`)
  if (!path) return null
  if (path.startsWith('images/')) return `/${path}`
  return `/storage/${path}`
})

const handlePhotoChange = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Validasi frontend
  if (!['image/jpeg', 'image/png'].includes(file.type)) {
    photoError.value   = 'Foto harus berformat JPG atau PNG.'
    photoSuccess.value = false
    return
  }
  if (file.size > 2 * 1024 * 1024) {
    photoError.value   = 'Foto maksimal 2MB.'
    photoSuccess.value = false
    return
  }

  photoError.value   = ''
  photoSuccess.value = false
  photoLoading.value = true

  const formData = new FormData()
  formData.append('photo', file)

  try {
    const res = await axios.post(`/admin/admins/${user.value.id}/photo`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    // Update localStorage dengan path foto baru
    const newPath = res.data?.data?.profile_photo_path
    if (newPath) {
      const updated = { ...user.value, profile_photo_path: newPath }
      localStorage.setItem('admin_user', JSON.stringify(updated))
    }

    photoSuccess.value = true
    // Reload halaman agar foto di navbar juga terupdate
    setTimeout(() => window.location.reload(), 1000)
  } catch (err) {
    photoError.value = err.response?.data?.message || 'Gagal mengupload foto.'
  } finally {
    photoLoading.value = false
    event.target.value = ''
  }
}
</script>