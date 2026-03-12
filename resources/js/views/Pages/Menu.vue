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

      <!-- Error -->
      <div v-else-if="error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ error }}
      </div>

      <template v-else>
        <ComponentCard title="Manajemen Menu">
          <!-- Tombol Tambah Group -->
          <div class="flex justify-end mb-5">
            <button
              @click="router.push('/menu/groups/add')"
              class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Tambah Group
            </button>
          </div>

          <!-- Tree Menu -->
          <div class="space-y-4">
            <div
              v-for="group in groups"
              :key="group.id"
              class="rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden"
            >
              <!-- Header Group -->
              <div class="flex items-center justify-between px-5 py-3 bg-gray-50 dark:bg-gray-800">
                <div class="flex items-center gap-3">
                  <button @click="toggleGroup(group.id)" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition">
                    <svg
                      :class="['h-4 w-4 transition-transform duration-200', openGroups.includes(group.id) ? 'rotate-90' : '']"
                      xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    >
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                  </button>
                  <div>
                    <span class="font-semibold text-sm text-gray-800 dark:text-white/90">{{ group.title }}</span>
                    <span class="ml-2 text-xs text-gray-400">Order: {{ group.order }}</span>
                  </div>
                  <span :class="[
                    'rounded-full px-2 py-0.5 text-xs font-medium',
                    group.is_active
                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                      : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                  ]">
                    {{ group.is_active ? 'Aktif' : 'Nonaktif' }}
                  </span>
                </div>
                <div class="flex items-center gap-2">
                  <!-- Tambah Item -->
                  <button
                    @click="router.push(`/menu/groups/${group.id}/items/add`)"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-600 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 transition"
                    title="Tambah Item"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Item
                  </button>
                  <!-- Edit Group -->
                  <button
                    @click="router.push(`/menu/groups/${group.id}/edit`)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                    title="Edit Group"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <!-- Hapus Group -->
                  <button
                    @click="handleDeleteGroupClick(group)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                    title="Hapus Group"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </div>
              </div>

              <!-- Items -->
              <div v-show="openGroups.includes(group.id)" class="divide-y divide-gray-100 dark:divide-gray-800">

                <!-- Empty state -->
                <div v-if="!group.items || group.items.length === 0" class="px-5 py-4 text-sm text-gray-400 text-center">
                  Belum ada item di group ini.
                </div>

                <template v-else>
                  <div v-for="item in group.items" :key="item.id">

                    <!-- Parent Item -->
                    <div class="flex items-center justify-between px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                      <div class="flex items-center gap-3">
                        <!-- Toggle sub jika ada -->
                        <button
                          v-if="item.sub_items && item.sub_items.length"
                          @click="toggleItem(item.id)"
                          class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition"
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
                          <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ item.name }}</span>
                            <span v-if="item.path" class="text-xs text-gray-400 font-mono">{{ item.path }}</span>
                            <span v-if="item.icon" class="text-xs text-gray-400">🔷 {{ item.icon }}</span>
                          </div>
                          <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-xs text-gray-400">Order: {{ item.order }}</span>
                            <span v-if="item.roles && item.roles.length" class="text-xs text-brand-500">
                              🔒 {{ item.roles.map(r => r.name).join(', ') }}
                            </span>
                          </div>
                        </div>
                      </div>

                      <div class="flex items-center gap-2">
                        <span :class="[
                          'rounded-full px-2 py-0.5 text-xs font-medium',
                          item.is_active
                            ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                            : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                        ]">
                          {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        <!-- Edit Item -->
                        <button
                          @click="router.push(`/menu/groups/${group.id}/items/${item.id}/edit`)"
                          class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                          title="Edit Item"
                        >
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                          </svg>
                        </button>
                        <!-- Hapus Item -->
                        <button
                          @click="handleDeleteItemClick(group, item)"
                          class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                          title="Hapus Item"
                        >
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                          </svg>
                        </button>
                      </div>
                    </div>

                    <!-- Sub Items -->
                    <div v-show="openItems.includes(item.id)" v-if="item.sub_items && item.sub_items.length">
                      <div
                        v-for="sub in item.sub_items"
                        :key="sub.id"
                        class="flex items-center justify-between pl-14 pr-5 py-2.5 bg-gray-50/50 dark:bg-gray-800/30 hover:bg-gray-50 dark:hover:bg-gray-800/50 border-t border-gray-100 dark:border-gray-800 transition"
                      >
                        <div>
                          <div class="flex items-center gap-2">
                            <span class="text-sm text-gray-600 dark:text-gray-400">{{ sub.name }}</span>
                            <span v-if="sub.path" class="text-xs text-gray-400 font-mono">{{ sub.path }}</span>
                            <span v-if="sub.is_new" class="rounded-full bg-blue-50 px-1.5 py-0.5 text-xs text-blue-600">new</span>
                            <span v-if="sub.is_pro" class="rounded-full bg-purple-50 px-1.5 py-0.5 text-xs text-purple-600">pro</span>
                          </div>
                          <div class="flex items-center gap-2 mt-0.5">
                            <span class="text-xs text-gray-400">Order: {{ sub.order }}</span>
                            <span v-if="sub.roles && sub.roles.length" class="text-xs text-brand-500">
                              🔒 {{ sub.roles.map(r => r.name).join(', ') }}
                            </span>
                          </div>
                        </div>
                        <div class="flex items-center gap-2">
                          <span :class="[
                            'rounded-full px-2 py-0.5 text-xs font-medium',
                            sub.is_active
                              ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                              : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                          ]">
                            {{ sub.is_active ? 'Aktif' : 'Nonaktif' }}
                          </span>
                          <button
                            @click="router.push(`/menu/groups/${group.id}/items/${sub.id}/edit`)"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                            title="Edit Sub Item"
                          >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                          </button>
                          <button
                            @click="handleDeleteItemClick(group, sub)"
                            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                            title="Hapus Sub Item"
                          >
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                          </button>
                        </div>
                      </div>
                    </div>

                  </div>
                </template>
              </div>
            </div>

            <!-- Empty state groups -->
            <div v-if="groups.length === 0" class="rounded-xl border border-gray-200 dark:border-gray-700 px-5 py-10 text-center text-gray-400 text-sm">
              Belum ada menu group. Klik "Tambah Group" untuk memulai.
            </div>
          </div>
        </ComponentCard>
      </template>
    </div>

    <!-- Modal Hapus Group -->
    <Teleport to="body">
      <div v-if="deleteGroupModal.show" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteGroupModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Menu Group</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus group
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteGroupModal.group?.title }}</span>?
              <br />Semua item di dalamnya juga akan terhapus.
            </p>
          </div>
          <div v-if="deleteGroupModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteGroupModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeDeleteGroupModal" :disabled="deleteGroupModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="button" @click="confirmDeleteGroup" :disabled="deleteGroupModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
              <span v-if="deleteGroupModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Modal Hapus Item -->
    <Teleport to="body">
      <div v-if="deleteItemModal.show" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteItemModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Menu Item</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus item
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteItemModal.item?.name }}</span>?
            </p>
          </div>
          <div v-if="deleteItemModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteItemModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button type="button" @click="closeDeleteItemModal" :disabled="deleteItemModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="button" @click="confirmDeleteItem" :disabled="deleteItemModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
              <span v-if="deleteItemModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const currentPageTitle = ref('Manajemen Menu')
