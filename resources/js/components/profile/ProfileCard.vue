<template>
  <!-- Card -->
  <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6">
    <h3 class="mb-5 font-semibold text-lg text-gray-800 dark:text-gray-400 lg:mb-7">Informasi Personal</h3>
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">

      <!-- Kiri: foto + info -->
      <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-start">
        <button
          type="button"
          @click="openPhotoPreview"
          class="w-20 h-20 overflow-hidden border border-gray-200 rounded-full shrink-0 dark:border-gray-800 cursor-pointer hover:ring-2 hover:ring-brand-300 transition"
          title="Lihat foto profil"
        >
          <img
            :src="photoUrl || '/images/user/default.png'"
            :alt="user?.name || 'User'"
            class="w-full h-full object-cover"
          />
        </button>

        <div>
          <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">
            {{ user?.name || '-' }}
          </h4>
          <span v-if="user?.username"
            class="inline-block px-2 py-0.5 text-sm font-medium rounded-full bg-gray-100 text-gray-600 dark:bg-white/[0.05] dark:text-gray-400">
            {{ user.username }}
          </span>
        </div>
      </div>

      <!-- Kanan: tombol Ubah -->
      <button class="edit-button shrink-0" @click="openModal">
        <svg class="fill-current" width="18" height="18" viewBox="0 0 18 18">
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M15.0911 2.78206C14.2125 1.90338 12.7878 1.90338 11.9092 2.78206L4.57524 10.116C4.26682 10.4244 4.0547 10.8158 3.96468 11.2426L3.31231 14.3352C3.25997 14.5833 3.33653 14.841 3.51583 15.0203C3.69512 15.1996 3.95286 15.2761 4.20096 15.2238L7.29355 14.5714C7.72031 14.4814 8.11172 14.2693 8.42013 13.9609L15.7541 6.62695C16.6327 5.74827 16.6327 4.32365 15.7541 3.44497L15.0911 2.78206ZM12.9698 3.84272C13.2627 3.54982 13.7376 3.54982 14.0305 3.84272L14.6934 4.50563C14.9863 4.79852 14.9863 5.2734 14.6934 5.56629L14.044 6.21573L12.3204 4.49215L12.9698 3.84272ZM11.2597 5.55281L5.6359 11.1766C5.53309 11.2794 5.46238 11.4099 5.43238 11.5522L5.01758 13.5185L6.98394 13.1037C7.1262 13.0737 7.25666 13.003 7.35947 12.9002L12.9833 7.27639L11.2597 5.55281Z"/>
        </svg>
        Ubah
      </button>
    </div>

    <div class="mt-7">
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-7 2xl:gap-x-32">
        <div>
          <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Jabatan</p>
          <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.role || '-' }}</p>
        </div>
        <div>
          <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Wilayah</p>
          <div v-if="user?.role_id === 1">
            <span v-if="user?.region_names?.length" class="text-sm font-medium text-gray-800 dark:text-white/90">
              {{ user.region_names.join(', ') }}
            </span>
            <span v-else class="text-sm font-medium text-gray-800 dark:text-white/90">-</span>
          </div>
          <p v-else class="text-sm font-medium text-gray-800 dark:text-white/90">
            {{ user?.region_name || '-' }}
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Preview Foto Profil -->
  <div
    v-if="showPhotoPreview"
    class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/70 px-4"
    @click.self="showPhotoPreview = false"
  >
    <div class="relative max-w-sm w-full">
      <button
        @click="showPhotoPreview = false"
        class="absolute -top-4 -right-4 flex h-9 w-9 items-center justify-center rounded-full bg-white text-gray-600 shadow hover:bg-gray-100 dark:bg-gray-800 dark:text-gray-300"
      >
        <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
        </svg>
      </button>
      <img
        :src="photoUrl || '/images/user/default.png'"
        :alt="user?.name || 'User'"
        class="w-full rounded-2xl object-cover shadow-xl"
      />
    </div>
  </div>

  <!-- Modal Edit Profil -->
  <div v-if="showModal" class="fixed inset-0 z-[99999] flex items-center justify-center bg-black/50 px-4">
    <div class="relative w-full max-w-[480px] rounded-3xl bg-white dark:bg-gray-900 flex flex-col max-h-[90vh]">

      <!-- Header -->
      <div class="px-6 pt-6 pb-4 lg:px-8 lg:pt-8 shrink-0">
        <button @click="showModal = false"
          class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.07]">
          <svg class="fill-current" width="20" height="20" viewBox="0 0 24 24">
            <path fill-rule="evenodd" clip-rule="evenodd"
              d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
          </svg>
        </button>
        <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">Ubah Informasi Personal</h4>
        <!-- Caption untuk Admin -->
        <p v-if="user?.role_id !== 1" class="mt-5 text-xs text-gray-400 dark:text-gray-500">
          Untuk perubahan lainnya seperti jabatan dan wilayah, silakan hubungi Superadmin.
        </p>
      </div>

      <!-- Scrollable Body -->
      <div class="overflow-y-auto px-6 pb-6 lg:px-8 lg:pb-8 flex-1">
        <form @submit.prevent="saveProfile" class="space-y-4">

          <!-- Nama -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama<span class="text-red-500">*</span></label>
            <input v-model="form.name" type="text" placeholder="Nama lengkap"
              @blur="validate('name')"
              :class="errors.name ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
            <p v-if="errors.name" class="mt-1 text-xs text-red-500">{{ errors.name }}</p>
          </div>

          <!-- Username -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Username<span class="text-red-500">*</span></label>
            <input v-model="form.username" type="text" placeholder="Username"
              @blur="validate('username')"
              :class="errors.username ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
            <p v-if="errors.username" class="mt-1 text-xs text-red-500">{{ errors.username }}</p>
          </div>

          <!-- Jabatan -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jabatan<span class="text-red-500">*</span></label>
            <input v-model="form.role" type="text" placeholder="Jabatan"
              maxlength="255"
              :disabled="user?.role_id !== 1"
              @blur="user?.role_id === 1 && validate('role')"
              :class="user?.role_id !== 1
                ? 'cursor-not-allowed bg-gray-100 text-gray-400 border-gray-200 dark:bg-white/[0.03] dark:text-white/30 dark:border-gray-700'
                : 'bg-transparent text-gray-800 border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:bg-transparent dark:border-gray-700 dark:text-white/90'"
              class="h-11 w-full rounded-lg border px-4 py-2.5 text-sm shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900" />
            <p v-if="user?.role_id !== 1" class="mt-1 text-xs text-gray-400">
              Jabatan hanya dapat diubah oleh Superadmin.
            </p>
            <p v-if="errors.role" class="mt-1 text-xs text-red-500">{{ errors.role }}</p> 
          </div>

          <!-- Wilayah Superadmin -->
          <div v-if="user?.role_id === 1">
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Wilayah Kerja<span class="text-red-500">*</span></label>
            <div
              class="min-h-[44px] w-full rounded-lg border px-3 py-2 flex flex-wrap gap-1.5 transition cursor-text"
              :class="showRegionDropdown ? 'border-brand-300 ring-3 ring-brand-500/10' : 'border-gray-300 dark:border-gray-700'"
              @click="focusRegionInput"
            >
              <span
                v-for="(name, idx) in form.region_names" :key="form.region_ids[idx]"
                class="inline-flex items-center gap-1 rounded-full bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/30 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:text-brand-300"
              >
                {{ name }}
                <button type="button" @click.stop="removeRegion(form.region_ids[idx])" class="hover:text-error-500 transition-colors">
                  <svg width="10" height="10" viewBox="0 0 20 20" fill="none">
                    <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                  </svg>
                </button>
              </span>
              <input
                ref="regionInputRef"
                v-model="regionKeyword"
                type="text"
                placeholder="Cari wilayah..."
                @focus="openRegionDropdown"
                @blur="onRegionBlur"
                @input="onRegionInput"
                class="flex-1 min-w-[120px] bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none dark:text-white/90 dark:placeholder:text-white/30"
              />
            </div>
            <div
              v-if="showRegionDropdown"
              class="relative z-40 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto"
            >
              <div v-if="regionLoading" class="px-4 py-3 text-sm text-gray-400 text-center">Memuat...</div>
              <template v-else-if="regionResults.length > 0">
                <button
                  v-for="item in regionResults" :key="item.id" type="button"
                  @mousedown.prevent="addRegion(item)"
                  class="w-full px-4 py-2.5 text-left text-sm text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0"
                >
                  {{ item.name }}
                </button>
              </template>
              <div v-else class="px-4 py-3 text-sm text-gray-400 text-center">
                {{ regionKeyword.length > 0 ? 'Wilayah tidak ditemukan' : 'Ketik untuk mencari wilayah' }}
              </div>
            </div>
            <p v-if="errors.region" class="mt-1 text-xs text-red-500">{{ errors.region }}</p>
          </div>

          <!-- Wilayah Admin: readonly -->
          <div v-else>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Wilayah</label>
            <input
              :value="user?.region_name || 'Semua Wilayah'"
              type="text"
              disabled
              class="h-11 w-full rounded-lg border border-gray-200 bg-gray-100 px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed dark:border-gray-700 dark:bg-white/[0.03] dark:text-white/30"
            />
            <p class="mt-1 text-xs text-gray-400">Wilayah hanya dapat diubah oleh Superadmin.</p>
          </div>

           <!-- Foto Profil -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Foto Profil
            </label>
            <div class="flex items-center gap-4">
              <div class="shrink-0">
                <div v-if="previewPhoto || photoUrl" class="relative w-11 h-11">
                  <img
                    :src="previewPhoto || photoUrl"
                    alt="Preview"
                    class="w-11 h-11 rounded-full object-cover ring-2 ring-brand-200 dark:ring-brand-500/30"
                  />
                  <!-- <button
                    type="button"
                    @click="previewPhoto = ''; photoUrl = null"
                    class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition"
                  >
                    <svg width="8" height="8" viewBox="0 0 20 20" fill="none">
                      <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                    </svg>
                  </button> -->
                  <!-- Loading overlay -->
                  <div v-if="photoLoading" class="absolute inset-0 flex items-center justify-center rounded-full bg-black/50">
                    <svg class="animate-spin text-white" width="16" height="16" viewBox="0 0 24 24" fill="none">
                      <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                      <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                  </div>
                </div>
                <div v-else class="w-11 h-11 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center ring-2 ring-gray-100 dark:ring-gray-700">
                  <svg class="h-5 w-5 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                  </svg>
                </div>
              </div>
              <div class="flex-1 min-w-0">
                <input
                  @change="handlePhotoPreview"
                  type="file"
                  accept="image/jpg,image/jpeg,image/png"
                  class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                />
                <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 2MB</p>
                <p v-if="errors.photo" class="mt-1 text-xs text-error-500">
                  {{ Array.isArray(errors.photo) ? errors.photo[0] : errors.photo }}
                </p>
              </div>
            </div>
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
import { ref, computed, nextTick } from 'vue'
import axios from 'axios'

