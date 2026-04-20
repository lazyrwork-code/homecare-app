<template>
  <!-- Toolbar -->
  <div class="flex items-center justify-between px-5 py-1 sm:px-6 gap-3">
    
    <!-- Kiri: Per Page -->
    <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 shrink-0">
      <span>Tampilkan</span>
      <select
        :value="perPage"
        @change="perPage = Number($event.target.value); currentPage = 1"
        class="h-7 rounded-lg border border-gray-300 bg-transparent px-2 text-sm text-gray-700 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
      >
        <option :value="5">5</option>
        <option :value="10">10</option>
        <option :value="25">25</option>
        <option :value="50">50</option>
      </select>
      <span>data</span>
    </div>

    <!-- Kanan: Search + Tambah -->
    <div class="flex items-center gap-3">
      <div class="relative w-full sm:w-72">
        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z" />
          </svg>
        </span>
        <input
          v-model="search"
          type="text"
          placeholder="Cari . . . "
          class="h-7 w-full rounded-lg border border-gray-300 bg-transparent pl-9 pr-4 text-xs text-gray-700 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        />
      </div>

      <button
        @click="$emit('add')"
        class="inline-flex shrink-0 items-center gap-2 px-2 py-1 text-xs font-medium rounded-lg bg-blue-600 text-white hover:bg-blue-700 transition"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        Tambah Admin
      </button>
    </div>

  </div>
  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
  

    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6" @click="setSort('email')"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Admin <AppSortIcon field="name" :sort-key="sortKey" :sort-dir="sortDir" /></p></th>
            <th class="px-5 py-3 text-left sm:px-6" @click="setSort('username')"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Username <AppSortIcon field="username" :sort-key="sortKey" :sort-dir="sortDir" /></p></th>
            <th class="px-5 py-3 text-left sm:px-6" @click="setSort('role')"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Jabatan <AppSortIcon field="role" :sort-key="sortKey" :sort-dir="sortDir" /></p></th>
            <th class="px-5 py-3 text-left sm:px-6" @click="setSort('region_name')"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Wilayah <AppSortIcon field="region" :sort-key="sortKey" :sort-dir="sortDir" /></p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p></th>
            <th class="px-5 py-3 text-left sm:px-6"><p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Action</p></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          <tr v-for="(u, idx) in paginatedItems" :key="u.id ?? idx" class="border-t border-gray-100 dark:border-gray-800">

            <!-- Nama -->
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 overflow-hidden rounded-full shrink-0">
                  <img
                    :src="u.profile_photo_url || '/images/user/default.png'"
                    :alt="u.name"
                    class="w-full h-full object-cover"
                  />
                </div>
                <span class="block font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ u.name }}</span>
              </div>
            </td>

            <!-- Username -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ u.username || '-' }}</p>
            </td>

            <!-- Jabatan -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ u.role || '-' }}</p>
            </td>

            <!-- Wilayah -->
            <td class="px-5 py-4 sm:px-6">
              <p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ u.region_name || '-' }}</p>
            </td>

            <!-- Status -->
            <td class="px-5 py-4 sm:px-6">
              <span
                :class="{
                  'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500': u.status === 'active',
                  'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400': u.status === 'inactive',
                  'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400': u.status === 'deleted',
                }"
                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
              >
                {{ u.status === 'active' ? 'Aktif' : u.status === 'deleted' ? 'Dihapus' : 'Nonaktif' }}
              </span>
            </td>

            <!-- Action -->
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-2">
                <button
                  @click="$emit('view', u)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                  title="Lihat"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
                <template v-if="u.status !== 'deleted'">
                  <!-- Tombol edit → buka modal -->
                  <button
                    @click="openEditModal(u)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                    title="Edit"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <button
                    @click="$emit('delete', u)"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition"
                    title="Hapus"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </template>
              </div>
            </td>

          </tr>

          <!-- Empty state -->
          <tr v-if="paginatedItems.length === 0">
            <td colspan="6" class="px-5 py-6 text-center text-gray-400 text-theme-sm">
              {{ search ? 'Tidak ada hasil untuk pencarian ini.' : 'Belum ada data admin.' }}
            </td>
          </tr>

        </tbody>
      </table>
    </div>
    <AppPagination
      :current-page="currentPage"
      :per-page="perPage"
      :total-pages="totalPages"
      :range-start="rangeStart"
      :range-end="rangeEnd"
      :total="sourceItems.length"
      :visible-pages="visiblePages"
      @go="currentPage = $event"
      @update:per-page="perPage = $event"
    />
  </div>

  <!-- ════════════════════════════════════════════════════
       Modal Ubah Data Personal Admin
  ═════════════════════════════════════════════════════ -->
  <Teleport to="body">
    <div v-if="showEditModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditModal" />
      <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">

        <!-- Header -->
        <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Ubah Data Personal Admin</h3>
              <!-- <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                {{ editTarget?.name }}
              </p> -->
            </div>
            <button @click="closeEditModal"
              class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
              <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
              </svg>
            </button>
          </div>

          <!-- Tab -->
          <div class="flex gap-1 mt-4 bg-gray-100 dark:bg-gray-800 rounded-lg p-1">
            <button
              @click="activeTab = 'profile'"
              :class="activeTab === 'profile'
                ? 'bg-white dark:bg-gray-700 text-gray-800 dark:text-white/90 shadow-sm'
                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
              class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium transition">
              Informasi Personal
            </button>
            <button
              @click="activeTab = 'password'"
              :class="activeTab === 'password'
                ? 'bg-white dark:bg-gray-700 text-gray-800 dark:text-white/90 shadow-sm'
                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
              class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium transition">
              Kata Sandi
            </button>
          </div>
        </div>

        <!-- Body scroll -->
        <div class="overflow-y-auto flex-1 px-6 py-5">

          <!-- ── Tab: Informasi Personal ── -->
          <template v-if="activeTab === 'profile'">

            <!-- Nama -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Nama <span class="text-red-500">*</span>
              </label>
              <input v-model="editForm.name" type="text" placeholder="Masukkan nama"
                @input="validateProfile" @blur="validateProfile"
                :class="editErrors.name
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editErrors.name" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editErrors.name) ? editErrors.name[0] : editErrors.name }}
              </p>
            </div>

            <!-- Username -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Username <span class="text-red-500">*</span>
              </label>
              <input v-model="editForm.username" type="text" placeholder="Masukkan username"
                @input="validateProfile" @blur="validateProfile"
                :class="editErrors.username
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editErrors.username" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editErrors.username) ? editErrors.username[0] : editErrors.username }}
              </p>
            </div>

            <!-- Jabatan -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Jabatan <span class="text-red-500">*</span>
              </label>
              <input v-model="editForm.role" type="text" placeholder="Jabatan" maxlength="50"
                @input="validateProfile" @blur="validateProfile"
                :class="editErrors.role
                  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              />
              <p v-if="editErrors.role" class="mt-1.5 text-xs text-error-500">
                {{ Array.isArray(editErrors.role) ? editErrors.role[0] : editErrors.role }}
              </p>
            </div>

            <!-- Wilayah Kerja -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Wilayah Kerja</label>
              <div v-if="selectedRegion"
                class="flex items-center gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-2.5 dark:border-brand-700 dark:bg-brand-500/10">
                <p class="flex-1 text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedRegion.name }}</p>
                <button type="button" @click="clearRegion" class="shrink-0 text-gray-400 hover:text-error-500 transition-colors">
                  <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                    <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                </button>
              </div>
              <div v-else class="relative">
                <input
                  v-model="regionKeyword" type="text" placeholder="Ketik nama wilayah..."
                  @input="onRegionInput" @focus="onRegionFocus" @blur="onRegionBlur"
                  class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                  <svg v-if="regionLoading" class="animate-spin h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z" />
                  </svg>
                </span>
                <div
                  v-if="regionDropdown && (regionResults.length > 0 || !regionLoading)"
                  class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto">
                  <template v-if="regionResults.length > 0">
                    <button
                      v-for="item in regionResults" :key="item.id" type="button"
                      @mousedown.prevent="selectRegion(item)"
                      class="w-full px-4 py-2.5 text-left text-sm text-gray-800 hover:bg-gray-50 dark:text-white/90 dark:hover:bg-gray-800 transition border-b border-gray-100 dark:border-gray-800 last:border-0">
                      {{ item.name }}
                    </button>
                  </template>
                  <div v-else-if="!regionLoading" class="px-4 py-3 text-sm text-gray-400 text-center">
                    Wilayah tidak ditemukan
                  </div>
                </div>
              </div>
            </div>

            <!-- Foto Profil -->
            <div class="mb-2">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Profil</label>
              <div class="flex items-center gap-4">
                <div class="shrink-0">
                  <div v-if="photoPreview" class="relative w-11 h-11">
                    <img :src="photoPreview" alt="Preview" class="w-11 h-11 rounded-full object-cover ring-2 ring-brand-200 dark:ring-brand-500/30" />
                    <!-- <button type="button" @click="photoPreview = null; editForm.photo = null"
                      class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition">
                      <svg width="8" height="8" viewBox="0 0 20 20" fill="none">
                        <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
                      </svg>
                    </button> -->
                  </div>
                  <div v-else class="w-11 h-11 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center ring-2 ring-gray-100 dark:ring-gray-700">
                    <svg class="h-5 w-5 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <input
                    @change="onPhotoChange" type="file" accept="image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                  />
                  <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 2MB</p>
                </div>
              </div>
            </div>

            <!-- Error umum -->
            <div v-if="editError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ editError }}
            </div>

            <!-- Tombol -->
            <div class="mt-5 flex gap-3">
              <button type="button" @click="closeEditModal" :disabled="editLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
                Batal
              </button>
              <button type="button" @click="confirmEditProfile" :disabled="editLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="editLoading" class="flex items-center justify-center gap-2">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  Menyimpan...
                </span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>

          <!-- ── Tab: Kata Sandi ── -->
          <template v-if="activeTab === 'password'">

            <!-- Kata Sandi Baru -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kata Sandi Baru</label>
              <div class="relative">
                <input
                  :type="showPassword ? 'text' : 'password'"
                  v-model="passwordForm.password"
                  placeholder="Minimal 8 karakter"
                  @input="validatePassword" @blur="validatePassword"
                  :class="passwordErrors.password
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <span @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                  <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                  <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                </span>
              </div>
              <p v-if="passwordErrors.password" class="mt-1.5 text-xs text-error-500">{{ passwordErrors.password }}</p>
            </div>

            <!-- Konfirmasi Kata Sandi -->
            <div class="mb-2">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Kata Sandi</label>
              <div class="relative">
                <input
                  :type="showPasswordConfirm ? 'text' : 'password'"
                  v-model="passwordForm.password_confirmation"
                  placeholder="Ulangi kata sandi"
                  @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                  :class="passwordErrors.password_confirmation
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90"
                />
                <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                  <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                  <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                </span>
              </div>
              <p v-if="passwordErrors.password_confirmation" class="mt-1.5 text-xs text-error-500">{{ passwordErrors.password_confirmation }}</p>
            </div>

            <!-- Success -->
            <div v-if="passwordSuccess" class="mt-3 rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400">
              Kata sandi berhasil diubah.
            </div>

            <!-- Error -->
            <div v-if="passwordError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ passwordError }}
            </div>

            <!-- Tombol -->
            <div class="mt-5 flex gap-3">
              <button type="button" @click="closeEditModal" :disabled="passwordLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
                Batal
              </button>
              <button type="button" @click="confirmResetPassword" :disabled="passwordLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="passwordLoading" class="flex items-center justify-center gap-2">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  Menyimpan...
                </span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>

        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, watch, computed } from 'vue'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'
