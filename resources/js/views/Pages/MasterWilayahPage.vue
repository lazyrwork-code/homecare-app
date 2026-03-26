<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Master Data Wilayah">

        <!-- Tabs -->
        <div class="flex gap-1 rounded-xl bg-gray-100 p-1 dark:bg-gray-800 mb-6">
          <button
            v-for="tab in tabs"
            :key="tab.key"
            @click="switchTab(tab.key)"
            :class="[
              'flex-1 rounded-lg px-4 py-2 text-sm font-medium transition',
              activeTab === tab.key
                ? 'bg-white text-gray-800 shadow-sm dark:bg-gray-900 dark:text-white/90'
                : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'
            ]"
          >
            {{ tab.label }}
          </button>
        </div>

        <!-- Toolbar -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
          <div class="flex gap-2 flex-wrap">
            <!-- Search -->
            <div class="relative">
              <input
                v-model="search"
                @input="onSearch"
                type="text"
                placeholder="Cari nama atau kode..."
                class="h-9 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 sm:w-64"
              />
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z" />
                </svg>
              </span>
            </div>

            <!-- Filter Provinsi (untuk tab kabupaten, kecamatan, kelurahan) -->
            <select
              v-if="activeTab !== 'provinsi'"
              v-model="filterProvinsi"
              @change="onFilterProvinsi"
              class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
            >
              <option value="">Provinsi (Semua)</option>
              <option v-for="p in provinsiOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
            </select>

            <!-- Filter Kabupaten (untuk tab kecamatan & kelurahan, muncul setelah pilih provinsi) -->
            <select
              v-if="activeTab === 'kecamatan' || activeTab === 'kelurahan'"
              v-model="filterKabupaten"
              @change="onFilterKabupaten"
              :disabled="!filterProvinsi"
              class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 disabled:opacity-50"
            >
              <option value="">Kabupaten/Kota (Semua)</option>
              <option v-for="p in filterKabupatenOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
            </select>

            <!-- Filter Kecamatan (untuk tab kelurahan, muncul setelah pilih kabupaten) -->
            <select
              v-if="activeTab === 'kelurahan'"
              v-model="filterKecamatan"
              @change="onFilterKecamatan"
              :disabled="!filterKabupaten"
              class="h-9 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 disabled:opacity-50"
            >
              <option value="">Kecamatan (Semua)</option>
              <option v-for="p in filterKecamatanOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
            </select>
          </div>

          <button
            @click="openAdd"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Tambah {{ activeTabLabel }}
          </button>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
          <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
              <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Kode</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Kode BPS</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama</p>
                  </th>
                  <th v-if="activeTab !== 'provinsi'" class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">{{ parentLabel }}</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">

                <!-- Loading -->
                <tr v-if="tableLoading">
                  <td :colspan="activeTab !== 'provinsi' ? 5 : 4" class="px-5 py-10 text-center">
                    <div class="flex items-center justify-center">
                      <svg class="animate-spin h-6 w-6 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                      </svg>
                    </div>
                  </td>
                </tr>

                <!-- Data -->
                <tr v-else v-for="item in items" :key="item.id" class="border-t border-gray-100 dark:border-gray-800">
                  <td class="px-5 py-4">
                    <p class="text-sm font-mono text-gray-800 dark:text-white/90">{{ item.code }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm font-mono text-gray-500 dark:text-gray-400">{{ item.bps_code || '-' }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-800 dark:text-white/90">{{ item.name }}</p>
                  </td>
                  <td v-if="activeTab !== 'provinsi'" class="px-5 py-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ getParentName(item) }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <div class="flex items-center gap-2">
                      <button
                        @click="openEdit(item)"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                        title="Edit"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                      </button>
                      <button
                        @click="openDelete(item)"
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

                <!-- Empty -->
                <tr v-if="!tableLoading && items.length === 0">
                  <td :colspan="activeTab !== 'provinsi' ? 5 : 4" class="px-5 py-10 text-center text-sm text-gray-400">
                    Belum ada data {{ activeTabLabel }}.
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

    <!-- Modal Tambah / Edit -->
    <Teleport to="body">
      <div v-if="formModal.show" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeFormModal" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-5">
            {{ formModal.isEdit ? 'Edit' : 'Tambah' }} {{ activeTabLabel }}
          </h3>

          <form @submit.prevent="submitForm" class="space-y-4">

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Kode <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.code"
                type="text"
                placeholder="Contoh: 35"
                :class="formErrors.code ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="formErrors.code" class="mt-1.5 text-xs text-error-500">{{ formErrors.code[0] ?? formErrors.code }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kode BPS</label>
              <input
                v-model="form.bps_code"
                type="text"
                placeholder="Opsional"
                class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Nama <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.name"
                type="text"
                :placeholder="`Nama ${activeTabLabel}`"
                :class="formErrors.name ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="formErrors.name" class="mt-1.5 text-xs text-error-500">{{ formErrors.name[0] ?? formErrors.name }}</p>
            </div>

            <!-- Kabupaten: pilih provinsi -->
            <div v-if="activeTab === 'kabupaten'">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Provinsi <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <select
                  v-model="form.provinsi_code"
                  :class="formErrors.provinsi_code ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                >
                  <option value="">-- Pilih Provinsi --</option>
                  <option v-for="p in provinsiOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
                </select>
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
              </div>
              <p v-if="formErrors.provinsi_code" class="mt-1.5 text-xs text-error-500">{{ formErrors.provinsi_code[0] ?? formErrors.provinsi_code }}</p>
            </div>

            <!-- Kecamatan: pilih provinsi → kabupaten -->
            <template v-if="activeTab === 'kecamatan'">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Provinsi <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select
                    v-model="form.provinsi_code"
                    class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="">-- Pilih Provinsi --</option>
                    <option v-for="p in provinsiOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </span>
                </div>
              </div>
              <div v-if="form.provinsi_code">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Kabupaten / Kota <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select
                    v-model="form.kabupaten_code"
                    :class="formErrors.kabupaten_code ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                    <option v-for="p in formKabupatenOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </span>
                </div>
                <p v-if="formErrors.kabupaten_code" class="mt-1.5 text-xs text-error-500">{{ formErrors.kabupaten_code[0] ?? formErrors.kabupaten_code }}</p>
              </div>
            </template>

            <!-- Kelurahan: pilih provinsi → kabupaten → kecamatan -->
            <template v-if="activeTab === 'kelurahan'">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Provinsi <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select
                    v-model="form.provinsi_code"
                    class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="">-- Pilih Provinsi --</option>
                    <option v-for="p in provinsiOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </span>
                </div>
              </div>
              <div v-if="form.provinsi_code">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Kabupaten / Kota <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select
                    v-model="form.kabupaten_code"
                    class="h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="">-- Pilih Kabupaten/Kota --</option>
                    <option v-for="p in formKabupatenOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </span>
                </div>
              </div>
              <div v-if="form.kabupaten_code">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Kecamatan <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                  <select
                    v-model="form.kecamatan_code"
                    :class="formErrors.kecamatan_code ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="">-- Pilih Kecamatan --</option>
                    <option v-for="p in formKecamatanOptions" :key="p.id" :value="p.code">{{ p.name }}</option>
                  </select>
                  <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                    <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                  </span>
                </div>
                <p v-if="formErrors.kecamatan_code" class="mt-1.5 text-xs text-error-500">{{ formErrors.kecamatan_code[0] ?? formErrors.kecamatan_code }}</p>
              </div>
            </template>

            <div v-if="formModal.error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ formModal.error }}
            </div>

            <div class="flex justify-end gap-3 pt-2">
              <button
                type="button"
                @click="closeFormModal"
                :disabled="formModal.loading"
                class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="formModal.loading"
                class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                {{ formModal.loading ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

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
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus {{ activeTabLabel }}</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.item?.name }}</span>?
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
              @click="confirmDelete"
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
import { ref, computed, onMounted, watch } from 'vue'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const currentPageTitle = ref('Master Data Wilayah')

// ── Tabs ──────────────────────────────────────────────────────────────────
const tabs = [
  { key: 'provinsi',  label: 'Provinsi' },
  { key: 'kabupaten', label: 'Kabupaten / Kota' },
  { key: 'kecamatan', label: 'Kecamatan' },
  { key: 'kelurahan', label: 'Kelurahan' },
]
const activeTab      = ref('provinsi')
const activeTabLabel = computed(() => tabs.find(t => t.key === activeTab.value)?.label ?? '')
const parentLabel    = computed(() => ({
  kabupaten: 'Provinsi',
  kecamatan: 'Kabupaten / Kota',
  kelurahan: 'Kecamatan',
}[activeTab.value] ?? ''))

// ── Data & Pagination ─────────────────────────────────────────────────────
const items        = ref([])
const tableLoading = ref(false)
const search       = ref('')
const pagination   = ref({ current_page: 1, last_page: 1, from: 0, to: 0, total: 0 })
const parentMap    = ref({})

const visiblePages = computed(() => {
  const current = pagination.value.current_page
  const last    = pagination.value.last_page
  const pages   = []
  for (let i = Math.max(1, current - 2); i <= Math.min(last, current + 2); i++) pages.push(i)
  return pages
})

const getParentName = (item) => {
  const code = item.provinsi_code ?? item.kabupaten_code ?? item.kecamatan_code
  return code ? (parentMap.value[code] ?? code) : '-'
}

// ── Provinsi Options (shared toolbar & form) ──────────────────────────────
const provinsiOptions = ref([])

const loadProvinsiOptions = async () => {
  try {
    const res = await axios.get('/admin/wilayah/provinsi', { params: { per_page: 999 } })
    provinsiOptions.value = res.data?.data?.data ?? res.data?.data ?? []
  } catch (e) {
    console.error('loadProvinsiOptions error:', e)
  }
}

// ── Toolbar Filter ────────────────────────────────────────────────────────
const filterProvinsi         = ref('')
const filterKabupaten        = ref('')
const filterKecamatan        = ref('')
const filterKabupatenOptions = ref([])
const filterKecamatanOptions = ref([])

const onFilterProvinsi = async () => {
  filterKabupaten.value        = ''
  filterKecamatan.value        = ''
  filterKabupatenOptions.value = []
  filterKecamatanOptions.value = []

  if (filterProvinsi.value && (activeTab.value === 'kecamatan' || activeTab.value === 'kelurahan')) {
    try {
      const res = await axios.get('/admin/wilayah/kabupaten', { params: { per_page: 999, parent_code: filterProvinsi.value } })
      filterKabupatenOptions.value = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
    } catch (e) { console.error(e) }
  }

  fetchData(1)
}

const onFilterKabupaten = async () => {
  filterKecamatan.value        = ''
  filterKecamatanOptions.value = []

  if (filterKabupaten.value && activeTab.value === 'kelurahan') {
    try {
      const res = await axios.get('/admin/wilayah/kecamatan', { params: { per_page: 999, parent_code: filterKabupaten.value } })
      filterKecamatanOptions.value = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
    } catch (e) { console.error(e) }
  }

  fetchData(1)
}

const onFilterKecamatan = () => fetchData(1)

// ── Fetch Table Data ──────────────────────────────────────────────────────
const fetchData = async (page = 1) => {
  tableLoading.value = true
  try {
    const params = { page, per_page: 15, search: search.value || undefined }

    if (activeTab.value === 'kabupaten' && filterProvinsi.value) {
      params.parent_code = filterProvinsi.value
    } else if (activeTab.value === 'kecamatan') {
      if (filterKabupaten.value)      params.parent_code   = filterKabupaten.value
      else if (filterProvinsi.value)  params.provinsi_code = filterProvinsi.value
    } else if (activeTab.value === 'kelurahan') {
      if (filterKecamatan.value)      params.parent_code    = filterKecamatan.value
      else if (filterKabupaten.value) params.kabupaten_code = filterKabupaten.value
      else if (filterProvinsi.value)  params.provinsi_code  = filterProvinsi.value
    }

    const res     = await axios.get(`/admin/wilayah/${activeTab.value}`, { params })
    const payload = res.data?.data ?? res.data

    items.value = payload?.data ?? []
    pagination.value = {
      current_page: payload?.meta?.current_page ?? 1,
      last_page:    payload?.meta?.last_page    ?? 1,
      from:         payload?.meta?.from         ?? 0,
      to:           payload?.meta?.to           ?? 0,
      total:        payload?.meta?.total        ?? 0,
    }

    // Build parentMap untuk nama di kolom tabel
    items.value.forEach(item => {
      const code = item.provinsi_code ?? item.kabupaten_code ?? item.kecamatan_code
      if (code && !parentMap.value[code]) parentMap.value[code] = code
    })
  } catch (e) {
    console.error(e)
    items.value = []
  } finally {
    tableLoading.value = false
  }
}

// ── Switch Tab ────────────────────────────────────────────────────────────
const switchTab = async (key) => {
  activeTab.value              = key
  search.value                 = ''
  filterProvinsi.value         = ''
  filterKabupaten.value        = ''
  filterKecamatan.value        = ''
  filterKabupatenOptions.value = []
  filterKecamatanOptions.value = []
  await fetchData(1)
}

// ── Search & Pagination ───────────────────────────────────────────────────
let searchTimer = null
const onSearch = () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => fetchData(1), 400)
}

