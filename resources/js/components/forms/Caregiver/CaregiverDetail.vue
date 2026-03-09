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

      <template v-else-if="caregiver">

        <!-- Header Card: Foto + Info Utama -->
        <ComponentCard>
          <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
            <!-- Foto Profil -->
            <div class="shrink-0">
              <img
                :src="caregiver.profile_photo_url || caregiver.profile_photo_path || '/images/user/default.jpg'"
                :alt="caregiver.name"
                class="w-24 h-24 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
              />
            </div>
            <!-- Info -->
            <div class="flex-1 text-center sm:text-left">
              <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ caregiver.name }}</h2>
              <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ caregiver.user?.email || caregiver.email }}</p>
              <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                  <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                  </svg>
                  {{ caregiver.profession }}
                </span>
                <span :class="[
                  'inline-flex items-center rounded-full px-3 py-1 text-xs font-medium',
                  caregiver.status === 'active'
                    ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                    : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
                ]">
                  {{ caregiver.status === 'active' ? 'Aktif' : caregiver.status }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                  {{ caregiver.gender === 'male' ? '♂ Laki-laki' : '♀ Perempuan' }}
                </span>
              </div>
            </div>
            <!-- Tombol Aksi -->
            <div class="flex gap-2 shrink-0">
              <button
                @click="$router.push(`/caregiver/${caregiver.id}/edit`)"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
                Edit
              </button>
              <!-- TOMBOL HAPUS BARU -->
              <button
                @click="showDeleteModal = true"
                class="inline-flex items-center gap-2 rounded-lg bg-error-500 px-4 py-2 text-sm font-medium text-white hover:bg-error-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                Hapus
              </button>
              <button
                @click="$router.push('/caregiver')"
                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Kembali
              </button>
            </div>
          </div>
        </ComponentCard>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

          <!-- Informasi Akun -->
          <ComponentCard title="Informasi Akun">
            <dl class="space-y-4">
              <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Email</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.user?.email || caregiver.email || '-' }}</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Data Diri -->
          <ComponentCard title="Data Diri">
            <dl class="space-y-4">
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">NIK</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 font-mono">{{ caregiver.nik || '-' }}</dd>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jenis Kelamin</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.gender === 'male' ? 'Laki-laki' : caregiver.gender === 'female' ? 'Perempuan' : '-' }}</dd>
                </div>
              </div>
              <div class="grid grid-cols-2 gap-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tempat Lahir</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.birth_place || '-' }}</dd>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tanggal Lahir</dt>
                  <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ formatDate(caregiver.birth_date) }}</dd>
                </div>
              </div>
              <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Profesi</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.profession || '-' }}</dd>
              </div>
              <div v-if="caregiver.description">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Deskripsi</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.description }}</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Alamat Rumah -->
          <ComponentCard title="Alamat Rumah">
            <dl class="space-y-4">
              <div>
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Alamat</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.home_address || '-' }}</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Tempat Kerja -->
          <ComponentCard title="Tempat Kerja (Fasyankes)">
            <dl class="space-y-4">
              <div v-if="caregiver.work_fasyankes_name">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama Fasyankes</dt>
                <dd class="mt-1 text-sm font-medium text-gray-800 dark:text-white/90">{{ caregiver.work_fasyankes_name }}</dd>
              </div>
              <div v-if="caregiver.work_fasyankes_type">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jenis Sarana</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90">{{ caregiver.work_fasyankes_type }}</dd>
              </div>
              <div v-if="caregiver.work_fasyankes_id">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Kode SatuSehat</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 font-mono">{{ caregiver.work_fasyankes_id }}</dd>
              </div>
              <div v-if="caregiver.work_address">
                <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Alamat</dt>
                <dd class="mt-1 text-sm text-gray-800 dark:text-white/90 leading-relaxed">{{ caregiver.work_address }}</dd>
              </div>
              <div v-if="!caregiver.work_fasyankes_name && !caregiver.work_address">
                <dd class="text-sm text-gray-400">-</dd>
              </div>
            </dl>
          </ComponentCard>

          <!-- Dokumen & Foto -->
          <ComponentCard title="Dokumen & Foto" class="sm:col-span-2">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">

              <!-- Foto Profil -->
              <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Foto Profil</p>
                <div v-if="caregiver.profile_photo_url || caregiver.profile_photo_path" class="relative group">
                  <img
                    :src="caregiver.profile_photo_url || caregiver.profile_photo_path"
                    alt="Foto Profil"
                    class="w-full h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  />
                  <a
                    :href="caregiver.profile_photo_url || caregiver.profile_photo_path"
                    target="_blank"
                    class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity"
                  >
                    <span class="text-white text-xs font-medium">Lihat Penuh</span>
                  </a>
                </div>
                <p v-else class="text-sm text-gray-400">-</p>
              </div>

              <!-- Foto KTP -->
              <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Foto KTP</p>
                <div v-if="caregiver.ktp_photo_url || caregiver.ktp_photo_path" class="relative group">
                  <img
                    :src="caregiver.ktp_photo_url || caregiver.ktp_photo_path"
                    alt="Foto KTP"
                    class="w-full h-40 object-cover rounded-lg border border-gray-200 dark:border-gray-700"
                  />
                  <a
                    :href="caregiver.ktp_photo_url || caregiver.ktp_photo_path"
                    target="_blank"
                    class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity"
                  >
                    <span class="text-white text-xs font-medium">Lihat Penuh</span>
                  </a>
                </div>
                <p v-else class="text-sm text-gray-400">-</p>
              </div>

              <!-- Dokumen -->
              <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Dokumen</p>
                <div v-if="caregiver.document_url || caregiver.document_path">
                  <!-- Kalau PDF/DOC: tampil link download -->
                  <a
                    :href="caregiver.document_url || caregiver.document_path"
                    target="_blank"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Buka Dokumen
                  </a>
                </div>
                <p v-else class="text-sm text-gray-400">-</p>
              </div>

            </div>
          </ComponentCard>

          <!-- Layanan yang Dikuasai -->
          <ComponentCard title="Layanan yang Dikuasai">
            <div class="space-y-3">
              <div
                v-for="service in allServices"
                :key="service.id"
                class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700"
              >
                <div>
                  <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ service.name }}</p>
                  <p class="text-xs text-gray-400 mt-0.5">{{ service.description || '-' }}</p>
                </div>
                <button
                  type="button"
                  @click="toggleService(service.id)"
                  :class="selectedServiceIds.includes(service.id) ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                  class="relative inline-flex h-6 w-11 items-center rounded-full transition"
                >
                  <span
                    :class="selectedServiceIds.includes(service.id) ? 'translate-x-6' : 'translate-x-1'"
                    class="inline-block h-4 w-4 transform rounded-full bg-white transition"
                  />
                </button>
              </div>

              <!-- Empty state -->
              <p v-if="allServices.length === 0" class="text-sm text-gray-400 text-center py-4">
                Belum ada layanan tersedia.
              </p>

              <div v-if="serviceToggleLoading" class="mt-3 text-xs text-gray-400 text-center animate-pulse">
                Menyimpan...
              </div>
            </div>

            <!-- Error -->
            <div v-if="serviceToggleError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ serviceToggleError }}
            </div>

            <!-- Tombol Simpan -->
            <div class="flex justify-end mt-5">
              <!-- <button
                @click="saveServices"
                :disabled="serviceToggleLoading"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-5 py-2.5 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                <svg v-if="serviceToggleLoading" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                {{ serviceToggleLoading ? 'Menyimpan...' : 'Simpan Pilihan' }}
              </button> -->
            </div>
          </ComponentCard>

          <!-- Harga Khusus Layanan -->
          <ComponentCard title="Harga Khusus Layanan">
            <!-- Tombol Tambah -->
            <div class="flex justify-end mb-4">
              <button
                @click="openAddPrice"
                class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Harga
              </button>
            </div>

            <!-- Tabel -->
            <div class="max-w-full overflow-x-auto">
              <table class="min-w-full">
                <thead>
                  <tr class="border-b border-gray-200 dark:border-gray-700">
                    <th class="px-4 py-3 text-left">
                      <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Layanan</p>
                    </th>
                    <th class="px-4 py-3 text-left">
                      <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Opsi</p>
                    </th>
                    <th class="px-4 py-3 text-left">
                      <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Harga Dasar</p>
                    </th>
                    <th class="px-4 py-3 text-left">
                      <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Harga Khusus</p>
                    </th>
                    <th class="px-4 py-3 text-left">
                      <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Action</p>
                    </th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                  <tr v-for="(price, i) in prices" :key="i" class="border-t border-gray-100 dark:border-gray-800">
                    <td class="px-4 py-4">
                      <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ price.service_option?.service?.name || '-' }}</p>
                    </td>
                    <td class="px-4 py-4">
                      <p class="text-sm text-gray-500 dark:text-gray-400">{{ price.service_option?.option_name || '-' }}</p>
                    </td>
                    <td class="px-4 py-4">
                      <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatPrice(price.service_option?.base_price) }}</p>
                    </td>
                    <td class="px-4 py-4">
                      <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ formatPrice(price.custom_price) }}</p>
                    </td>
                    <td class="px-4 py-4">
                      <div class="flex items-center gap-2">
                        <!-- Edit -->
                        <button
                          @click="openEditPrice(price)"
                          class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400 transition"
                          title="Edit"
                        >
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                          </svg>
                        </button>
                        <!-- Delete -->
                        <button
                          @click="openDeletePrice(price)"
                          class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                          title="Delete"
                        >
                          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                          </svg>
                        </button>
                      </div>
                    </td>
                  </tr>

                  <!-- Empty state -->
                  <tr v-if="prices.length === 0">
                    <td colspan="5" class="px-4 py-6 text-center text-gray-400 text-theme-sm">
                      Belum ada harga khusus.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </ComponentCard>
        </div>
      </template>

    </div>
    <!-- Modal Tambah/Edit Harga -->
    <Teleport to="body">
      <div
        v-if="priceModal.show"
        class="fixed inset-0 z-50 flex items-center justify-center"
      >
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closePriceModal" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-5">
            {{ priceModal.isEdit ? 'Edit Harga Khusus' : 'Tambah Harga Khusus' }}
          </h3>

          <form @submit.prevent="submitPrice" class="space-y-4">

            <!-- Pilih Opsi Layanan -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Opsi Layanan <span class="text-red-500">*</span>
              </label>
              <div class="relative z-20">
                <select
                  v-model="priceForm.service_option_id"
                  :disabled="priceModal.isEdit"
                  class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 disabled:opacity-50"
                >
                  <option value="" disabled>Pilih opsi layanan</option>
                  <optgroup
                    v-for="service in serviceOptions"
                    :key="service.id"
                    :label="service.name"
                  >
                    <option
                      v-for="opt in service.options"
                      :key="opt.id"
                      :value="opt.id"
                    >
                      {{ opt.option_name }} — {{ formatPrice(opt.base_price) }}
                    </option>
                  </optgroup>
                </select>
                <span class="absolute z-30 text-gray-700 -translate-y-1/2 pointer-events-none right-4 top-1/2 dark:text-gray-400">
                  <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                </span>
              </div>
              <p v-if="priceErrors.service_option_id" class="mt-1.5 text-theme-xs text-error-500">{{ priceErrors.service_option_id }}</p>
            </div>

            <!-- Harga Khusus -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Harga Khusus <span class="text-red-500">*</span>
              </label>
              <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500">Rp</span>
                <input
                  v-model="priceForm.custom_price"
                  type="number"
                  min="0"
                  placeholder="0"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent pl-10 pr-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
              </div>
              <!-- Info harga dasar -->
              <p v-if="selectedBasePrice" class="mt-1 text-xs text-gray-400">
                Harga dasar: {{ formatPrice(selectedBasePrice) }} (tidak boleh kurang dari ini)
              </p>
              <p v-if="priceErrors.custom_price" class="mt-1.5 text-theme-xs text-error-500">{{ priceErrors.custom_price }}</p>
            </div>

            <!-- Error umum -->
            <div v-if="priceModal.error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ priceModal.error }}
            </div>

            <!-- Tombol -->
            <div class="flex justify-end gap-3 pt-2">
              <button
                type="button"
                @click="closePriceModal"
                :disabled="priceModal.loading"
                class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="priceModal.loading"
                class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
              >
                {{ priceModal.loading ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </Teleport>

    <!-- Modal Konfirmasi Hapus Harga -->
    <Teleport to="body">
      <div
        v-if="deletePriceModal.show"
        class="fixed inset-0 z-50 flex items-center justify-center"
      >
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeletePriceModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Harga Khusus</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus harga khusus untuk opsi
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deletePriceModal.price?.service_option?.option_name }}</span>?
            </p>
          </div>
          <div v-if="deletePriceModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deletePriceModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="closeDeletePriceModal"
              :disabled="deletePriceModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmDeletePrice"
              :disabled="deletePriceModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deletePriceModal.loading" class="flex items-center justify-center gap-2">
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

    <Teleport to="body">
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="!deleteLoading && (showDeleteModal = false)" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus Caregiver</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus akun
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ caregiver?.name }}</span>?
              <br />Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>
          <div v-if="deleteError" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteError }}
          </div>
          <div class="mt-6 flex gap-3">
            <button
              type="button"
              @click="showDeleteModal = false"
              :disabled="deleteLoading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmDelete"
              :disabled="deleteLoading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition"
            >
              <span v-if="deleteLoading" class="flex items-center justify-center gap-2">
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
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const route = useRoute()
const router = useRouter()
const currentPageTitle = ref('Detail Caregiver')

