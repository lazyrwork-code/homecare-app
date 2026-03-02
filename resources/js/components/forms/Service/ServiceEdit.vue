<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Edit Layanan">
        <form @submit.prevent="handleSubmit" class="space-y-6">

          <!-- Nama -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Nama Layanan <span class="text-red-500">*</span>
            </label>
            <input
              v-model="form.name"
              type="text"
              placeholder="Contoh: Pasang NGT"
              @input="validateName"
              @blur="validateName"
              :class="errors.name ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
            />
            <p v-if="errors.name" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
          </div>

          <!-- Deskripsi -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi</label>
            <textarea
              v-model="form.description"
              placeholder="Deskripsi layanan (opsional)"
              rows="4"
              class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
            ></textarea>
          </div>

          <!-- Foto -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Layanan</label>

            <!-- Preview foto existing -->
            <div v-if="existingPhoto && !newPhoto" class="mb-3 flex items-center gap-3">
              <img :src="existingPhoto" alt="Foto layanan" class="h-32 w-32 rounded-lg object-cover border border-gray-200 dark:border-gray-700" @click="showZoom = true"/>
            </div>
            <button
              type="button"
              @click="existingPhoto = null"
              class="text-xs text-error-500 hover:underline"
            >
              Hapus foto
            </button>

            <input
              @change="handleFile($event)"
              type="file"
              accept="image/jpg,image/jpeg,image/png"
              class="focus:border-ring-brand-300 h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 shadow-theme-xs transition-colors file:mr-5 file:border-collapse file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3.5 file:pr-3 file:text-sm file:text-gray-700 placeholder:text-gray-400 hover:file:bg-gray-100 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
            />
            <p class="mt-1 text-xs text-gray-400">JPG, JPEG, PNG. Maks 2MB. Kosongkan jika tidak ingin mengubah foto.</p>
            <p v-if="errors.photo" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.photo) ? errors.photo[0] : errors.photo }}</p>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Toggle: Status Diaktifkan & Aktif/Nonaktif -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <!-- is_status_active -->
            <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
              <div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Status Layanan Diaktifkan</p>
                <p class="text-xs text-gray-400 mt-0.5">Apakah layanan ini sedang diaktifkan</p>
              </div>
              <button
                type="button"
                @click="form.is_status_active = !form.is_status_active"
                :class="form.is_status_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 items-center rounded-full transition"
              >
                <span
                  :class="form.is_status_active ? 'translate-x-6' : 'translate-x-1'"
                  class="inline-block h-4 w-4 transform rounded-full bg-white transition"
                />
              </button>
            </div>

            <!-- is_active -->
            <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
              <div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Aktif</p>
                <p class="text-xs text-gray-400 mt-0.5">Tampilkan layanan ini di sistem</p>
              </div>
              <button
                type="button"
                @click="form.is_active = !form.is_active"
                :class="form.is_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 items-center rounded-full transition"
              >
                <span
                  :class="form.is_active ? 'translate-x-6' : 'translate-x-1'"
                  class="inline-block h-4 w-4 transform rounded-full bg-white transition"
                />
              </button>
            </div>

          </div>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <!-- Tombol -->
          <div class="flex justify-end gap-3">
            <button
              type="button"
              @click="$router.back()"
              class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="loading"
              class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
            >
              {{ loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>
    <!-- Modal Zoom -->
    <Teleport to="body">
      <div
        v-if="showZoom"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80"
        @click="showZoom = false"
      >
        <img
          :src="existingPhoto"
          alt="Foto layanan"
          class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain shadow-2xl"
        />
        <!-- Tombol close -->
        <button
          class="absolute top-4 right-4 text-white hover:text-gray-300 transition"
          @click="showZoom = false"
        >
          <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
    </Teleport>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route  = useRoute()
const currentPageTitle = ref('Edit Layanan')
const loading = ref(false)
const generalError = ref('')
const errors = ref({})
const existingPhoto = ref(null)
const newPhoto = ref(null)
const showZoom = ref(false)

const form = ref({
  name: '',
  description: '',
  photo: null,
  is_status_active: true,
  is_active: true,
})

const handleFile = (event) => {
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
  delete errors.value.photo
  form.value.photo = file
  newPhoto.value = file
}

const validateName = () => {
  if (!form.value.name) errors.value.name = 'Nama layanan wajib diisi.'
  else if (form.value.name.length > 255) errors.value.name = 'Nama layanan maksimal 255 karakter.'
  else delete errors.value.name
}

const handleSubmit = async () => {
  validateName()
  if (Object.keys(errors.value).length > 0) return

  loading.value = true
  generalError.value = ''

  const formData = new FormData()
  formData.append('_method', 'PUT')
  formData.append('name', form.value.name)
  formData.append('description', form.value.description || '')
  formData.append('is_status_active', form.value.is_status_active ? 1 : 0)
  formData.append('is_active', form.value.is_active ? 1 : 0)
  if (form.value.photo) formData.append('photo', form.value.photo)
  if (!existingPhoto.value && !newPhoto.value) formData.append('remove_photo', 1)

  try {
    await axios.post(`/api/admin/services/${route.params.id}`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    router.push('/services')
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
    } else {
      generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    loading.value = false
  }
}

// Load data existing
onMounted(async () => {
  try {
    const res = await axios.get(`/api/admin/layanan/${route.params.id}`)
    const s = res.data
    form.value.name             = s.name
    form.value.description      = s.description || ''
    form.value.is_status_active = !!s.is_status_active
    form.value.is_active        = !!s.is_active
    existingPhoto.value         = s.photo ? `/storage/${s.photo}` : null
  } catch (e) {
    generalError.value = 'Gagal memuat data layanan.'
  }
})
</script>