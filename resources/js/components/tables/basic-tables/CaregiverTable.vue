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
      <button v-if="requestDeleteCount > 0"
        @click="toggleRequestDeleteFilter"
        :class="[
          'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium transition',
          filterRequestDelete
            ? 'bg-gray-600 text-white'
            : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600'
        ]">
        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
        Request Delete
        <span :class="[
          'inline-flex items-center justify-center rounded-full w-4 h-4 text-[10px] font-bold',
          filterRequestDelete ? 'bg-white text-gray-700' : 'bg-gray-300 text-gray-700 dark:bg-gray-500 dark:text-white'
        ]">{{ requestDeleteCount }}</span>
      </button>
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
        Tambah Caregiver
      </button>
    </div>

  </div>

  <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">

    <div class="max-w-full overflow-x-auto custom-scrollbar">
      <table class="min-w-full">
        <thead>
          <tr class="border-b border-gray-200 dark:border-gray-700">
            <th class="px-5 py-3 text-left sm:px-6 cursor-pointer select-none" @click="setSort('name')">
              <p class="inline-flex items-center font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                Caregiver <AppSortIcon field="name" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6 cursor-pointer select-none" @click="setSort('email')">
              <p class="inline-flex items-center font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                Email <AppSortIcon field="email" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">No. HP</p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6 cursor-pointer select-none" @click="setSort('profession')">
              <p class="inline-flex items-center font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                Profesi <AppSortIcon field="profession" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6 cursor-pointer select-none" @click="setSort('status')">
              <p class="inline-flex items-center font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                Status <AppSortIcon field="status" :sort-key="sortKey" :sort-dir="sortDir" />
              </p>
            </th>
            <th class="px-5 py-3 text-left sm:px-6">
              <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
          <tr v-for="(c, i) in paginatedItems" :key="c.user_id ?? i" class="border-t border-gray-100 dark:border-gray-800">
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 overflow-hidden rounded-full shrink-0">
                  <img :src="c.photo_profile || '/images/user/default.jpg'" :alt="c.name" class="w-full h-full object-cover" />
                </div>
                <span class="block font-medium text-gray-800 text-theme-sm dark:text-white/90">{{ c.name }}</span>
              </div>
            </td>
            <td class="px-5 py-4 sm:px-6"><p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ c.email || '-' }}</p></td>
            <td class="px-5 py-4 sm:px-6"><p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ c.phone || '-' }}</p></td>
            <td class="px-5 py-4 sm:px-6"><p class="text-gray-500 text-theme-sm dark:text-gray-400">{{ c.profession || '-' }}</p></td>
            <td class="px-5 py-4 sm:px-6">
              <span :class="[
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-theme-xs font-medium whitespace-nowrap',
                c.status === 'active'           ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400'
                : c.status === 'inactive'       ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400'
                : c.status === 'suspended'      ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
                : c.status === 'pending'        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                : c.status === 'request_delete' ? 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'
                : c.status === 'deleted'        ? 'bg-red-50 text-red-600 dark:bg-gray-700 dark:text-gray-300'
                : 'bg-gray-100 text-gray-600'
              ]">
                {{ c.status === 'active' ? 'Aktif' : c.status === 'inactive' ? 'Nonaktif' : c.status === 'suspended' ? 'Suspended' : c.status === 'pending' ? 'Pending' : c.status === 'request_delete' ? 'Request Delete' : c.status === 'deleted' ? 'Dihapus' : c.status }}
              </span>
            </td>
            <td class="px-5 py-4 sm:px-6">
              <div class="flex items-center gap-2">
                <button @click="$emit('view', c)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition" title="Lihat">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
                <template v-if="c.status !== 'deleted'">
                  <button @click="openEditModal(c)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition" title="Edit">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <button @click="$emit('delete', c)"
                  class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 transition" title="Hapus">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
                </template>
              </div>
            </td>
          </tr>
          <tr v-if="paginatedItems.length === 0">
            <td colspan="6" class="px-5 py-6 text-center text-gray-400 text-theme-sm">
              {{ search ? 'Tidak ada hasil untuk pencarian ini.' : 'Belum ada data caregiver.' }}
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

  <!-- ════ MODAL EDIT CAREGIVER ════ -->
  <Teleport to="body">
    <div v-if="showEditModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeEditModal" />
      <div class="relative z-10 mx-4 w-full max-w-2xl rounded-2xl bg-white shadow-xl dark:bg-gray-900 flex flex-col max-h-[90vh]">

        <!-- Header + Tab -->
        <div class="shrink-0 px-6 pt-6 pb-4 border-b border-gray-100 dark:border-gray-800">
          <div class="flex items-center justify-between mb-4">
            <div>
              <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Edit Caregiver</h3>
              <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ editTarget?.name }}</p>
            </div>
            <button @click="closeEditModal"
              class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.10] transition">
              <svg class="fill-current" width="16" height="16" viewBox="0 0 24 24">
                <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z"/>
              </svg>
            </button>
          </div>
          <!-- Tabs -->
          <div class="flex gap-1 bg-gray-100 dark:bg-gray-800 rounded-lg p-1 overflow-x-auto">
            <button v-for="tab in tabs" :key="tab.key" @click="activeTab = tab.key"
              :class="activeTab === tab.key
                ? 'bg-white dark:bg-gray-700 text-gray-800 dark:text-white/90 shadow-sm'
                : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300'"
              class="flex-1 rounded-md px-3 py-1.5 text-xs font-medium whitespace-nowrap transition">
              {{ tab.label }}
            </button>
          </div>
        </div>

        <!-- Body scroll -->
        <div class="overflow-y-auto flex-1 px-6 py-5">

          <!-- ── Tab: Informasi Personal ── -->
          <template v-if="activeTab === 'info'">
            <!-- Foto Profil -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Profil</label>
              <div class="flex items-center gap-4">
                <div class="shrink-0">
                  <div v-if="photoPreview" class="relative w-11 h-11">
                    <img :src="photoPreview" alt="Preview" class="w-11 h-11 rounded-full object-cover ring-2 ring-brand-200 dark:ring-brand-500/30" />
                    <button type="button" @click="photoPreview = null; infoForm.photo = null"
                      class="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-error-500 text-white hover:bg-error-600 transition">
                      <svg width="8" height="8" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                    </button>
                  </div>
                  <div v-else class="w-11 h-11 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center ring-2 ring-gray-100 dark:ring-gray-700">
                    <svg class="h-5 w-5 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                  </div>
                </div>
                <div class="flex-1 min-w-0">
                  <input @change="onPhotoChange" type="file" accept="image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
                  <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 5MB</p>
                </div>
              </div>
            </div>
            <!-- Nama -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap <span class="text-red-500">*</span></label>
              <input v-model="infoForm.name" type="text" placeholder="Nama lengkap" maxlength="60" :class="inputCls(infoErrors.name)" />
              <p v-if="infoErrors.name" class="mt-1.5 text-xs text-error-500">{{ infoErrors.name[0] }}</p>
            </div>
            <!-- Jenis Kelamin -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis Kelamin <span class="text-red-500">*</span></label>
              <div class="relative">
                <select v-model="infoForm.gender" :class="selectCls(infoErrors.gender, !!infoForm.gender)">
                  <option value="" disabled>Pilih jenis kelamin</option>
                  <option value="Laki-laki">Laki-laki</option>
                  <option value="Perempuan">Perempuan</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"><svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg></span>
              </div>
              <p v-if="infoErrors.gender" class="mt-1.5 text-xs text-error-500">{{ infoErrors.gender[0] }}</p>
            </div>
            <!-- Tempat Lahir -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tempat Lahir <span class="text-red-500">*</span></label>
              <input v-model="infoForm.birth_place" type="text" placeholder="Kota kelahiran" maxlength="50" :class="inputCls(infoErrors.birth_place)" />
              <p v-if="infoErrors.birth_place" class="mt-1.5 text-xs text-error-500">{{ infoErrors.birth_place[0] }}</p>
            </div>
            <!-- Tanggal Lahir -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tanggal Lahir <span class="text-red-500">*</span></label>
              <div class="relative">
                <flat-pickr
                  v-model="infoForm.birth_date"
                  :config="flatpickrConfig"
                  placeholder="Pilih tanggal lahir"
                  :class="inputCls(infoErrors.birth_date) + ' pr-11'"
                />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" />
                  </svg>
                </span>
              </div>
            </div>
            <!-- Email -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
              <input v-model="infoForm.email" type="email" placeholder="email@example.com" :class="inputCls(infoErrors.email)" />
              <p v-if="infoErrors.email" class="mt-1.5 text-xs text-error-500">{{ infoErrors.email[0] }}</p>
            </div>
            <!-- No HP -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. Handphone <span class="text-red-500">*</span></label>
              <div class="flex">
                <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">+62</span>
                <input v-model="infoForm.phone" type="text" placeholder="8xxxxxxxxxx" maxlength="13"
                  :class="[infoErrors.phone ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                    'h-11 flex-1 rounded-r-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90']" />
              </div>
              <p v-if="infoErrors.phone" class="mt-1.5 text-xs text-error-500">{{ infoErrors.phone[0] }}</p>
            </div>
            <!-- NIK -->
            <div class="mb-2">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">NIK <span class="text-red-500">*</span></label>
              <input v-model="infoForm.nik" type="text" placeholder="16 digit NIK" maxlength="16" :class="inputCls(infoErrors.nik)" />
              <p v-if="infoErrors.nik" class="mt-1.5 text-xs text-error-500">{{ infoErrors.nik[0] }}</p>
            </div>
            <div v-if="infoError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ infoError }}</div>
            <div class="mt-5 flex gap-3">
              <button type="button" @click="closeEditModal" :disabled="infoLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
              <button type="button" @click="confirmEditInfo" :disabled="infoLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="infoLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>

          <!-- ── Tab: Tentang Caregiver ── -->
          <template v-if="activeTab === 'tentang'">
            <!-- Profesi -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Profesi <span class="text-red-500">*</span></label>
              <div class="relative">
                <select v-model="tentangForm.profession" :class="selectCls(tentangErrors.profession, !!tentangForm.profession)">
                  <option value="" disabled>Pilih profesi</option>
                  <option v-for="p in profesiOptions" :key="p" :value="p">{{ p }}</option>
                </select>
                <span class="absolute right-4 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500"><svg class="stroke-current" width="18" height="18" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg></span>
              </div>
              <p v-if="tentangErrors.profession" class="mt-1.5 text-xs text-error-500">{{ tentangErrors.profession }}</p>
            </div>
            <!-- No. STR -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. STR</label>
              <input v-model="tentangForm.no_str" type="text" placeholder="Nomor STR" maxlength="16" :class="inputCls(false)" />
            </div>
            <!-- Tanggal Mulai Bekerja -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tanggal Mulai Bekerja
              </label>
              <div class="relative">
                <flat-pickr
                  v-model="tentangForm.start_working_date"
                  :config="flatpickrConfig"
                  placeholder="Pilih tanggal mulai bekerja"
                  :class="inputCls(false) + ' pr-11'"
                />
                <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                  <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" />
                  </svg>
                </span>
              </div>
            </div>
            <!-- Bidang Keahlian -->
            <div class="mb-4">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Bidang Keahlian <span class="text-red-500">*</span></label>
              <div class="min-h-[44px] w-full rounded-lg border border-gray-300 bg-transparent px-3 py-2 flex flex-wrap gap-1.5 focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 transition">
                <span v-for="k in tentangForm.bidang_keahlian" :key="k"
                  class="inline-flex items-center gap-1 rounded-full bg-brand-50 dark:bg-brand-500/10 border border-brand-200 dark:border-brand-500/30 px-2.5 py-0.5 text-xs font-medium text-brand-700 dark:text-brand-300">
                  {{ k }}
                  <button type="button" @click="removeKeahlian(k)" class="hover:text-error-500 transition-colors">
                    <svg width="10" height="10" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" /></svg>
                  </button>
                </span>
                <input v-model="keahlianInput" type="text" placeholder="Ketik, tekan Enter..."
                  @input="onKeahlianInput" @keydown.enter.prevent="addKeahlianFromInput"
                  @focus="onKeahlianInput" @blur="() => setTimeout(() => showKeahlianDropdown = false, 150)"
                  class="flex-1 min-w-[120px] bg-transparent text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none dark:text-white/90 dark:placeholder:text-white/30" />
              </div>
              <div v-if="showKeahlianDropdown && filteredKeahlian.length > 0"
                class="relative z-40 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto">
                <button v-for="k in filteredKeahlian" :key="k" type="button" @mousedown.prevent="addKeahlian(k)"
                  class="w-full px-4 py-2.5 text-left text-sm text-gray-700 dark:text-gray-300 hover:bg-brand-50 dark:hover:bg-brand-500/10 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">{{ k }}</button>
              </div>
            </div>
            <!-- Deskripsi -->
            <div class="mb-2">
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi</label>
              <textarea v-model="tentangForm.description" placeholder="Deskripsi singkat (opsional)" rows="3"
                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
            </div>
            <div v-if="tentangError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ tentangError }}</div>
            <div class="mt-5 flex gap-3">
              <button type="button" @click="closeEditModal" :disabled="tentangLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
              <button type="button" @click="confirmEditTentang" :disabled="tentangLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="tentangLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>

          <!-- ── Tab: Alamat ── -->
          <template v-if="activeTab === 'alamat'">
            <div class="space-y-4">
              <!-- Alamat Rumah -->
              <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Alamat Rumah</h4>
              <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Provinsi <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.home_province" type="text" placeholder="Provinsi" :class="inputCls(alamatErrors.home_province)" />
                  <p v-if="alamatErrors.home_province" class="mt-1 text-xs text-error-500">{{ alamatErrors.home_province }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kab / Kota <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.home_city" type="text" placeholder="Kab/Kota" :class="inputCls(alamatErrors.home_city)" />
                  <p v-if="alamatErrors.home_city" class="mt-1 text-xs text-error-500">{{ alamatErrors.home_city }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kecamatan <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.home_district" type="text" placeholder="Kecamatan" :class="inputCls(alamatErrors.home_district)" />
                  <p v-if="alamatErrors.home_district" class="mt-1 text-xs text-error-500">{{ alamatErrors.home_district }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kelurahan / Desa <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.home_sub_district" type="text" placeholder="Kelurahan/Desa" :class="inputCls(alamatErrors.home_sub_district)" />
                  <p v-if="alamatErrors.home_sub_district" class="mt-1 text-xs text-error-500">{{ alamatErrors.home_sub_district }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kode Pos <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.home_postal_code" type="text" placeholder="Kode Pos" maxlength="10" :class="inputCls(alamatErrors.home_postal_code)" />
                  <p v-if="alamatErrors.home_postal_code" class="mt-1 text-xs text-error-500">{{ alamatErrors.home_postal_code }}</p>
                </div>
                <div class="sm:col-span-2">
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Jalan / Alamat Lengkap <span class="text-red-500">*</span></label>
                  <textarea v-model="alamatForm.home_street_address" placeholder="Jl. ..." rows="2" maxlength="200"
                    :class="['w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', alamatErrors.home_street_address ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700']"></textarea>
                  <p v-if="alamatErrors.home_street_address" class="mt-1 text-xs text-error-500">{{ alamatErrors.home_street_address }}</p>
                </div>
              </div>

              <hr class="border-gray-100 dark:border-gray-800" />

              <!-- Alamat Kerja -->
              <div class="flex items-center justify-between">
                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-200">Alamat Kerja (Fasyankes)</h4>
                <label class="flex items-center gap-2 cursor-pointer select-none">
                  <div class="relative">
                    <input type="checkbox" v-model="sameAsHome" class="sr-only peer" />
                    <div class="h-4 w-4 rounded border-2 border-gray-300 dark:border-gray-600 peer-checked:border-brand-500 peer-checked:bg-brand-500 transition-colors flex items-center justify-center">
                      <svg v-if="sameAsHome" class="text-white" width="10" height="10" viewBox="0 0 12 12" fill="none"><path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                  </div>
                  <span class="text-xs text-gray-600 dark:text-gray-400">Sama dengan alamat rumah</span>
                </label>
              </div>
              <div :class="sameAsHome ? 'opacity-50 pointer-events-none' : ''" class="grid grid-cols-1 gap-4 sm:grid-cols-2 transition-opacity">
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Provinsi <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.work_province" type="text" placeholder="Provinsi" :class="inputCls(alamatErrors.work_province)" />
                  <p v-if="alamatErrors.work_province" class="mt-1 text-xs text-error-500">{{ alamatErrors.work_province }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kab / Kota <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.work_city" type="text" placeholder="Kab/Kota" :class="inputCls(alamatErrors.work_city)" />
                  <p v-if="alamatErrors.work_city" class="mt-1 text-xs text-error-500">{{ alamatErrors.work_city }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kecamatan <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.work_district" type="text" placeholder="Kecamatan" :class="inputCls(alamatErrors.work_district)" />
                  <p v-if="alamatErrors.work_district" class="mt-1 text-xs text-error-500">{{ alamatErrors.work_district }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kelurahan / Desa <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.work_sub_district" type="text" placeholder="Kelurahan/Desa" :class="inputCls(alamatErrors.work_sub_district)" />
                  <p v-if="alamatErrors.work_sub_district" class="mt-1 text-xs text-error-500">{{ alamatErrors.work_sub_district }}</p>
                </div>
                <div>
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Kode Pos <span class="text-red-500">*</span></label>
                  <input v-model="alamatForm.work_postal_code" type="text" placeholder="Kode Pos" maxlength="10" :class="inputCls(alamatErrors.work_postal_code)" />
                  <p v-if="alamatErrors.work_postal_code" class="mt-1 text-xs text-error-500">{{ alamatErrors.work_postal_code }}</p>
                </div>
                <div class="sm:col-span-2">
                  <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1 block">Nama & Alamat Fasyankes <span class="text-red-500">*</span></label>
                  <textarea v-model="alamatForm.work_street_address" placeholder="Nama dan alamat fasyankes" rows="2" maxlength="200"
                    :class="['w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30', alamatErrors.work_street_address ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700']"></textarea>
                  <p v-if="alamatErrors.work_street_address" class="mt-1 text-xs text-error-500">{{ alamatErrors.work_street_address }}</p>
                </div>
              </div>
            </div>
            <div v-if="alamatError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ alamatError }}</div>
            <div class="mt-5 flex gap-3">
              <button type="button" @click="closeEditModal" :disabled="alamatLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
              <button type="button" @click="confirmEditAlamat" :disabled="alamatLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="alamatLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>

          <!-- ── Tab: Berkas Dokumen ── -->
          <template v-if="activeTab === 'berkas'">
            <div class="mb-4">
              <label class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto KTP</label>
              <div class="flex flex-col items-center gap-3 mb-3">
                <div v-if="ktpPreview" class="relative group">
                  <img :src="ktpPreview" alt="Preview KTP" class="h-32 w-52 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
                </div>
                <div v-else class="h-32 w-52 rounded-lg bg-gray-100 dark:bg-gray-800 flex flex-col items-center justify-center gap-1 border border-dashed border-gray-300 dark:border-gray-700">
                  <svg class="h-8 w-8 text-gray-300 dark:text-gray-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0" /></svg>
                  <span class="text-xs text-gray-400">Belum ada foto KTP</span>
                </div>
              </div>
              <input @change="onKtpChange" type="file" accept="image/jpg,image/jpeg,image/png"
                class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
              <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 10MB</p>
              <p v-if="berkasErrors.ktp" class="mt-1.5 text-xs text-error-500">{{ berkasErrors.ktp }}</p>
            </div>
            <div v-if="berkasError" class="mb-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ berkasError }}</div>
            <div class="flex gap-3">
              <button type="button" @click="closeEditModal" :disabled="berkasLoading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
              <button type="button" @click="confirmEditBerkas" :disabled="berkasLoading"
                class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                <span v-if="berkasLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
                <span v-else>Simpan</span>
              </button>
            </div>
          </template>

          <!-- ── Tab: Kata Sandi ── -->
          <template v-if="activeTab === 'password'">
            <div v-if="passwordSuccess" class="mb-4 rounded-lg bg-success-50 px-4 py-3 text-sm text-success-600 dark:bg-success-500/10 dark:text-success-400 text-center">
              Kata sandi berhasil diubah.
            </div>
            <template v-else>
              <div class="mb-4">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Kata Sandi Baru <span class="text-red-500">*</span></label>
                <div class="relative">
                  <input :type="showPassword ? 'text' : 'password'" v-model="passwordForm.password" placeholder="Minimal 8 karakter"
                    @input="validatePassword" @blur="validatePassword"
                    :class="[passwordErrors.password ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      'h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90']" />
                  <span @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                    <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                    <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                  </span>
                </div>
                <p v-if="passwordErrors.password" class="mt-1.5 text-xs text-error-500">{{ passwordErrors.password }}</p>
              </div>
              <div class="mb-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Kata Sandi <span class="text-red-500">*</span></label>
                <div class="relative">
                  <input :type="showPasswordConfirm ? 'text' : 'password'" v-model="passwordForm.password_confirmation" placeholder="Ulangi kata sandi"
                    @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                    :class="[passwordErrors.password_confirmation ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      'h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90']" />
                  <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 z-30 cursor-pointer">
                    <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                    <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                  </span>
                </div>
                <p v-if="passwordErrors.password_confirmation" class="mt-1.5 text-xs text-error-500">{{ passwordErrors.password_confirmation }}</p>
              </div>
              <div v-if="passwordError" class="mt-3 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">{{ passwordError }}</div>
              <div class="mt-5 flex gap-3">
                <button type="button" @click="closeEditModal" :disabled="passwordLoading"
                  class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">Batal</button>
                <button type="button" @click="confirmResetPassword" :disabled="passwordLoading"
                  class="flex-1 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition">
                  <span v-if="passwordLoading" class="flex items-center justify-center gap-2"><svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>Menyimpan...</span>
                  <span v-else>Simpan</span>
                </button>
              </div>
            </template>
          </template>

        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, watch, computed, nextTick } from 'vue'
import axios from 'axios'
import { useDataTable } from '@/composables/useDataTable'
import AppPagination from '@/components/ui/AppPagination.vue'
import AppSortIcon from '@/components/ui/AppSortIcon.vue'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'
const props = defineProps({ items: { type: Array, default: () => [] } })
const emit  = defineEmits(['add', 'view', 'delete', 'updated'])
const flatpickrConfig = computed(() => ({
  locale: Indonesian,
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'd F Y',
  allowInput: false,
  maxDate: 'today',
}))
const filterRequestDelete = ref(false)

const requestDeleteCount = computed(() =>
  props.items.filter(c => c.status === 'request_delete').length
)

const toggleRequestDeleteFilter = () => {
  filterRequestDelete.value = !filterRequestDelete.value
  search.value = ''
}

const sourceItems = computed(() =>
  filterRequestDelete.value
    ? props.items.filter(c => c.status === 'request_delete')
    : props.items
)

const {
  search, sortKey, sortDir, currentPage, perPage,
  setSort, paginatedItems, totalPages, rangeStart, rangeEnd, visiblePages,
} = useDataTable(sourceItems, ['name', 'email', 'phone', 'profession'])

// ── Helpers ───────────────────────────────────────────────
const maxBirthDate = (() => { const d = new Date(); d.setFullYear(d.getFullYear() - 17); return d.toISOString().split('T')[0] })()
const profesiOptions   = ['Caregiver', 'Perawat', 'Dokter', 'Bidan', 'Fisioterapis']
const keahlianOptions  = ['Perawatan Lansia','Perawatan Pasca Operasi','Fisioterapi','Perawatan Luka','Perawatan Anak','Rehabilitasi','Perawatan Paliatif','Manajemen Obat','Perawatan Demensia','Perawatan Stroke','Perawatan Diabetes','Terapi Wicara']

const inputCls = (err) =>
  `h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 ${err ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'}`
const selectCls = (err, hasValue = true) =>
  `h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 disabled:opacity-50 dark:bg-gray-900 ${err ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'} ${hasValue ? 'text-gray-800 dark:text-white/90' : 'text-gray-400'}`

// ── Modal state ───────────────────────────────────────────
const showEditModal = ref(false)
const editTarget    = ref(null)
const activeTab     = ref('info')
const tabs = [
  { key: 'info',     label: 'Informasi Personal' },
  { key: 'tentang',  label: 'Tentang' },
  { key: 'alamat',   label: 'Alamat' },
  { key: 'berkas',   label: 'Berkas' },
  { key: 'password', label: 'Kata Sandi' },
]

// ── Info Personal ─────────────────────────────────────────
const infoLoading = ref(false)
const infoError   = ref('')
const infoErrors  = ref({})
const photoPreview = ref(null)
const infoForm = ref({ name: '', gender: '', birth_place: '', birth_date: '', email: '', phone: '', nik: '', photo: null })

const onPhotoChange = (e) => {
  const file = e.target.files[0]; if (!file) return
  infoForm.value.photo = file; photoPreview.value = URL.createObjectURL(file)
}

const validateInfo = () => {
  const e = {}
  if (!infoForm.value.name.trim()) e.name = 'Nama wajib diisi.'
  else if (infoForm.value.name.length < 3 || infoForm.value.name.length > 60)
    e.name = 'Panjang nama harus antara 3-60 karakter.'
  else if (!/^[a-zA-Z\s]+$/.test(infoForm.value.name)) e.name = 'Hanya huruf.'

  if (!infoForm.value.gender) e.gender = 'Wajib dipilih.'

  if (!infoForm.value.birth_place.trim()) e.birth_place = 'Wajib diisi.'
  else if (infoForm.value.birth_place.length < 3 || infoForm.value.birth_place.length > 50)
    e.birth_place = 'Panjang tempat lahir harus antara 3-50 karakter.'
  else if (!/^[a-zA-Z\s]+$/.test(infoForm.value.birth_place))
    e.birth_place = 'Tempat lahir tidak boleh berupa angka.'

  if (!infoForm.value.birth_date) { e.birth_date = 'Wajib diisi.' }

  else {
    const today = new Date(), birth = new Date(infoForm.value.birth_date)
    let age = today.getFullYear() - birth.getFullYear()
    const m = today.getMonth() - birth.getMonth()
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--
  }

  if (!infoForm.value.email.trim()) e.email = 'Email wajib diisi.'
  else if (infoForm.value.email.length < 5 || infoForm.value.email.length > 100)
    e.email = 'Email harus antara 5-100 karakter.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(infoForm.value.email))
    e.email = 'Format email tidak valid.'

  const p = infoForm.value.phone
  if (!p) e.phone = 'Wajib diisi.'
  else if (!/^\d+$/.test(p)) e.phone = 'Hanya angka.'
  else if (!p.startsWith('8')) e.phone = 'Harus diawali angka 8.'
  else if (p.length < 9 || p.length > 13) e.phone = 'Harus 9–13 digit.'
  if (!infoForm.value.nik) e.nik = 'NIK wajib diisi.'
  else if (!/^\d{16}$/.test(infoForm.value.nik)) e.nik = 'Harus 16 digit angka.'
  infoErrors.value = e
  return Object.keys(e).length === 0
}

const confirmEditInfo = async () => {
  if (!validateInfo()) return
  infoLoading.value = true; infoError.value = ''
  try {
    let res
    if (infoForm.value.photo) {
      const fd = new FormData()
      fd.append('name', infoForm.value.name.trim())
      fd.append('gender', infoForm.value.gender)
      fd.append('birth_place', infoForm.value.birth_place.trim())
      fd.append('birth_date', infoForm.value.birth_date)
      fd.append('email', infoForm.value.email.trim())
      fd.append('phone', '0' + infoForm.value.phone)
      fd.append('nik', infoForm.value.nik)
      fd.append('photo_profile', infoForm.value.photo)
      res = await axios.post(`/admin/caregivers/${editTarget.value.user_id}?_method=PATCH`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    } else {
      res = await axios.patch(`/admin/caregivers/${editTarget.value.user_id}`, {
        name: infoForm.value.name.trim(), gender: infoForm.value.gender,
        birth_place: infoForm.value.birth_place.trim(), birth_date: infoForm.value.birth_date,
        email: infoForm.value.email.trim(), phone: '0' + infoForm.value.phone, nik: infoForm.value.nik,
      })
    }
    emit('updated', res.data.data || res.data)
    showEditModal.value = false
  } catch (err) {
    if (err.response?.status === 422) infoErrors.value = err.response.data.errors || {}
    else infoError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { infoLoading.value = false }
}

// ── Tentang Caregiver ─────────────────────────────────────
const tentangLoading = ref(false)
const tentangError   = ref('')
const tentangErrors  = ref({})
const tentangForm    = ref({ profession: '', no_str: '', start_working_date: '', bidang_keahlian: [], description: '' })
const keahlianInput        = ref('')
const filteredKeahlian     = ref([])
const showKeahlianDropdown = ref(false)

const onKeahlianInput = () => {
  const q = keahlianInput.value.trim().toLowerCase()
  if (!q) { filteredKeahlian.value = []; return }
  filteredKeahlian.value = keahlianOptions.filter(k => k.toLowerCase().includes(q) && !tentangForm.value.bidang_keahlian.includes(k))
  showKeahlianDropdown.value = true
}
const addKeahlian = (k) => {
  if (!tentangForm.value.bidang_keahlian.includes(k)) tentangForm.value.bidang_keahlian.push(k)
  keahlianInput.value = ''; filteredKeahlian.value = []; showKeahlianDropdown.value = false
}
const addKeahlianFromInput = () => {
  const v = keahlianInput.value.trim()
  if (v && !tentangForm.value.bidang_keahlian.includes(v)) tentangForm.value.bidang_keahlian.push(v)
  keahlianInput.value = ''; filteredKeahlian.value = []; showKeahlianDropdown.value = false
}
const removeKeahlian = (k) => { tentangForm.value.bidang_keahlian = tentangForm.value.bidang_keahlian.filter(x => x !== k) }

const confirmEditTentang = async () => {
  tentangErrors.value = {}
  if (!tentangForm.value.profession) { tentangErrors.value.profession = 'Wajib dipilih.'; return }
  tentangLoading.value = true; tentangError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${editTarget.value.user_id}`, {
      profession: tentangForm.value.profession,
      no_str: tentangForm.value.no_str || undefined,
      bidang_keahlian: tentangForm.value.bidang_keahlian,
      description: tentangForm.value.description,
      start_working_date: tentangForm.value.start_working_date || undefined,
    })
    emit('updated', res.data.data || res.data)
    showEditModal.value = false
  } catch (err) {
    if (err.response?.status === 422) tentangErrors.value = err.response.data.errors || {}
    else tentangError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { tentangLoading.value = false }
}

// ── Alamat ────────────────────────────────────────────────
const alamatLoading = ref(false)
const alamatError   = ref('')
const alamatErrors  = ref({})
const sameAsHome    = ref(false)
const alamatForm    = ref({
  home_province: '', home_city: '', home_district: '', home_sub_district: '', home_postal_code: '', home_street_address: '',
  work_province: '', work_city: '', work_district: '', work_sub_district: '', work_postal_code: '', work_street_address: '',
})

watch(sameAsHome, (val) => {
  if (val) filterRequestDelete.value = false
  if (val) {
    alamatForm.value.work_province      = alamatForm.value.home_province
    alamatForm.value.work_city          = alamatForm.value.home_city
    alamatForm.value.work_district      = alamatForm.value.home_district
    alamatForm.value.work_sub_district  = alamatForm.value.home_sub_district
    alamatForm.value.work_postal_code   = alamatForm.value.home_postal_code
    alamatForm.value.work_street_address = alamatForm.value.home_street_address
  } else {
    alamatForm.value.work_province = ''; alamatForm.value.work_city = ''
    alamatForm.value.work_district = ''; alamatForm.value.work_sub_district = ''
    alamatForm.value.work_postal_code = ''; alamatForm.value.work_street_address = ''
  }
})

const confirmEditAlamat = async () => {
  alamatErrors.value = {}
  const f = alamatForm.value
  if (!f.home_province)       alamatErrors.value.home_province      = 'Wajib diisi.'
  if (!f.home_city)           alamatErrors.value.home_city          = 'Wajib diisi.'
  if (!f.home_district)       alamatErrors.value.home_district      = 'Wajib diisi.'
  if (!f.home_sub_district)   alamatErrors.value.home_sub_district  = 'Wajib diisi.'
  if (!f.home_postal_code)    alamatErrors.value.home_postal_code   = 'Wajib diisi.'
  if (!f.work_province)       alamatErrors.value.work_province      = 'Wajib diisi.'
  if (!f.work_city)           alamatErrors.value.work_city          = 'Wajib diisi.'
  if (!f.work_district)       alamatErrors.value.work_district      = 'Wajib diisi.'
  if (!f.work_sub_district)   alamatErrors.value.work_sub_district  = 'Wajib diisi.'
  if (!f.work_postal_code)    alamatErrors.value.work_postal_code   = 'Wajib diisi.'
  if (!f.home_street_address)
    alamatErrors.value.home_street_address = 'Wajib diisi.'
  else if (f.home_street_address.length < 10 || f.home_street_address.length > 200)
    alamatErrors.value.home_street_address = 'Panjang alamat rumah harus antara 10-200 karakter.'

  if (!f.work_street_address)
    alamatErrors.value.work_street_address = 'Wajib diisi.'
  else if (f.work_street_address.length < 10 || f.work_street_address.length > 200)
    alamatErrors.value.work_street_address = 'Panjang alamat kerja harus antara 10-200 karakter.'
  if (Object.keys(alamatErrors.value).length > 0) return
  alamatLoading.value = true; alamatError.value = ''
  try {
    const res = await axios.patch(`/admin/caregivers/${editTarget.value.user_id}`, f)
    emit('updated', res.data.data || res.data)
    showEditModal.value = false
  } catch (err) {
    if (err.response?.status === 422) alamatErrors.value = err.response.data.errors || {}
    else alamatError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { alamatLoading.value = false }
}

// ── Berkas ────────────────────────────────────────────────
const berkasLoading = ref(false)
const berkasError   = ref('')
const berkasErrors  = ref({})
const ktpFile       = ref(null)
const ktpPreview    = ref(null)

const onKtpChange = (e) => {
  const file = e.target.files[0]; if (!file) return
  if (!['image/jpeg', 'image/png'].includes(file.type)) { berkasErrors.value.ktp = 'Harus JPG atau PNG.'; return }
  if (file.size > 10 * 1024 * 1024) { berkasErrors.value.ktp = 'Maks 10MB.'; return }
  delete berkasErrors.value.ktp
  ktpFile.value = file; ktpPreview.value = URL.createObjectURL(file)
}

const confirmEditBerkas = async () => {
  berkasErrors.value = {}
  if (!ktpFile.value && !editTarget.value?.ktp) { berkasErrors.value.ktp = 'Pilih file KTP.'; return }
  if (!ktpFile.value) { showEditModal.value = false; return }
  berkasLoading.value = true; berkasError.value = ''
  try {
    const fd = new FormData(); fd.append('ktp', ktpFile.value)
    const res = await axios.post(`/admin/caregivers/${editTarget.value.user_id}?_method=PATCH`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    emit('updated', res.data.data || res.data)
    showEditModal.value = false
  } catch (err) {
    berkasError.value = err.response?.data?.message || 'Gagal menyimpan.'
  } finally { berkasLoading.value = false }
}

// ── Password ──────────────────────────────────────────────
const passwordLoading       = ref(false)
const passwordError         = ref('')
const passwordSuccess       = ref(false)
const passwordErrors        = ref({})
const showPassword          = ref(false)
const showPasswordConfirm   = ref(false)
const passwordForm          = ref({ password: '', password_confirmation: '' })

const validatePassword = () => {
  const v = passwordForm.value.password
  if (!v)                passwordErrors.value.password = 'Password wajib diisi.'
  else if (v.length < 8) passwordErrors.value.password = 'Minimal 8 karakter.'
  else                   delete passwordErrors.value.password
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

const parseBirthDate = (val) => {
  if (!val) return ''
  
  // Jika sudah format YYYY-MM-DD
  if (/^\d{4}-\d{2}-\d{2}/.test(val)) return val.slice(0, 10)
  
  // Jika format "24 Agustus 1999" atau "24 Agustus"
  const bulan = {
    'Januari':1,'Februari':2,'Maret':3,'April':4,'Mei':5,'Juni':6,
    'Juli':7,'Agustus':8,'September':9,'Oktober':10,'November':11,'Desember':12
  }
  const match = val.match(/(\d{1,2})\s+(\w+)(?:\s+(\d{4}))?/)
  if (match) {
    const d = match[1].padStart(2, '0')
    const m = String(bulan[match[2]] || 1).padStart(2, '0')
    const y = match[3] || new Date().getFullYear()
    return `${y}-${m}-${d}`
  }
  
  return ''
}

const confirmResetPassword = async () => {
  validatePassword(); validatePasswordConfirm()
  if (Object.keys(passwordErrors.value).length > 0) return
  passwordLoading.value = true; passwordError.value = ''; passwordSuccess.value = false
  try {
    await axios.post(`/admin/caregivers/${editTarget.value.user_id}/reset-password`, { password: passwordForm.value.password })
    passwordSuccess.value = true
    passwordForm.value = { password: '', password_confirmation: '' }
    setTimeout(() => { passwordSuccess.value = false; showEditModal.value = false }, 2000)
  } catch (err) {
    passwordError.value = err.response?.data?.message || 'Gagal mengubah kata sandi.'
  } finally { passwordLoading.value = false }
}

// ── Open / Close ──────────────────────────────────────────
const openEditModal = (c) => {
  editTarget.value = c
  activeTab.value  = 'info'

  const rawPhone = c.phone || ''
  infoForm.value = {
    name:        c.name        || '',
    gender:      c.gender      || '',
    birth_place: c.birth_place || '',
    birth_date:  '',
    email:       c.user?.email || c.email || '',
    phone:       rawPhone.startsWith('0') ? rawPhone.slice(1) : rawPhone,
    nik:         c.nik         || '',
    photo:       null,
  }
  photoPreview.value = c.photo_profile || null
  infoError.value  = ''; infoErrors.value  = {}

  tentangForm.value = {
    profession:      c.profession      || '',
    no_str:          c.no_str          || '',
    start_working_date: parseBirthDate(c.start_working_date || ''),
    bidang_keahlian: [...(c.bidang_keahlian || [])],
    description:     c.description     || '',
  }
  keahlianInput.value = ''; filteredKeahlian.value = []; showKeahlianDropdown.value = false
  tentangError.value = ''; tentangErrors.value = {}

  const ha = c.home_address || {}
  const wa = c.work_address || {}
  alamatForm.value = {
    home_province:       ha.province      || '',
    home_city:           ha.city          || '',
    home_district:       ha.district      || '',
    home_sub_district:   ha.sub_district  || '',
    home_postal_code:    ha.postal_code   || '',
    home_street_address: ha.street_address || '',
    work_province:       wa.province      || '',
    work_city:           wa.city          || '',
    work_district:       wa.district      || '',
    work_sub_district:   wa.sub_district  || '',
    work_postal_code:    wa.postal_code   || '',
    work_street_address: wa.street_address || '',
  }
  sameAsHome.value = false
  alamatError.value = ''; alamatErrors.value = {}

  ktpFile.value = null; ktpPreview.value = c.ktp || null
  berkasError.value = ''; berkasErrors.value = {}

  passwordForm.value = { password: '', password_confirmation: '' }
  passwordErrors.value = {}; passwordError.value = ''; passwordSuccess.value = false
  showPassword.value = false; showPasswordConfirm.value = false

  showEditModal.value = true
  nextTick(() => {
    infoForm.value.birth_date = parseBirthDate(c.birth_date)
  })
}

const closeEditModal = () => {
  if (infoLoading.value || tentangLoading.value || alamatLoading.value || berkasLoading.value || passwordLoading.value) return
  showEditModal.value = false
}


</script>