const caregiver = ref(null)
const loading = ref(true)
const error = ref('')

const showDeleteModal = ref(false)
const deleteLoading   = ref(false)
const deleteError     = ref('')

const confirmDelete = async () => {
  deleteLoading.value = true
  deleteError.value   = ''
  try {
    await axios.delete(`/api/admin/caregivers/${route.params.id}`)
    router.push('/caregiver')
  } catch (err) {
    deleteError.value = err.response?.data?.message || 'Gagal menghapus caregiver, coba lagi.'
  } finally {
    deleteLoading.value = false
  }
}

onMounted(async () => {
  try {
    const [caregiverRes, pricesRes, servicesRes, caregiverServicesRes] = await Promise.all([
      axios.get(`/api/admin/caregivers/${route.params.id}`),
      axios.get(`/api/admin/caregivers/${route.params.id}/prices`),
      axios.get('/api/admin/layanan'),
      axios.get(`/api/admin/caregivers/${route.params.id}/layanan`),
    ])
    caregiver.value = caregiverRes.data.caregiver || caregiverRes.data

    prices.value = pricesRes.data || []

    // Ambil options per layanan
    const servicesWithOptions = await Promise.all(
      servicesRes.data.map(async (s) => {
        const optRes = await axios.get(`/api/admin/layanan/${s.id}/options`)
        return { ...s, options: optRes.data || [] }
      })
    )
    serviceOptions.value = servicesWithOptions

    allServices.value = caregiverServicesRes.data.services || []
    selectedServiceIds.value = caregiverServicesRes.data.selected_ids || []

  } catch (err) {
    console.error(err)
    error.value = err.response?.data?.message || 'Gagal memuat data caregiver.'
  } finally {
    loading.value = false
  }
})

