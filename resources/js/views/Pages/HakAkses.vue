<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Manajemen Hak Akses">

        <!-- Search User -->
        <div class="mb-6">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
            Cari User
          </label>
          <div class="relative">
            <input
              v-model="searchQuery"
              @input="searchUsers"
              type="text"
              placeholder="Cari nama atau email..."
              class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            />
            <!-- Dropdown hasil search -->
            <div
              v-if="searchResults.length"
              class="absolute z-10 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
            >
              <button
                v-for="user in searchResults"
                :key="user.id"
                @click="selectUser(user)"
                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition"
              >
                <div>
                  <p class="font-medium text-gray-800 dark:text-white/90">{{ user.name }}</p>
                  <p class="text-xs text-gray-400">{{ user.email }} · {{ user.role }}</p>
                </div>
              </button>
            </div>
          </div>
        </div>

        <!-- Selected User -->
        <div v-if="selectedUser" class="mb-6 flex items-center justify-between rounded-lg bg-brand-50 px-4 py-3 dark:bg-brand-500/10">
          <div>
            <p class="text-sm font-medium text-brand-700 dark:text-brand-400">{{ selectedUser.name }}</p>
            <p class="text-xs text-brand-500">{{ selectedUser.email }} · {{ selectedUser.role }}</p>
          </div>
          <div class="flex items-center gap-2">
            <button
              @click="resetOverrides"
              :disabled="resetting"
              class="rounded-lg border border-error-300 px-3 py-1.5 text-xs font-medium text-error-600 hover:bg-error-50 disabled:opacity-50 transition"
            >
              {{ resetting ? 'Mereset...' : 'Reset Semua' }}
            </button>
            <button
              @click="clearUser"
              class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Ganti User
            </button>
          </div>
        </div>

        <!-- Loading -->
        <div v-if="loadingAccess" class="flex items-center justify-center py-10">
          <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
          </svg>
        </div>

        <!-- Empty state -->
        <div v-else-if="!selectedUser" class="py-10 text-center text-gray-400 text-sm">
          Pilih user di atas untuk mengatur hak akses menu.
        </div>

        <!-- Tree Menu + Override -->
        <div v-else class="space-y-4">
          <div
            v-for="group in groups"
            :key="group.id"
            class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden"
          >
            <!-- Group Header -->
            <div class="flex items-center gap-3 px-5 py-3 bg-gray-50 dark:bg-gray-800">
              <button @click="toggleGroup(group.id)" class="text-gray-400 hover:text-gray-600 transition">
                <svg
                  :class="['h-4 w-4 transition-transform duration-200', openGroups.includes(group.id) ? 'rotate-90' : '']"
                  xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
              </button>
              <span class="font-semibold text-sm text-gray-800 dark:text-white/90">{{ group.title }}</span>
            </div>

            <!-- Items -->
            <div v-show="openGroups.includes(group.id)" class="divide-y divide-gray-100 dark:divide-gray-800">
              <template v-for="item in group.items" :key="item.id">

                <!-- Parent Item -->
                <div class="flex items-center justify-between px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                  <div class="flex items-center gap-3">
                    <button
                      v-if="item.sub_items?.length"
                      @click="toggleItem(item.id)"
                      class="text-gray-400 hover:text-gray-600 transition"
                    >
                      <svg
                        :class="['h-3.5 w-3.5 transition-transform duration-200', openItems.includes(item.id) ? 'rotate-90' : '']"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                      >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                      </svg>
                    </button>
                    <div v-else class="w-3.5" />
                    <div>
                      <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ item.name }}</p>
                      <p v-if="item.path" class="text-xs text-gray-400 font-mono">{{ item.path }}</p>
                    </div>
                  </div>
                  <OverrideToggle :value="item.override" @change="(val) => setOverride(item.id, val)" />
                </div>

                <!-- Sub Items -->
                <div v-show="openItems.includes(item.id)" v-if="item.sub_items?.length">
                  <div
                    v-for="sub in item.sub_items"
                    :key="sub.id"
                    class="flex items-center justify-between pl-14 pr-5 py-2.5 bg-gray-50/50 dark:bg-gray-800/30 border-t border-gray-100 dark:border-gray-800"
                  >
                    <div>
                      <p class="text-sm text-gray-600 dark:text-gray-400">{{ sub.name }}</p>
                      <p v-if="sub.path" class="text-xs text-gray-400 font-mono">{{ sub.path }}</p>
                    </div>
                    <OverrideToggle :value="sub.override" @change="(val) => setOverride(sub.id, val)" />
                  </div>
                </div>

              </template>
            </div>
          </div>
        </div>

      </ComponentCard>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import OverrideToggle from '@/components/common/OverrideToggle.vue'

const currentPageTitle = ref('Manajemen Hak Akses')

const searchQuery = ref('')
const searchResults = ref([])
const selectedUser = ref(null)
const groups = ref([])
const loadingAccess = ref(false)
const resetting = ref(false)
const openGroups = ref([])
const openItems = ref([])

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
      const res = await axios.get('/admin/hak-akses/users', {
        params: { q: searchQuery.value }
      })
      if (res.data.success) searchResults.value = res.data.data || []
    } catch (e) {
      console.error('Gagal search user', e)
    }
  }, 300)
}

// Pilih user
const selectUser = async (user) => {
  selectedUser.value = user
  searchResults.value = []
  searchQuery.value = ''
  await loadAccess()
}

// Clear user
const clearUser = () => {
  selectedUser.value = null
  groups.value = []
  openGroups.value = []
  openItems.value = []
}

// Load akses
const loadAccess = async () => {
  loadingAccess.value = true
  try {
    const res = await axios.get(`/admin/hak-akses/users/${selectedUser.value.id}`)
    if (res.data.success) {
      groups.value = res.data.data.groups || []
      openGroups.value = groups.value.map(g => g.id)
    }
  } catch (e) {
    console.error('Gagal load akses', e)
  } finally {
    loadingAccess.value = false
  }
}

// Set override
const setOverride = async (menuItemId, value) => {
  // Update local dulu (optimistic)
  groups.value = groups.value.map(group => ({
    ...group,
    items: group.items.map(item => {
      if (item.id === menuItemId) return { ...item, override: value }
      if (item.sub_items?.length) {
        return {
          ...item,
          sub_items: item.sub_items.map(sub =>
            sub.id === menuItemId ? { ...sub, override: value } : sub
          )
        }
      }
      return item
    })
  }))

  // Sync ke API
  try {
    await axios.post(`/admin/hak-akses/users/${selectedUser.value.id}`, {
      menu_item_id: menuItemId,
      is_allowed: value === 'default' ? null : value === 'allowed',
    })
  } catch (e) {
    console.error('Gagal set override', e)
    // Kalau gagal, reload dari server
    await loadAccess()
  }
}

// Reset semua override
const resetOverrides = async () => {
  resetting.value = true
  try {
    await axios.delete(`/admin/hak-akses/users/${selectedUser.value.id}/reset`)
    await loadAccess()
  } catch (e) {
    console.error('Gagal reset override', e)
  } finally {
    resetting.value = false
  }
}

// Toggle accordion
const toggleGroup = (id) => {
  const idx = openGroups.value.indexOf(id)
  if (idx === -1) openGroups.value.push(id)
  else openGroups.value.splice(idx, 1)
}

const toggleItem = (id) => {
  const idx = openItems.value.indexOf(id)
  if (idx === -1) openItems.value.push(id)
  else openItems.value.splice(idx, 1)
}
</script>