const goToPage = (page) => {
  if (page < 1 || page > pagination.value.last_page) return
  fetchData(page)
}

// ── Form Modal ────────────────────────────────────────────────────────────
const formModal  = ref({ show: false, isEdit: false, loading: false, error: '' })
const formErrors = ref({})
const form       = ref({})
const editingId  = ref(null)

// ── Form Cascading Options (harus setelah form dideklarasikan) ────────────
const formKabupatenOptions = ref([])
const formKecamatanOptions = ref([])

watch(() => form.value?.provinsi_code, async (val) => {
  if (!form.value) return
  form.value.kabupaten_code  = ''
  form.value.kecamatan_code  = ''
  formKabupatenOptions.value = []
  formKecamatanOptions.value = []

  if (!val) return
  if (activeTab.value !== 'kecamatan' && activeTab.value !== 'kelurahan') return

  try {
    const res = await axios.get('/admin/wilayah/kabupaten', { params: { per_page: 999, parent_code: val } })
    formKabupatenOptions.value = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
  } catch (e) { console.error(e) }
})

watch(() => form.value?.kabupaten_code, async (val) => {
  if (!form.value) return
  form.value.kecamatan_code  = ''
  formKecamatanOptions.value = []

  if (!val) return
  if (activeTab.value !== 'kelurahan') return

  try {
    const res = await axios.get('/admin/wilayah/kecamatan', { params: { per_page: 999, parent_code: val } })
    formKecamatanOptions.value = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
  } catch (e) { console.error(e) }
})