const formatDate = (dateStr) => {
  if (!dateStr) return '-'
  const date = new Date(dateStr)
  return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
}

// -----------------------------------------------------------------------
// Harga Khusus
// -----------------------------------------------------------------------
const prices = ref([])
const serviceOptions = ref([]) // list semua layanan + opsinya

const formatPrice = (val) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)

// computed: harga dasar dari opsi yang dipilih
const selectedBasePrice = computed(() => {
  if (!priceForm.value.service_option_id) return null
  for (const service of serviceOptions.value) {
    const opt = service.options.find((o) => o.id === priceForm.value.service_option_id)
    if (opt) return opt.base_price
  }
  return null
})

// Price Modal
const priceModal = ref({ show: false, isEdit: false, loading: false, error: '' })
const priceErrors = ref({})
const priceForm = ref({ service_option_id: '', custom_price: '' })
const editingPriceId = ref(null)

const resetPriceForm = () => {
  priceForm.value = { service_option_id: '', custom_price: '' }
  priceErrors.value = {}
  editingPriceId.value = null
}

const openAddPrice = () => {
  resetPriceForm()
  priceModal.value = { show: true, isEdit: false, loading: false, error: '' }
}

const openEditPrice = (price) => {
  priceForm.value = {
    service_option_id: price.service_option_id,
    custom_price: price.custom_price,
  }
  editingPriceId.value = price.id
  priceModal.value = { show: true, isEdit: true, loading: false, error: '' }
}