// ── Emit ke UserProfile ────────────────────────────────────────
const emit = defineEmits(['notify'])

const showModal        = ref(false)
const showPhotoPreview = ref(false)
const loading          = ref(false)
const photoLoading     = ref(false)
const errors           = ref({})
const regions          = ref([])
const previewPhoto     = ref(null)
const selectedFile     = ref(null)
const regionInputRef   = ref(null)

const user = ref(JSON.parse(localStorage.getItem('admin_user') || 'null'))

const regionKeyword      = ref('')
const regionResults      = ref([])
const regionLoading      = ref(false)
const showRegionDropdown = ref(false)

const openPhotoPreview = () => { showPhotoPreview.value = true }
const photoUrl = computed(() => user.value?.profile_photo_url || null)

const form = ref({
  name: '', username: '', role: '',
  region_id: '', region_ids: [], region_names: [],
})

const focusRegionInput = async () => {
  await nextTick()
  regionInputRef.value?.focus()
}

const openRegionDropdown = async () => {
  showRegionDropdown.value = true
  if (regionResults.value.length === 0 && regionKeyword.value === '') {
    await fetchRegionSearch('')
  }
}

const onRegionBlur = () => {
  setTimeout(() => { showRegionDropdown.value = false }, 150)
}

const onRegionInput = async () => {
  await fetchRegionSearch(regionKeyword.value)
}

