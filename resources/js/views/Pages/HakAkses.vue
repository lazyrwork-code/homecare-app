<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Manajemen Hak Akses">

        <!-- Pilih Role -->
        <div class="mb-6">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
            Pilih Role
          </label>
          <div class="relative">
            <input
              v-model="roleSearch"
              @focus="showRoleDropdown = true"
              @blur="setTimeout(() => showRoleDropdown = false, 150)"
              type="text"
              placeholder="Cari role..."
              class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2.5 text-sm text-gray-800 dark:text-white/90 focus:border-brand-500 focus:outline-none"
            />
            <div
              v-if="showRoleDropdown && filteredRoles.length"
              class="absolute z-10 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900"
            >
              <button
                v-for="role in filteredRoles"
                :key="role.id"
                @mousedown="selectRole(role)"
                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-800 transition"
              >
                <span class="font-medium text-gray-800 dark:text-white/90">{{ role.name }}</span>
              </button>
            </div>
          </div>

          <!-- Selected Role Badge -->
          <div v-if="selectedRole" class="mt-2 inline-flex items-center gap-2 rounded-lg bg-brand-50 dark:bg-brand-500/10 px-3 py-1.5">
            <span class="text-sm font-medium text-brand-600 dark:text-brand-400">{{ selectedRole.name }}</span>
            <button @click="clearRole" class="text-brand-400 hover:text-brand-600 transition">
              <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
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
        <div v-else-if="!selectedRole" class="py-10 text-center text-gray-400 text-sm">
          Pilih role di atas untuk mengatur hak akses menu.
        </div>

        <!-- Superadmin info -->
        <div
          v-else-if="selectedRole.slug === 'superadmin'"
          class="py-10 text-center text-sm text-brand-500 font-medium"
        >
          Superadmin memiliki akses penuh ke semua menu secara otomatis.
        </div>

        <!-- Tree Menu + Permission -->
        <div v-else class="space-y-4">

          <!-- Tombol Reset -->
          <div class="flex justify-end">
            <button
              @click="resetAccess"
              :disabled="resetting"
              class="rounded-lg border border-error-300 px-3 py-1.5 text-xs font-medium text-error-600 hover:bg-error-50 disabled:opacity-50 transition"
            >
              {{ resetting ? 'Mereset...' : 'Reset Semua' }}
            </button>
          </div>

          <div
            v-for="group in groups"
            :key="group.id"
            class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden"
          >
            <!-- Group Header -->
            <div class="flex items-center gap-3 px-5 py-3 bg-gray-100 dark:bg-gray-800">
              <button @click="toggleGroup(group.id)" class="text-gray-400 hover:text-gray-600 transition">
                <svg
                  :class="['h-4 w-4 transition-transform duration-200', openGroups.includes(group.id) ? 'rotate-90' : '']"
                  xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
              </button>
              <span class="font-bold text-sm text-gray-800 dark:text-white/90 uppercase tracking-wide">{{ group.title }}</span>
            </div>

            <!-- Items -->
            <div v-show="openGroups.includes(group.id)">
              <template v-for="item in group.items" :key="item.id">

                <!-- Parent Item -->
                <div class="border-t border-gray-100 dark:border-gray-800">
                  <!-- Header parent -->
                  <div
                    class="flex items-center justify-between px-5 py-3 bg-white dark:bg-gray-900 cursor-pointer"
                    @click="item.sub_items?.length && toggleItem(item.id)"
                  >
                    <div class="flex items-center gap-3">
                      <svg
                        v-if="item.sub_items?.length"
                        :class="['h-3.5 w-3.5 text-gray-400 transition-transform duration-200', openItems.includes(item.id) ? 'rotate-90' : '']"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                      >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                      </svg>
                      <div v-else class="w-3.5" />
                      <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-white/90">{{ item.name }}</p>
                        <p v-if="item.path" class="text-xs text-gray-400 font-mono">{{ item.path }}</p>
                      </div>
                    </div>

                    <!-- Permission inline kalau tidak ada sub_items -->
                    <div v-if="!item.sub_items?.length" class="flex items-center gap-4" @click.stop>
                      <PermissionToggle
                        v-for="perm in permList"
                        :key="perm.key"
                        :label="perm.label"
                        :modelValue="item.permissions?.[perm.key] ?? false"
                        @change="(val) => setPermission(item.id, perm.key, val, item.permissions)"
                      />
                    </div>
                  </div>

                  <!-- Sub Items -->
                  <div v-if="item.sub_items?.length" v-show="openItems.includes(item.id)">
                    <div
                      v-for="sub in item.sub_items"
                      :key="sub.id"
                      class="flex items-center justify-between pl-12 pr-5 py-3 bg-gray-50 dark:bg-gray-800/40 border-t border-gray-100 dark:border-gray-800"
                    >
                      <div>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ sub.name }}</p>
                        <p v-if="sub.path" class="text-xs text-gray-400 font-mono">{{ sub.path }}</p>
                      </div>
                      <div class="flex items-center gap-4">
                        <PermissionToggle
                          v-for="perm in permList"
                          :key="perm.key"
                          :label="perm.label"
                          :modelValue="sub.permissions?.[perm.key] ?? false"
                          @change="(val) => setPermission(sub.id, perm.key, val, sub.permissions)"
                        />
                      </div>
                    </div>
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
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import PermissionToggle from '@/components/common/PermissionToggle.vue'