// ── Form Methods ──────────────────────────────────────────────────────────
const resetForm = () => {
  form.value = {
    code:           '',
    bps_code:       '',
    name:           '',
    provinsi_code:  '',
    kabupaten_code: '',
    kecamatan_code: '',
  }
  formErrors.value       = {}
  editingId.value        = null
  formKabupatenOptions.value = []
  formKecamatanOptions.value = []
}

const openAdd = () => {
  resetForm()
  formModal.value = { show: true, isEdit: false, loading: false, error: '' }
}

const openEdit = async (item) => {
  resetForm()
  form.value = {
    code:           item.code,
    bps_code:       item.bps_code ?? '',
    name:           item.name,
    provinsi_code:  item.provinsi_code  ?? '',
    kabupaten_code: item.kabupaten_code ?? '',
    kecamatan_code: item.kecamatan_code ?? '',
  }
  editingId.value = item.id

  // Pre-load cascading options saat edit
  if (item.provinsi_code && (activeTab.value === 'kecamatan' || activeTab.value === 'kelurahan')) {
    try {
      const res = await axios.get('/admin/wilayah/kabupaten', { params: { per_page: 999, parent_code: item.provinsi_code } })
      formKabupatenOptions.value = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
    } catch (e) { console.error(e) }
  }

  if (item.kabupaten_code && activeTab.value === 'kelurahan') {
    try {
      const res = await axios.get('/admin/wilayah/kecamatan', { params: { per_page: 999, parent_code: item.kabupaten_code } })
      formKecamatanOptions.value = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
    } catch (e) { console.error(e) }
  }

  formModal.value = { show: true, isEdit: true, loading: false, error: '' }
}