const fetchRegionSearch = async (keyword) => {
  regionLoading.value = true
  try {
    const res = await axios.get('/admin/regions', {
      params: keyword ? { search: keyword } : {}
    })
    regionResults.value = (res.data?.data || []).filter(
      r => !form.value.region_ids.includes(r.id)
    )
  } catch {
    regionResults.value = []
  } finally {
    regionLoading.value = false
  }
}

const addRegion = (item) => {
  if (!form.value.region_ids.includes(item.id)) {
    form.value.region_ids.push(item.id)
    form.value.region_names.push(item.name)
  }
  regionKeyword.value = ''
  regionResults.value = regionResults.value.filter(r => r.id !== item.id)
}

const removeRegion = (id) => {
  const idx = form.value.region_ids.indexOf(id)
  if (idx !== -1) {
    form.value.region_ids.splice(idx, 1)
    form.value.region_names.splice(idx, 1)
  }
}

const fetchRegions = async () => {
  try {
    const res = await axios.get('/admin/regions')
    regions.value = res.data?.data || []
  } catch {
    regions.value = []
  }
}

const openModal = async () => {
  form.value = {
    name:         user.value?.name      || '',
    username:     user.value?.username  || '',
    role:         user.value?.role      || '',
    region_id:    user.value?.region_id || '',
    region_ids:   [...(user.value?.region_ids   || [])],
    region_names: [...(user.value?.region_names || [])],
  }
  previewPhoto.value       = null
  selectedFile.value       = null
  errors.value             = {}
  regionKeyword.value      = ''
  regionResults.value      = []
  showRegionDropdown.value = false
  showModal.value          = true
  if (user.value?.role_id === 1) await fetchRegions()
}