const currentPageTitle = ref('Manajemen Hak Akses')

const roles = ref([])
const roleSearch = ref('')
const showRoleDropdown = ref(false)
const selectedRole = ref(null)
const groups = ref([])
const loadingAccess = ref(false)
const resetting = ref(false)
const openGroups = ref([])
const openItems = ref([])

const permList = [
  { key: 'read',   label: 'Read'   },
  { key: 'create', label: 'Create' },
  { key: 'update', label: 'Update' },
  { key: 'delete', label: 'Delete' },
]

const filteredRoles = computed(() =>
  roles.value.filter(r =>
    r.name.toLowerCase().includes(roleSearch.value.toLowerCase())
  )
)

onMounted(async () => {
  try {
    const res = await axios.get('/admin/hak-akses/roles')
    if (res.data.success) roles.value = res.data.data
  } catch (e) {
    console.error('Gagal load roles', e)
  }
})

const selectRole = (role) => {
  selectedRole.value = role
  roleSearch.value = ''
  showRoleDropdown.value = false
  if (role.slug === 'superadmin') return
  loadAccess()
}

const clearRole = () => {
  selectedRole.value = null
  groups.value = []
  openGroups.value = []
  openItems.value = []
}

const loadAccess = async () => {
  loadingAccess.value = true
  try {
    const res = await axios.get(`/admin/hak-akses/roles/${selectedRole.value.id}`)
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

const setPermission = async (menuItemId, permKey, value, currentPerms) => {
  const updatePerms = (perms) => ({ ...perms, [permKey]: value })

  groups.value = groups.value.map(group => ({
    ...group,
    items: group.items.map(item => {
      if (item.id === menuItemId) {
        return { ...item, permissions: updatePerms(item.permissions ?? {}) }
      }
      return {
        ...item,
        sub_items: item.sub_items?.map(sub =>
          sub.id === menuItemId
            ? { ...sub, permissions: updatePerms(sub.permissions ?? {}) }
            : sub
        )
      }
    })
  }))

  const newPerms = { ...(currentPerms ?? {}), [permKey]: value }
  try {
    await axios.post(`/admin/hak-akses/roles/${selectedRole.value.id}`, {
      menu_item_id: menuItemId,
      permissions: newPerms,
    })
  } catch (e) {
    console.error('Gagal set permission', e)
    await loadAccess()
  }
}

const resetAccess = async () => {
  resetting.value = true
  try {
    await axios.delete(`/admin/hak-akses/roles/${selectedRole.value.id}/reset`)
    await loadAccess()
  } catch (e) {
    console.error('Gagal reset', e)
  } finally {
    resetting.value = false
  }
}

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