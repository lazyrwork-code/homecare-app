<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Edit Menu Item">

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
              Nama Item <span class="text-error-500">*</span>
            </label>
            <input
              v-model="form.name"
              type="text"
              placeholder="Contoh: Layanan"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
            <p v-if="errors.name" class="mt-1 text-xs text-error-500">{{ errors.name }}</p>
          </div>

          <!-- Path -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Path <span class="text-xs text-gray-400">(kosongkan jika parent)</span>
            </label>
            <input
              v-model="form.path"
              type="text"
              placeholder="Contoh: /layanan"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
          </div>

          <!-- Icon -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Icon <span class="text-xs text-gray-400">(nama komponen icon)</span>
            </label>
            <select
              v-model="form.icon"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            >
              <option value="">-- Pilih Icon --</option>
              <option v-for="icon in availableIcons" :key="icon" :value="icon">{{ icon }}</option>
            </select>
          </div>

          <!-- Parent Item -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Parent Item <span class="text-xs text-gray-400">(kosongkan jika item utama)</span>
            </label>
            <select
              v-model="form.parent_id"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            >
              <option :value="null">-- Tidak Ada (Item Utama) --</option>
              <option
                v-for="item in parentItems"
                :key="item.id"
                :value="item.id"
                :disabled="item.id === currentItemId"
              >
                {{ item.name }}
              </option>
            </select>
          </div>

          <!-- Order -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Order <span class="text-error-500">*</span>
            </label>
            <input
              v-model.number="form.order"
              type="number"
              min="0"
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
          </div>

          <!-- Hak Akses Role -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Batasi Akses per Role
              <span class="text-xs text-gray-400">(kosongkan = semua role bisa akses)</span>
            </label>
            <div class="flex flex-wrap gap-3 mt-2">
              <label
                v-for="role in roles"
                :key="role.id"
                class="flex items-center gap-2 cursor-pointer"
              >
                <input
                  type="checkbox"
                  :value="role.id"
                  v-model="form.role_ids"
                  class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500"
                />
                <span class="text-sm text-gray-700 dark:text-gray-300">{{ role.name }}</span>
              </label>
            </div>
          </div>

          <!-- Flags -->
          <div class="flex flex-wrap gap-5">
            <div class="flex items-center gap-2">
              <input v-model="form.is_new" type="checkbox" id="is_new"
                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
              <label for="is_new" class="text-sm text-gray-700 dark:text-gray-400">Tandai "New"</label>
            </div>
            <div class="flex items-center gap-2">
              <input v-model="form.is_pro" type="checkbox" id="is_pro"
                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
              <label for="is_pro" class="text-sm text-gray-700 dark:text-gray-400">Tandai "Pro"</label>
            </div>
            <div class="flex items-center gap-2">
              <input v-model="form.is_active" type="checkbox" id="is_active"
                class="h-4 w-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
              <label for="is_active" class="text-sm text-gray-700 dark:text-gray-400">Aktif</label>
            </div>
          </div>

          <!-- Error -->
          <div v-if="errorMsg" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ errorMsg }}
          </div>

          <!-- Tombol -->
          <div class="flex gap-3 pt-2">
            <button
              type="button"
              @click="router.push('/menu')"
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
const currentPageTitle = ref('Edit Menu Item')

const currentItemId = parseInt(route.params.id)

const form = ref({
  name: '',
  path: '',
  icon: '',
  parent_id: null,
  order: 0,
  is_new: false,
  is_pro: false,
  is_active: true,
  role_ids: [],
})

const errors = ref({})
const errorMsg = ref('')
const loading = ref(false)
const loadingData = ref(true)
const roles = ref([])
const parentItems = ref([])

const availableIcons = [
  'GridIcon', 'SettingsIcon', 'CalenderIcon', 'UserCircleIcon',
  'PieChartIcon', 'PageIcon', 'TableIcon', 'ListIcon',
  'PlugInIcon', 'BoxCubeIcon', 'DocsIcon',
]

onMounted(async () => {
  try {
    const [rolesRes, itemsRes] = await Promise.all([
      axios.get('/admin/menu/roles'),
      axios.get(`/admin/menu/groups/${route.params.groupId}/items`),
    ])

    if (rolesRes.data.success) roles.value = rolesRes.data.data || []

    if (itemsRes.data.success) {
      const allItems = itemsRes.data.data || []

      // Hanya parent items sebagai pilihan parent, kecuali item ini sendiri
      parentItems.value = allItems.filter(i => !i.parent_id && i.id !== currentItemId)

      // Cari item yang sedang diedit
      const findItem = (items) => {
        for (const i of items) {
          if (i.id === currentItemId) return i
          if (i.sub_items?.length) {
            const found = findItem(i.sub_items)
            if (found) return found
          }
        }
        return null
      }

      const item = findItem(allItems)
      if (item) {
        form.value = {
          name: item.name,
          path: item.path || '',
          icon: item.icon || '',
          parent_id: item.parent_id || null,
          order: item.order,
          is_new: item.is_new,
          is_pro: item.is_pro,
          is_active: item.is_active,
          role_ids: item.roles?.map(r => r.id) || [],
        }
      }
    }
  } catch (e) {
    errorMsg.value = 'Gagal memuat data.'
  } finally {
    loadingData.value = false
  }
})

const handleSubmit = async () => {
  errors.value = {}
  errorMsg.value = ''

  if (!form.value.name) {
    errors.value.name = 'Nama item wajib diisi.'
    return
  }

  loading.value = true
  try {
    await axios.put(
      `/admin/menu/groups/${route.params.groupId}/items/${currentItemId}`,
      form.value
    )
    router.push('/menu')
  } catch (e) {
    if (e.response?.data?.errors) {
      errors.value = e.response.data.errors
    } else {
      errorMsg.value = e.response?.data?.message || 'Gagal menyimpan item.'
    }
  } finally {
    loading.value = false
  }
}
</script>