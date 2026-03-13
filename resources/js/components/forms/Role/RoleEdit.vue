<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Edit Role">

        <!-- Loading -->
        <div v-if="loadingData" class="flex items-center justify-center py-10">
          <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
          </svg>
        </div>

        <form v-else @submit.prevent="handleSubmit" class="space-y-5">

          <!-- Nama -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Nama Role <span class="text-error-500">*</span>
            </label>
            <input
              v-model="form.name"
              type="text"
              placeholder="Contoh: Super Admin"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
            <p v-if="errors.name" class="mt-1 text-xs text-error-500">{{ errors.name }}</p>
          </div>

          <!-- Slug -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Slug <span class="text-error-500">*</span>
            </label>
            <input
              v-model="form.slug"
              type="text"
              placeholder="Contoh: super-admin"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
            <p v-if="errors.slug" class="mt-1 text-xs text-error-500">{{ errors.slug }}</p>
          </div>

          <!-- Deskripsi -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Deskripsi
            </label>
            <textarea
              v-model="form.description"
              rows="3"
              placeholder="Deskripsi role..."
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
          </div>

          <!-- Is Active -->
          <div class="flex items-center gap-3">
            <input
              v-model="form.is_active"
              type="checkbox"
              id="is_active"
              class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
            />
            <label for="is_active" class="text-sm font-medium text-gray-700 dark:text-gray-400">
              Aktif
            </label>
          </div>

          <!-- Error -->
          <div v-if="errorMsg" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ errorMsg }}
          </div>

          <!-- Tombol -->
          <div class="flex gap-3 pt-2">
            <button
              type="button"
              @click="router.push('/roles')"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="loading"
              class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
            >
              <span v-if="loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menyimpan...
              </span>
              <span v-else>Simpan</span>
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
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route = useRoute()
const currentPageTitle = ref('Edit Role')

const form = ref({
  name: '',
  slug: '',
  description: '',
  is_active: true,
})

const errors = ref({})
const errorMsg = ref('')
const loading = ref(false)
const loadingData = ref(true)

onMounted(async () => {
  try {
    const res = await axios.get(`/admin/roles/${route.params.id}`)
    if (res.data.success) {
      const role = res.data.data
      form.value = {
        name:        role.name,
        slug:        role.slug,
        description: role.description || '',
        is_active:   role.is_active,
      }
    }
  } catch (e) {
    errorMsg.value = 'Gagal memuat data role.'
  } finally {
    loadingData.value = false
  }
})

const handleSubmit = async () => {
  errors.value = {}
  errorMsg.value = ''

  loading.value = true
  try {
    await axios.put(`/admin/roles/${route.params.id}`, form.value)
    router.push('/roles')
  } catch (e) {
    if (e.response?.data?.errors) {
      errors.value = e.response.data.errors
    } else {
      errorMsg.value = e.response?.data?.message || 'Gagal menyimpan role.'
    }
  } finally {
    loading.value = false
  }
}
</script>