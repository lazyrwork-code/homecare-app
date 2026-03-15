<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Edit Wilayah">
        <form @submit.prevent="handleSubmit" class="space-y-6">

          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <!-- Nama Wilayah -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Wilayah <span class="text-red-500">*</span></label>
              <input
                v-model="form.name"
                type="text"
                placeholder="Contoh: Wilayah Surabaya Utara"
                @input="validateName"
                @blur="validateName"
                :class="errors.name ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.name" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
            </div>

            <!-- Pilih Kabupaten -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kabupaten / Kota <span class="text-red-500">*</span></label>
              <div class="relative z-20 bg-transparent">
                <select
                  v-model="form.kabupaten_id"
                  @change="validateKabupaten"
                  :class="[
                    errors.kabupaten_id ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                    form.kabupaten_id ? 'text-gray-800 dark:text-white/90' : ''
                  ]"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-400 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900"
                >
                  <option value="" disabled>Pilih kabupaten / kota</option>
                  <option
                    v-for="kab in kabupatenList"
                    :key="kab.id"
                    :value="kab.id"
                    class="text-gray-700 dark:bg-gray-900 dark:text-gray-400"
                  >
                    {{ kab.name }}
                  </option>
                </select>
                <span class="absolute z-30 text-gray-500 -translate-y-1/2 pointer-events-none right-4 top-1/2">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
              <p v-if="errors.kabupaten_id" class="mt-1.5 text-xs text-error-500">{{ Array.isArray(errors.kabupaten_id) ? errors.kabupaten_id[0] : errors.kabupaten_id }}</p>
            </div>

            <!-- Deskripsi -->
            <div class="sm:col-span-2">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi</label>
              <textarea
                v-model="form.description"
                placeholder="Deskripsi wilayah (opsional)"
                rows="3"
                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              ></textarea>
            </div>

            <!-- Status -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status</label>
              <div class="relative z-20 bg-transparent">
                <select
                  v-model="form.is_active"
                  :class="form.is_active !== '' ? 'text-gray-800 dark:text-white/90' : ''"
                  class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-400 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900"
                >
                  <option :value="true" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Aktif</option>
                  <option :value="false" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Nonaktif</option>
                </select>
                <span class="absolute z-30 text-gray-500 -translate-y-1/2 pointer-events-none right-4 top-1/2">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
            </div>

          </div>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <!-- Tombol -->
          <div class="flex justify-end gap-3">
            <button type="button" @click="router.push('/regions')"
              class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="submit" :disabled="loading"
              class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition">
              {{ loading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route = useRoute()
const currentPageTitle = ref('Edit Wilayah')
const loading = ref(false)
const generalError = ref('')
const errors = ref({})
const kabupatenList = ref([])

const form = ref({
  name: '',
  kabupaten_id: '',
  description: '',
  is_active: true,
})

const fetchKabupaten = async () => {
  try {
    const res = await axios.get('/admin/wilayah/kabupaten')
    kabupatenList.value = res.data.data || []
  } catch (e) {
    console.error('Gagal load kabupaten', e)
  }
}

const fetchRegion = async () => {
  try {
    const res = await axios.get(`/admin/regions/${route.params.id}`)
    const r = res.data.data
    form.value = {
      name:         r.name,
      kabupaten_id: r.kabupaten_id,
      description:  r.description ?? '',
      is_active:    r.is_active,
    }
  } catch (e) {
    console.error('Gagal load region', e)
  }
}

const validateName = () => {
  if (!form.value.name) errors.value.name = 'Nama wilayah wajib diisi.'
  else if (form.value.name.length > 255) errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}

const validateKabupaten = () => {
  if (!form.value.kabupaten_id) errors.value.kabupaten_id = 'Kabupaten wajib dipilih.'
  else delete errors.value.kabupaten_id
}

const handleSubmit = async () => {
  validateName()
  validateKabupaten()
  if (Object.keys(errors.value).length > 0) return

  loading.value = true
  generalError.value = ''

  try {
    await axios.put(`/admin/regions/${route.params.id}`, form.value)
    router.push('/regions')
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await Promise.all([fetchKabupaten(), fetchRegion()])
})
</script>