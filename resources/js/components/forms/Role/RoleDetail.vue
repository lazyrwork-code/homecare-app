<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="loading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <template v-else>
        <!-- Info Role -->
        <ComponentCard title="Detail Role">
          <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-xs text-gray-400 mb-1">Nama Role</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ role.name }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-400 mb-1">Slug</p>
                <p class="text-sm font-mono text-gray-600 dark:text-gray-400">{{ role.slug }}</p>
              </div>
              <div>
                <p class="text-xs text-gray-400 mb-1">Status</p>
                <span :class="[
                  'rounded-full px-2 py-0.5 text-xs font-medium',
                  role.is_active
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                ]">
                  {{ role.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </div>
              <div>
                <p class="text-xs text-gray-400 mb-1">Jumlah User</p>
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ role.users_count }} user</p>
              </div>
            </div>
            <div v-if="role.description">
              <p class="text-xs text-gray-400 mb-1">Deskripsi</p>
              <p class="text-sm text-gray-600 dark:text-gray-400">{{ role.description }}</p>
            </div>

            <!-- Tombol aksi -->
            <div class="flex gap-3 pt-2">
              <button
                @click="router.push('/roles')"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Kembali
              </button>
              <button
                @click="router.push(`/roles/${route.params.id}/edit`)"
                class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                Edit Role
              </button>
            </div>
          </div>
        </ComponentCard>

        <!-- Assign Role ke User -->
        <ComponentCard title="Assign Role ke User">
          <div class="space-y-4">
            <!-- Search user -->
            <div class="relative">
              <input
                v-model="searchQuery"
                @input="searchUsers"
                type="text"
                placeholder="Cari nama atau email user..."
                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
              />
              <!-- Dropdown -->
              <div
                v-if="searchResults.length"
                class="absolute z-10 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
              >
                <button
                  v-for="user in searchResults"
                  :key="user.id"
                  @click="assignRole(user)"
                  class="flex w-full items-center justify-between px-4 py-2.5 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition"
                >
                  <div>
                    <p class="font-medium text-gray-800 dark:text-white/90">{{ user.name }}</p>
                    <p class="text-xs text-gray-400">{{ user.email }}</p>
                  </div>
                  <span class="text-xs text-gray-400">{{ user.role || 'Tanpa role' }}</span>
                </button>
              </div>
            </div>

            <!-- Error assign -->
            <div v-if="assignError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ assignError }}
            </div>
          </div>
        </ComponentCard>

        <!-- Daftar User dengan Role ini -->
        <ComponentCard :title="`User dengan Role ${role.name}`">
          <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
              <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Email</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Role</p>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <tr v-for="user in users" :key="user.id" class="border-t border-gray-100 dark:border-gray-800">
                  <td class="px-5 py-4">
                    <span class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ user.name }}</span>
                  </td>
                  <td class="px-5 py-4">
                    <span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ user.email }}</span>
                  </td>
                  <td class="px-5 py-4">
                    <span class="text-gray-500 text-theme-sm dark:text-gray-400">{{ user.role || '-' }}</span>
                  </td>
                </tr>
                <tr v-if="users.length === 0">
                  <td colspan="3" class="px-5 py-6 text-center text-gray-400 text-theme-sm">
                    Belum ada user dengan role ini.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </ComponentCard>
      </template>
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
const currentPageTitle = ref('Detail Role')

const role = ref({})
const users = ref([])
const loading = ref(true)
const searchQuery = ref('')
const searchResults = ref([])
const assignError = ref('')

onMounted(async () => {
  await loadData()
})

const loadData = async () => {
  loading.value = true
  try {
    const [roleRes, usersRes] = await Promise.all([
      axios.get(`/admin/roles/${route.params.id}`),
      axios.get(`/admin/roles/${route.params.id}/users`),
    ])
    if (roleRes.data.success) role.value = roleRes.data.data
    if (usersRes.data.success) users.value = usersRes.data.data || []
  } catch (e) {
    console.error('Gagal load data', e)
  } finally {
    loading.value = false
  }
}

// Search user
let searchTimeout = null
const searchUsers = () => {
  clearTimeout(searchTimeout)
  if (!searchQuery.value) {
    searchResults.value = []
    return
  }
  searchTimeout = setTimeout(async () => {
    try {
      const res = await axios.get('/admin/roles/users/search', {
        params: { q: searchQuery.value }
      })
      if (res.data.success) searchResults.value = res.data.data || []
    } catch (e) {
      console.error('Gagal search user', e)
    }
  }, 300)
}

// Assign role
const assignRole = async (user) => {
  searchResults.value = []
  searchQuery.value = ''
  assignError.value = ''
  try {
    await axios.post('/admin/roles/assign', {
      user_id: user.id,
      role_id: parseInt(route.params.id),
    })
    await loadData()
  } catch (e) {
    assignError.value = e.response?.data?.message || 'Gagal assign role.'
  }
}
</script>