const groups = ref([])
const loading = ref(true)
const error = ref('')
const openGroups = ref([])
const openItems = ref([])

// Toggle accordion group
const toggleGroup = (id) => {
  const idx = openGroups.value.indexOf(id)
  if (idx === -1) openGroups.value.push(id)
  else openGroups.value.splice(idx, 1)
}

// Toggle accordion item
const toggleItem = (id) => {
  const idx = openItems.value.indexOf(id)
  if (idx === -1) openItems.value.push(id)
  else openItems.value.splice(idx, 1)
}

// Load data
onMounted(async () => {
  try {
    const res = await axios.get('/admin/menu/groups')
    if (res.data.success) {
      groups.value = res.data.data || []
      // Auto expand semua group
      openGroups.value = groups.value.map(g => g.id)
    }
  } catch (e) {
    error.value = e.response?.data?.message || 'Gagal memuat data menu.'
  } finally {
    loading.value = false
  }
})

// ── Delete Group ──
const deleteGroupModal = ref({ show: false, group: null, loading: false, error: '' })

const handleDeleteGroupClick = (group) => {
  deleteGroupModal.value = { show: true, group, loading: false, error: '' }
}

const closeDeleteGroupModal = () => {
  if (deleteGroupModal.value.loading) return
  deleteGroupModal.value.show = false
}

const confirmDeleteGroup = async () => {
  deleteGroupModal.value.loading = true
  deleteGroupModal.value.error = ''
  try {
    await axios.delete(`/admin/menu/groups/${deleteGroupModal.value.group.id}`)
    groups.value = groups.value.filter(g => g.id !== deleteGroupModal.value.group.id)
    deleteGroupModal.value.show = false
  } catch (e) {
    deleteGroupModal.value.error = e.response?.data?.message || 'Gagal menghapus group.'
  } finally {
    deleteGroupModal.value.loading = false
  }
}

// ── Delete Item ──
const deleteItemModal = ref({ show: false, group: null, item: null, loading: false, error: '' })

const handleDeleteItemClick = (group, item) => {
  deleteItemModal.value = { show: true, group, item, loading: false, error: '' }
}

const closeDeleteItemModal = () => {
  if (deleteItemModal.value.loading) return
  deleteItemModal.value.show = false
}

const confirmDeleteItem = async () => {
  deleteItemModal.value.loading = true
  deleteItemModal.value.error = ''
  try {
    const { group, item } = deleteItemModal.value
    await axios.delete(`/admin/menu/groups/${group.id}/items/${item.id}`)
    // Reload data setelah hapus
    const res = await axios.get('/admin/menu/groups')
    if (res.data.success) groups.value = res.data.data || []
    deleteItemModal.value.show = false
  } catch (e) {
    deleteItemModal.value.error = e.response?.data?.message || 'Gagal menghapus item.'
  } finally {
    deleteItemModal.value.loading = false
  }
}
</script>