import AppSortIcon from '@/components/ui/AppSortIcon.vue'

const props = defineProps({
  items: { type: Array, default: () => [] },
})

const emit = defineEmits(['view', 'edit', 'delete', 'add', 'updated'])

const sourceItems = computed(() => props.items)

const {
  search, sortKey, sortDir, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(sourceItems, ['name', 'username', 'role', 'region_name'])

// ── State ─────────────────────────────────────────────────
const showEditModal = ref(false)
const editTarget   = ref(null)
const activeTab    = ref('profile')

// Profile
const editLoading  = ref(false)
const editError    = ref('')
const editErrors   = ref({})
const photoPreview = ref(null)
const editForm     = ref({
  name: '', username: '', role: '', region_id: '', photo: null,
})

// Password
const passwordLoading      = ref(false)
const passwordError        = ref('')
const passwordSuccess      = ref(false)
const passwordErrors       = ref({})
const showPassword         = ref(false)
const showPasswordConfirm  = ref(false)
const passwordForm         = ref({ password: '', password_confirmation: '' })

// Region
const selectedRegion = ref(null)
const regionKeyword  = ref('')
const regionResults  = ref([])
const regionLoading  = ref(false)
const regionDropdown = ref(false)
let   regionTimer    = null

// ── Open / Close ──────────────────────────────────────────
const openEditModal = (u) => {
  editTarget.value  = u
  activeTab.value   = 'profile'
  editError.value   = ''
  editErrors.value  = {}
  photoPreview.value = u.profile_photo_url || null
  editForm.value = {
    name:      u.name      || '',
    username:  u.username  || '',
    role:      u.role      || '',
    region_id: u.region_id || '',
    photo:     null,
  }
  selectedRegion.value = u.region_id
    ? { id: u.region_id, name: u.region_name }
    : null
  regionKeyword.value  = ''
  regionResults.value  = []
  regionDropdown.value = false

  passwordForm.value    = { password: '', password_confirmation: '' }
  passwordErrors.value  = {}
  passwordError.value   = ''
  passwordSuccess.value = false
  showPassword.value         = false
  showPasswordConfirm.value  = false

  showEditModal.value = true
}

const closeEditModal = () => {
  if (editLoading.value || passwordLoading.value) return
  showEditModal.value = false
}

// ── Foto ──────────────────────────────────────────────────
const onPhotoChange = (e) => {
  const file = e.target.files[0]
  if (!file) return
  editForm.value.photo = file
  photoPreview.value   = URL.createObjectURL(file)
}

// ── Validasi Profile ──────────────────────────────────────
const validateProfile = () => {
  if (!editForm.value.name.trim())     editErrors.value.name     = 'Nama wajib diisi.'
  else                                 delete editErrors.value.name
  if (!editForm.value.username.trim()) editErrors.value.username = 'Username wajib diisi.'
  else                                 delete editErrors.value.username
  if (!editForm.value.role.trim())     editErrors.value.role     = 'Jabatan wajib diisi.'
  else                                 delete editErrors.value.role
}

// ── Submit Profile ────────────────────────────────────────
const confirmEditProfile = async () => {
  validateProfile()
  if (Object.keys(editErrors.value).length > 0) return
  editLoading.value = true
  editError.value   = ''
  try {
    const fd = new FormData()
    fd.append('name',     editForm.value.name.trim())
    fd.append('username', editForm.value.username.trim())
    fd.append('role',     editForm.value.role.trim())
    if (editForm.value.region_id) fd.append('region_id', editForm.value.region_id)
    if (editForm.value.photo)     fd.append('photo',     editForm.value.photo)
    const res = await axios.post(`/admin/admins/${editTarget.value.id}?_method=PATCH`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    emit('updated', res.data.data || res.data)
    showEditModal.value = false
  } catch (err) {
    if (err.response?.status === 422) editErrors.value = err.response.data.errors || {}
    else editError.value = err.response?.data?.message || 'Gagal menyimpan perubahan.'
  } finally {
    editLoading.value = false
  }
}

// ── Validasi Password ─────────────────────────────────────
const validatePassword = () => {
  const v = passwordForm.value.password
  if (!v) {
    passwordErrors.value.password = 'Password wajib diisi.'
  } else if (v.length < 8) {
    passwordErrors.value.password = 'Password minimal 8 karakter.'
  } else if (v.length > 20) {
    passwordErrors.value.password = 'Password maksimal 20 karakter.'
  } else if (!/[a-z]/.test(v)) {
    passwordErrors.value.password = 'Password harus mengandung huruf kecil.'
  } else if (!/[A-Z]/.test(v)) {
    passwordErrors.value.password = 'Password harus mengandung huruf kapital.'
  } else if (!/[0-9]/.test(v)) {
    passwordErrors.value.password = 'Password harus mengandung angka.'
  } else if (!/[^a-zA-Z0-9]/.test(v)) {
    passwordErrors.value.password = 'Password harus mengandung karakter khusus (contoh: !@#$%).'
  } else {
    delete passwordErrors.value.password
  }

  if (passwordForm.value.password_confirmation) validatePasswordConfirm()
}

const validatePasswordConfirm = () => {
  if (!passwordForm.value.password_confirmation)
    passwordErrors.value.password_confirmation = 'Wajib diisi.'
  else if (passwordForm.value.password_confirmation !== passwordForm.value.password)
    passwordErrors.value.password_confirmation = 'Password tidak cocok.'
  else
    delete passwordErrors.value.password_confirmation
}

// ── Submit Password ───────────────────────────────────────
const confirmResetPassword = async () => {
  validatePassword()
  validatePasswordConfirm()
  if (Object.keys(passwordErrors.value).length > 0) return
  passwordLoading.value = true
  passwordError.value   = ''
  passwordSuccess.value = false
  try {
    await axios.post(`/admin/admins/${editTarget.value.id}/reset-password`, {
      password: passwordForm.value.password,
    })
    passwordSuccess.value = true
    passwordForm.value    = { password: '', password_confirmation: '' }
    setTimeout(() => {
      passwordSuccess.value = false
      showEditModal.value   = false
    }, 2000)
  } catch (err) {
    passwordError.value = err.response?.data?.message || 'Gagal mengubah kata sandi.'
  } finally {
    passwordLoading.value = false
  }
}

// ── Region ────────────────────────────────────────────────
const onRegionFocus = async () => {
  regionDropdown.value = true
  if (regionResults.value.length === 0) await searchRegion()
}

const onRegionInput = () => {
  regionDropdown.value     = true
  selectedRegion.value     = null
  editForm.value.region_id = ''
  clearTimeout(regionTimer)
  regionTimer = setTimeout(searchRegion, 400)
}

const onRegionBlur = () => {
  setTimeout(() => { regionDropdown.value = false }, 150)
}

const searchRegion = async () => {
  regionLoading.value = true
  try {
    const res = await axios.get('/admin/regions', {
      params: { keyword: regionKeyword.value, limit: 10 },
    })
    regionResults.value = (res.data.data || []).filter(item => item && item.id)
  } catch {
    regionResults.value = []
  } finally {
    regionLoading.value = false
  }
}

const selectRegion = (item) => {
  selectedRegion.value     = item
  editForm.value.region_id = item.id
  regionDropdown.value     = false
  regionKeyword.value      = ''
  delete editErrors.value.region_id
}

const clearRegion = () => {
  selectedRegion.value     = null
  editForm.value.region_id = ''
  regionKeyword.value      = ''
  regionResults.value      = []
}
</script>