const closePriceModal = () => {
  if (priceModal.value.loading) return
  priceModal.value.show = false
}

const validatePriceForm = () => {
  priceErrors.value = {}
  if (!priceForm.value.service_option_id) priceErrors.value.service_option_id = 'Opsi layanan wajib dipilih.'
  if (!priceForm.value.custom_price && priceForm.value.custom_price !== 0) {
    priceErrors.value.custom_price = 'Harga khusus wajib diisi.'
  } else if (selectedBasePrice.value && Number(priceForm.value.custom_price) < Number(selectedBasePrice.value)) {
    priceErrors.value.custom_price = `Harga khusus tidak boleh kurang dari harga dasar (${formatPrice(selectedBasePrice.value)}).`
  }
  return Object.keys(priceErrors.value).length === 0
}

const submitPrice = async () => {
  if (!validatePriceForm()) return
  priceModal.value.loading = true
  priceModal.value.error   = ''

  try {
    const caregiverId = route.params.id
    if (priceModal.value.isEdit) {
      const res = await axios.put(`/api/admin/caregivers/${caregiverId}/prices/${editingPriceId.value}`, priceForm.value)
      const idx = prices.value.findIndex((p) => p.id === editingPriceId.value)
      if (idx !== -1) prices.value[idx] = res.data
    } else {
      const res = await axios.post(`/api/admin/caregivers/${caregiverId}/prices`, priceForm.value)
      prices.value.push(res.data)
    }
    priceModal.value.show = false
  } catch (err) {
    if (err.response?.status === 422) {
      priceErrors.value = err.response.data.errors || {}
    } else {
      priceModal.value.error = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    priceModal.value.loading = false
  }
}

// Delete Price Modal
const deletePriceModal = ref({ show: false, price: null, loading: false, error: '' })

const openDeletePrice = (price) => {
  deletePriceModal.value = { show: true, price, loading: false, error: '' }
}

const closeDeletePriceModal = () => {
  if (deletePriceModal.value.loading) return
  deletePriceModal.value.show = false
}

const confirmDeletePrice = async () => {
  deletePriceModal.value.loading = true
  deletePriceModal.value.error   = ''
  try {
    const caregiverId = route.params.id
    await axios.delete(`/api/admin/caregivers/${caregiverId}/prices/${deletePriceModal.value.price.id}`)
    prices.value = prices.value.filter((p) => p.id !== deletePriceModal.value.price.id)
    deletePriceModal.value.show = false
  } catch (err) {
    deletePriceModal.value.error = err.response?.data?.message || 'Gagal menghapus harga, coba lagi.'
  } finally {
    deletePriceModal.value.loading = false
  }
}

// -----------------------------------------------------------------------
// Layanan yang Dikuasai
// -----------------------------------------------------------------------
const allServices = ref([])
const selectedServiceIds = ref([])
const serviceToggleLoading = ref(false)
const serviceToggleError = ref('')

const toggleService = async (id) => {
  if (selectedServiceIds.value.includes(id)) {
    selectedServiceIds.value = selectedServiceIds.value.filter((s) => s !== id)
  } else {
    selectedServiceIds.value.push(id)
  }

  serviceToggleLoading.value = true
  serviceToggleError.value = ''
  try {
    await axios.put(`/api/admin/caregivers/${route.params.id}/layanan`, {
      service_ids: selectedServiceIds.value
    })
  } catch (err) {
    serviceToggleError.value = err.response?.data?.message || 'Gagal menyimpan layanan, coba lagi.'
  } finally {
    serviceToggleLoading.value = false
  }
}

const saveServices = async () => {
  serviceToggleLoading.value = true
  serviceToggleError.value   = ''
  try {
    await axios.put(
      `/api/admin/caregivers/${route.params.id}/layanan`, {
         service_ids: selectedServiceIds.value 
        })
  } catch (err) {
    serviceToggleError.value = err.response?.data?.message || 'Gagal menyimpan layanan, coba lagi.'
  } finally {
    serviceToggleLoading.value = false
  }
}
</script>