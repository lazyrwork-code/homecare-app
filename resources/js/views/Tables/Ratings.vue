<!-- src/views/Tables/Ratings.vue -->
<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Data Rating">

        <!-- Toolbar -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
          <div class="relative">
            <input
              v-model="search"
              @input="onSearch"
              type="text"
              placeholder="Cari pengguna, caregiver, atau kategori..."
              class="h-9 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 sm:w-72"
            />
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
              </svg>
            </span>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
          <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
              <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Pengguna</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Caregiver</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Kategori</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Bintang</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Komentar</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Order</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Tanggal</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">

                <!-- Loading -->
                <tr v-if="tableLoading">
                  <td colspan="8" class="px-5 py-10 text-center">
                    <div class="flex items-center justify-center">
                      <svg class="animate-spin h-6 w-6 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                      </svg>
                    </div>
                  </td>
                </tr>

                <!-- Data -->
                <tr
                  v-else
                  v-for="item in items"
                  :key="item.id"
                  class="border-t border-gray-100 dark:border-gray-800"
                >
                  <td class="px-5 py-4">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                      {{ item.reviewer?.name ?? '-' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-800 dark:text-white/90">
                      {{ item.reviewee?.name ?? '-' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                      {{ item.rating_category?.category_name ?? '-' }}
                    </span>
                  </td>
                  <td class="px-5 py-4">
                    <div class="flex items-center gap-0.5">
                      <template v-for="star in 5" :key="star">
                        <svg
                          class="h-4 w-4"
                          :class="star <= item.rating ? 'text-yellow-400' : 'text-gray-300 dark:text-gray-600'"
                          xmlns="http://www.w3.org/2000/svg"
                          viewBox="0 0 24 24"
                          fill="currentColor"
                        >
                          <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
                        </svg>
                      </template>
                      <span class="ml-1 text-xs text-gray-500 dark:text-gray-400">({{ item.rating }})</span>
                    </div>
                  </td>
                  <td class="px-5 py-4 max-w-xs">
                    <p class="text-sm text-gray-500 dark:text-gray-400 truncate">
                      {{ item.review || '-' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm font-mono text-gray-500 dark:text-gray-400">
                      #{{ item.order?.id ?? '-' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ item.created_at }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <button
                      @click="openDelete(item)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                      title="Hapus"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                    </button>
                  </td>
                </tr>

                <!-- Empty -->
                <tr v-if="!tableLoading && items.length === 0">
                  <td colspan="8" class="px-5 py-10 text-center text-sm text-gray-400">
                    Belum ada data rating.
                  </td>
                </tr>

              </tbody>
            </table>
          </div>
        </div>

        <!-- Pagination -->
        <div v-if="pagination.last_page > 1" class="flex items-center justify-between mt-4">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            Menampilkan {{ pagination.from }}–{{ pagination.to }} dari {{ pagination.total }} data
          </p>
          <div class="flex gap-1">
            <button
              @click="goToPage(pagination.current_page - 1)"
              :disabled="pagination.current_page === 1"
              class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 disabled:opacity-40 dark:border-gray-700 dark:text-gray-400"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
              </svg>
            </button>
            <button
              v-for="page in visiblePages"
              :key="page"
              @click="goToPage(page)"
              :class="[
                'inline-flex h-8 w-8 items-center justify-center rounded-lg text-sm transition',
                page === pagination.current_page
                  ? 'bg-brand-500 text-white'
                  : 'border border-gray-300 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400'
              ]"
            >
              {{ page }}
            </button>
            <button
              @click="goToPage(pagination.current_page + 1)"
              :disabled="pagination.current_page === pagination.last_page"
              class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 disabled:opacity-40 dark:border-gray-700 dark:text-gray-400"
            >
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
              </svg>
            </button>
          </div>
        </div>

      </ComponentCard>
    </div>

    <!-- Modal Hapus -->
    <Teleport to="body">
      <div v-if="deleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Rating</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus rating dari
              <span class="font-semibold text-gray-700 dark:text-gray-300">
                {{ deleteModal.item?.reviewer?.name ?? '-' }}
              </span>?
              Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>
          <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="closeDeleteModal"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="submitDelete"
              :disabled="deleteModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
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
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const currentPageTitle = ref('Data Rating')

const items        = ref([])
const tableLoading = ref(false)
const search       = ref('')
const perPage      = 10
const pagination   = ref({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0,
})

const visiblePages = computed(() => {
  const current = pagination.value.current_page
  const last    = pagination.value.last_page
  const pages   = []
  for (let i = Math.max(1, current - 2); i <= Math.min(last, current + 2); i++) {
    pages.push(i)
  }
  return pages
})

const fetchData = async (page = 1) => {
  tableLoading.value = true
  try {
    const res     = await axios.get('/admin/ratings', {
      params: { page, per_page: perPage, search: search.value || undefined },
    })
    const payload = res.data?.data

    items.value = payload?.data ?? []
    pagination.value = {
      current_page: payload?.meta?.current_page ?? 1,
      last_page:    payload?.meta?.last_page    ?? 1,
      from:         payload?.meta?.from         ?? 0,
      to:           payload?.meta?.to           ?? 0,
      total:        payload?.meta?.total        ?? 0,
    }
  } catch (e) {
    console.error(e)
    items.value = []
  } finally {
    tableLoading.value = false
  }
}

let searchTimer = null
const onSearch = () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => fetchData(1), 400)
}

const goToPage = (page) => {
  if (page < 1 || page > pagination.value.last_page) return
  fetchData(page)
}

const deleteModal = ref({ show: false, item: null, loading: false, error: '' })

const openDelete = (item) => {
  deleteModal.value = { show: true, item, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const submitDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/ratings/${deleteModal.value.item.id}`)
    deleteModal.value.show = false
    await fetchData(pagination.value.current_page)
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message ?? 'Gagal menghapus data, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

onMounted(() => fetchData(1))
</script>