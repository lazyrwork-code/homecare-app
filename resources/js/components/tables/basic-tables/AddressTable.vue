<template>
  <div class="space-y-5 sm:space-y-6">

    <!-- Search User -->
    <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
      <div class="px-5 py-4 sm:px-6 border-b border-gray-200 dark:border-gray-700">
        <h3 class="text-sm font-semibold text-gray-700 dark:text-white/80">Pilih User</h3>
      </div>
      <div class="px-5 py-4 sm:px-6">

        <!-- User sudah dipilih -->
        <div v-if="selectedUser" class="flex items-center justify-between gap-4 rounded-lg border border-brand-300 bg-brand-50 px-4 py-3 dark:border-brand-700 dark:bg-brand-500/10">
          <div class="flex items-center gap-3">
            <img
              :src="selectedUser.profile_photo_url || '/images/user/default.jpg'"
              :alt="selectedUser.name"
              class="w-10 h-10 rounded-full object-cover"
            />
            <div>
              <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ selectedUser.name }}</p>
              <p class="text-xs text-gray-500 dark:text-gray-400">{{ selectedUser.email }}</p>
            </div>
          </div>
          <button
            type="button"
            @click="clearUser"
            class="shrink-0 text-gray-400 hover:text-error-500 transition-colors"
            title="Ganti user"
          >
            <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
              <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
            </svg>
          </button>
        </div>

        <!-- Search input -->
        <div v-else class="relative max-w-md">
          <div class="relative">
            <input
              v-model="userSearch.keyword"
              type="text"
              placeholder="Ketik nama atau email user..."
              @input="onUserSearchInput"
              @focus="onUserSearchInput"
              @blur="onUserSearchBlur"
              class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
            />
            <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
              <svg v-if="userSearch.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
              </svg>
              <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/>
              </svg>
            </span>
          </div>

          <!-- Dropdown hasil search -->
          <div
            v-if="userSearch.showDropdown && (userSearch.results.length > 0 || userSearch.keyword.length >= 2)"
            class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-60 overflow-y-auto"
            @mousedown="isMouseDownOnDropdown = true"
            @mouseup="isMouseDownOnDropdown = false"
          >
            <template v-if="userSearch.results.length > 0">
              <button
                v-for="user in userSearch.results"
                :key="user.id"
                type="button"
                @mousedown.prevent="selectUser(user)"
                class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0"
              >
                <div class="flex items-center gap-3">
                  <img
                    :src="user.profile_photo_url || '/images/user/default.jpg'"
                    :alt="user.name"
                    class="w-8 h-8 rounded-full object-cover shrink-0"
                  />
                  <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ user.name }}</p>
                    <p class="text-xs text-gray-500 truncate">{{ user.email }}</p>
                  </div>
                </div>
              </button>
            </template>
            <div v-else-if="!userSearch.loading" class="px-4 py-3 text-sm text-gray-400 text-center">
              User tidak ditemukan
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Tabel Alamat -->
    <template v-if="selectedUser">

      <!-- Loading -->
      <div v-if="addressLoading" class="flex items-center justify-center py-16">
        <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error -->
      <div v-else-if="addressError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ addressError }}
      </div>

      <!-- Tabel -->
      <!-- <div v-else class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]"> -->
        <div class="rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <!-- Header -->
        <div class="flex items-center justify-between px-5 py-4 sm:px-6 border-b border-gray-200 dark:border-gray-700">
          <div>
            <h3 class="text-sm font-semibold text-gray-700 dark:text-white/80">
              Daftar Alamat
              <span class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                {{ addresses.length }}
              </span>
            </h3>
            <p class="text-xs text-gray-400 mt-0.5">Milik: {{ selectedUser.name }}</p>
          </div>
          <button
            @click="$emit('add', selectedUser.id)"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Alamat
          </button>
        </div>

        <!-- Tabel -->
        <div class="max-w-full overflow-x-auto custom-scrollbar">
          <table class="min-w-full">
            <thead>
              <tr class="border-b border-gray-200 dark:border-gray-700">
                <th class="px-5 py-3 text-left sm:px-6">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Label</p>
                </th>
                <th class="px-5 py-3 text-left sm:px-6">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Alamat</p>
                </th>
                <th class="px-5 py-3 text-left sm:px-6">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Kota / Provinsi</p>
                </th>
                <th class="px-5 py-3 text-left sm:px-6">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Kode Pos</p>
                </th>
                <th class="px-5 py-3 text-left sm:px-6">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
                </th>
                <th class="px-5 py-3 text-left sm:px-6">
                  <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Action</p>
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
              <tr
                v-for="(a, i) in addresses"
                :key="i"
                class="border-t border-gray-100 dark:border-gray-800"
                :class="a.is_primary ? 'bg-brand-50/40 dark:bg-brand-500/5' : ''"
              >
                <!-- Label -->
                <td class="px-5 py-4 sm:px-6">
                  <p class="font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ a.label || '—' }}</p>
                </td>

                <!-- Alamat -->
                <td class="px-5 py-4 sm:px-6 max-w-xs">
                  <p class="text-gray-500 text-theme-sm dark:text-gray-400 line-clamp-2">
                    {{ a.street_address }}, {{ a.district }}, {{ a.sub_district }}
                  </p>
                  <p v-if="a.notes" class="text-xs text-gray-400 mt-0.5 line-clamp-1 italic">{{ a.notes }}</p>
                </td>

                <!-- Kota / Provinsi -->
                <td class="px-5 py-4 sm:px-6">
                  <p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ a.city }}</p>
                  <p class="text-xs text-gray-400">{{ a.province }}</p>
                </td>

                <!-- Kode Pos -->
                <td class="px-5 py-4 sm:px-6">
                  <p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ a.postal_code }}</p>
                </td>

                <!-- Status -->
                <td class="px-5 py-4 sm:px-6">
                  <span
                    v-if="a.is_primary"
                    class="rounded-full px-2 py-0.5 text-theme-xs font-medium bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500"
                  >
                    Utama
                  </span>
                  <span v-else class="text-gray-400 text-theme-xs">—</span>
                </td>

                <!-- Action -->
                <td class="px-5 py-4 sm:px-6">
                  <div class="flex items-center gap-2">
                    <!-- View -->
                    <button
                      @click="$emit('view', a, selectedUser.id)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 transition"
                      title="Lihat Detail"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </button>

                    <!-- Set Primary -->
                    <button
                      v-if="!a.is_primary"
                      @click="confirmSetPrimary(a)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 transition"
                      title="Jadikan Utama"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                      </svg>
                    </button>

                    <!-- Edit -->
                    <button
                      @click="$emit('edit', a, selectedUser.id)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                      title="Edit"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                      </svg>
                    </button>

                    <!-- Delete -->
                    <button
                      @click="confirmDelete(a)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                      title="Hapus"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>

              <!-- Empty state -->
              <tr v-if="addresses.length === 0">
                <td colspan="6" class="px-5 py-12 text-center">
                  <div class="flex flex-col items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-gray-300 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <p class="text-sm text-gray-400 dark:text-gray-500">Belum ada alamat untuk user ini</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Placeholder belum pilih user -->
    <div v-else class="flex flex-col items-center justify-center py-20 gap-3 text-gray-400">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 text-gray-200 dark:text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
      </svg>
      <p class="text-sm">Pilih user terlebih dahulu untuk melihat daftar alamat</p>
    </div>

    <!-- Modal Konfirmasi Delete -->
    <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white dark:bg-gray-900 rounded-xl shadow-lg p-6 w-full max-w-sm mx-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Hapus Alamat</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
          Yakin ingin menghapus alamat
          <span class="font-medium text-gray-800 dark:text-white">{{ deleteTarget?.label || deleteTarget?.street_address }}</span>?
          Tindakan ini tidak bisa dibatalkan.
        </p>
        <div class="flex justify-end gap-3">
          <button
            @click="showDeleteModal = false"
            class="px-4 py-2 text-sm rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition"
          >
            Batal
          </button>
          <button
            @click="handleDelete"
            :disabled="actionLoading"
            class="px-4 py-2 text-sm rounded-lg bg-red-500 text-white hover:bg-red-600 disabled:opacity-50 transition"
          >
            {{ actionLoading ? 'Menghapus...' : 'Hapus' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi Set Primary -->
    <div v-if="showPrimaryModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white dark:bg-gray-900 rounded-xl shadow-lg p-6 w-full max-w-sm mx-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Jadikan Alamat Utama</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
          Jadikan <span class="font-medium text-gray-800 dark:text-white">{{ primaryTarget?.label || primaryTarget?.street_address }}</span> sebagai alamat utama?
        </p>
        <div class="flex justify-end gap-3">
          <button
            @click="showPrimaryModal = false"
            class="px-4 py-2 text-sm rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition"
          >
            Batal
          </button>
          <button
            @click="handleSetPrimary"
            :disabled="actionLoading"
            class="px-4 py-2 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
          >
            {{ actionLoading ? 'Menyimpan...' : 'Ya, Jadikan Utama' }}
          </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router' 
import axios from 'axios'

const route = useRoute() 
const emit = defineEmits(['add', 'view', 'edit'])

// ───── User Search ─────
const selectedUser = ref(null)
const userSearch = ref({
  keyword: '',
  results: [],
  loading: false,
  showDropdown: false,
  debounceTimer: null,
})

onMounted(async () => {
  const userId = route.query.user_id
  if (!userId) return

  // Load user info
  try {
    const res = await axios.get(`/api/admin/users/${userId}`)
    const user = res.data?.user
    if (user) {
      selectedUser.value = user
      fetchAddresses(userId)
    }
  } catch (err) {
    console.error('Gagal load user dari query', err)
  }
})

const onUserSearchInput = () => {
  userSearch.value.showDropdown = true
  clearTimeout(userSearch.value.debounceTimer)
  if (userSearch.value.keyword.length < 2) {
    userSearch.value.results = []
    return
  }
  userSearch.value.debounceTimer = setTimeout(searchUsers, 400)
}

const isMouseDownOnDropdown = ref(false)

const onUserSearchBlur = () => {
  if (isMouseDownOnDropdown.value) return // 👈 skip blur kalau lagi klik dropdown
  userSearch.value.showDropdown = false
}

const searchUsers = async () => {
  userSearch.value.loading = true
  try {
    const res = await axios.get('/api/admin/users/search', {
      params: { search: userSearch.value.keyword, limit: 10 },
    })
    userSearch.value.results = res.data?.users ?? []
    userSearch.value.showDropdown = true // 👈 tambah ini
  } catch {
    userSearch.value.results = []
  } finally {
    userSearch.value.loading = false
  }
}
// const searchUsers = async () => {
//   userSearch.value.loading = true
//   try {
//     const res = await axios.get('/api/admin/users/search', {
//       params: { search: userSearch.value.keyword, limit: 10 },
//     })
//     userSearch.value.results = res.data?.users ?? []
//   } catch {
//     userSearch.value.results = []
//   } finally {
//     userSearch.value.loading = false
//   }
// }

const selectUser = (user) => {
  selectedUser.value = user
  userSearch.value.showDropdown = false
  userSearch.value.keyword = ''
  userSearch.value.results = []
  fetchAddresses(user.id)
}

const clearUser = () => {
  selectedUser.value = null
  addresses.value = []
  addressError.value = ''
}

// ───── Addresses ─────
const addresses = ref([])
const addressLoading = ref(false)
const addressError = ref('')

const fetchAddresses = async (userId) => {
  addressLoading.value = true
  addressError.value = ''
  try {
    const res = await axios.get(`/api/admin/users/${userId}/addresses`)
    addresses.value = res.data?.addresses ?? []
  } catch (err) {
    addressError.value = err.response?.data?.message || 'Gagal memuat alamat.'
  } finally {
    addressLoading.value = false
  }
}

// ───── Delete ─────
const showDeleteModal = ref(false)
const deleteTarget = ref(null)
const actionLoading = ref(false)

const confirmDelete = (a) => {
  deleteTarget.value = a
  showDeleteModal.value = true
}

const handleDelete = async () => {
  actionLoading.value = true
  try {
    await axios.delete(`/api/admin/addresses/${deleteTarget.value.id}`)
    addresses.value = addresses.value.filter((x) => x.id !== deleteTarget.value.id)
    if (deleteTarget.value.is_primary && addresses.value.length > 0) {
      addresses.value[0].is_primary = true
    }
    showDeleteModal.value = false
    deleteTarget.value = null
  } catch (err) {
    console.error('Failed to delete', err)
  } finally {
    actionLoading.value = false
  }
}

// ───── Set Primary ─────
const showPrimaryModal = ref(false)
const primaryTarget = ref(null)

const confirmSetPrimary = (a) => {
  primaryTarget.value = a
  showPrimaryModal.value = true
}

const handleSetPrimary = async () => {
  actionLoading.value = true
  try {
    await axios.patch(`/api/admin/addresses/${primaryTarget.value.id}`, { is_primary: true })
    addresses.value = addresses.value.map((x) => ({
      ...x,
      is_primary: x.id === primaryTarget.value.id,
    }))
    showPrimaryModal.value = false
    primaryTarget.value = null
  } catch (err) {
    console.error('Failed to set primary', err)
  } finally {
    actionLoading.value = false
  }
}
</script>