const handlePhotoPreview = (event) => {
  const file = event.target.files[0]
  if (!file) return
  if (!['image/jpeg', 'image/png'].includes(file.type)) {
    errors.value.photo = 'Foto harus berformat JPG atau PNG.'
    return
  }
  if (file.size > 2 * 1024 * 1024) {
    errors.value.photo = 'Foto maksimal 2MB.'
    return
  }
  errors.value.photo = ''
  selectedFile.value = file
  previewPhoto.value = URL.createObjectURL(file)
  event.target.value = ''
}

const uploadPhoto = async () => {
  if (!selectedFile.value) return
  photoLoading.value = true
  const formData = new FormData()
  formData.append('photo', selectedFile.value)
  try {
    const res = await axios.post(`/admin/admins/${user.value.id}/photo`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    const newPath = res.data?.data?.profile_photo_url
    if (newPath) {
      const updated = { ...user.value, profile_photo_url: newPath }
      localStorage.setItem('admin_user', JSON.stringify(updated))
      user.value = { ...updated }                
      previewPhoto.value = null                  
      selectedFile.value = null                
    }
  } catch (err) {
    throw new Error(err.response?.data?.message || 'Gagal mengupload foto.')
  } finally {
    photoLoading.value = false
  }
}

const validate = (field) => {
  if (field === 'name') {
    const v = form.value.name
    if (!v)                             errors.value.name = 'Nama wajib diisi.'
    // else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.name = 'Hanya huruf.'
    else if (v.length > 255)           errors.value.name = 'Maks 255 karakter.'
    else delete errors.value.name
  }
  if (field === 'username') {
    const v = form.value.username
    if (!v)                               errors.value.username = 'Username wajib diisi.'
    else if (!/^[a-zA-Z0-9_]+$/.test(v)) errors.value.username = 'Hanya huruf, angka, dan underscore.'
    else if (v.length > 50)              errors.value.username = 'Maks 50 karakter.'
    else delete errors.value.username
  }

  if (field === 'role') {
    const v = form.value.role
    if (!v)              errors.value.role = 'Jabatan wajib diisi.'
    else if (v.length > 255) errors.value.role = 'Jabatan maksimal 255 karakter.'
    else delete errors.value.role
  }

  if (field === 'region') {
    if (user.value?.role_id === 1) {
      if (form.value.region_ids.length === 0) errors.value.region = 'Wilayah wajib dipilih.'
      else delete errors.value.region
    } else {
      // Admin: region_id dari user, tidak bisa diubah, skip validasi
      delete errors.value.region
    }
  }
}

const saveProfile = async () => {
  validate('name')
  validate('username')
  validate('role') 
  validate('region')
  if (Object.keys(errors.value).filter(k => errors.value[k]).length > 0) return

  loading.value = true

  try {
    if (selectedFile.value) await uploadPhoto()

    const payload = {
      name:     form.value.name,
      username: form.value.username,
      role:     form.value.role,
      ...(user.value.role_id === 1
        ? { region_ids: form.value.region_ids }
        : { region_id: form.value.region_id || null }
      ),
    }

    await axios.put(`/admin/admins/${user.value.id}`, payload)

    const updated = {
      ...user.value,
      name:     form.value.name,
      username: form.value.username,
      role:     form.value.role,
      ...(user.value.role_id === 1
        ? { region_ids: form.value.region_ids, region_names: form.value.region_names }
        : { region_id: form.value.region_id, region_name: regions.value.find(r => r.id === form.value.region_id)?.name || user.value.region_name || '' }
      ),
    }
    localStorage.setItem('admin_user', JSON.stringify(updated))
    user.value = updated

    // Emit ke UserProfile
    emit('notify', { type: 'success', message: 'Informasi personal berhasil diperbarui.' })

    setTimeout(() => { showModal.value = false }, 300)

  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
    } else {
      emit('notify', { type: 'error', message: err.message || err.response?.data?.message || 'Terjadi kesalahan, coba lagi.' })
    }
  } finally {
    loading.value = false
  }
}
</script>