const closeFormModal = () => {
  if (formModal.value.loading) return
  formModal.value.show = false
}

const submitForm = async () => {
  formModal.value.loading = true
  formModal.value.error   = ''
  formErrors.value        = {}

  try {
    if (formModal.value.isEdit) {
      await axios.put(`/admin/wilayah/${activeTab.value}/${editingId.value}`, form.value)
    } else {
      await axios.post(`/admin/wilayah/${activeTab.value}`, form.value)
    }
    formModal.value.show = false
    await fetchData(pagination.value.current_page)
  } catch (err) {
    if (err.response?.status === 422) {
      formErrors.value = err.response.data.errors ?? {}
    } else {
      formModal.value.error = err.response?.data?.message ?? 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    formModal.value.loading = false
  }
}

// ── Delete Modal ──────────────────────────────────────────────────────────
const deleteModal = ref({ show: false, item: null, loading: false, error: '' })

const openDelete = (item) => {
  deleteModal.value = { show: true, item, loading: false, error: '' }
}

const closeDeleteModal = () => {
  if (deleteModal.value.loading) return
  deleteModal.value.show = false
}

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`/admin/wilayah/${activeTab.value}/${deleteModal.value.item.id}`)
    deleteModal.value.show = false
    await fetchData(pagination.value.current_page)
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message ?? 'Gagal menghapus data, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

// ── Init ──────────────────────────────────────────────────────────────────
onMounted(async () => {
  await loadProvinsiOptions()
  await fetchData(1)
})
</script>