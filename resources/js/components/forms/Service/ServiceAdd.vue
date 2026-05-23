<template>
  <AdminLayout>
    <!-- Bug 3: parentTo -->
    <PageBreadcrumb
      parent="Layanan"
      parentTo="/layanan"
      pageTitle="Layanan"
      currentPageTitle="Tambah Layanan"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Tambah Layanan">
        <form @submit.prevent="handleSubmit" class="space-y-6">

          <!-- Grid: Nama + Tipe -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Nama Layanan <span class="text-red-500">*</span>
              </label>
              <input
                v-model="form.name"
                type="text"
                placeholder="Contoh: Pendampingan Orang Tua"
                @blur="validateField('name')"
                :class="errors.name ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.name" class="mt-1.5 text-theme-xs text-error-500">{{ errors.name }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tipe Layanan <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.type"
                @change="onTipeChange"
                @blur="validateField('type')"
                :class="errors.type ? 'border-error-300 focus:border-error-300 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih tipe layanan</option>
                <option v-for="t in tipeOptions" :key="t.value" :value="t.value">{{ t.label }}</option>
              </select>
              <p v-if="errors.type" class="mt-1.5 text-theme-xs text-error-500">{{ errors.type }}</p>
            </div>
          </div>

          <!-- Grid: Petugas + Urutan -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Petugas <span class="text-red-500">*</span>
              </label>
              <div class="relative" ref="petugasRef">
                <div
                  class="flex flex-wrap gap-1 min-h-[44px] w-full rounded-lg border px-3 py-2 cursor-text focus-within:ring-3"
                  :class="errors.caregivers
                    ? 'border-error-300 focus-within:border-error-300 focus-within:ring-error-500/10'
                    : 'border-gray-300 focus-within:border-brand-300 focus-within:ring-brand-500/10 dark:border-gray-700'"
                  @click="$refs.petugasInputRef.focus()"
                >
                  <span
                    v-for="p in form.caregivers" :key="p"
                    class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 self-center"
                  >
                    {{ p }}
                    <button type="button" @mousedown.prevent="removePetugas(p)" class="hover:text-error-500">✕</button>
                  </span>
                  <input
                    ref="petugasInputRef"
                    v-model="petugasSearch"
                    type="text"
                    placeholder="Cari petugas..."
                    autocomplete="off"
                    @focus="showPetugasDropdown = true"
                    @blur="onPetugasBlur"
                    class="flex-1 min-w-[100px] bg-transparent text-sm text-gray-700 placeholder:text-gray-400 focus:outline-none dark:text-gray-300 self-center"
                  />
                  <span class="self-center ml-auto pl-1 text-gray-400 pointer-events-none">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                  </span>
                </div>
                <div
                  v-if="showPetugasDropdown && filteredPetugasOptions.length"
                  @mousedown.prevent
                  class="absolute left-0 top-full z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-md dark:border-gray-700 dark:bg-gray-900 max-h-48 overflow-y-auto"
                >
                  <button
                    v-for="p in filteredPetugasOptions" :key="p"
                    type="button"
                    @mousedown.prevent="selectPetugas(p)"
                    class="flex w-full items-center px-3 py-2.5 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800"
                  >
                    {{ p }}
                  </button>
                </div>
              </div>
              <p v-if="errors.caregivers" class="mt-1.5 text-theme-xs text-error-500">{{ errors.caregivers }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Urutan Tampil <span class="text-red-500">*</span>
              </label>
              <input
                v-model.number="form.order"
                type="number"
                min="1"
                placeholder="Contoh: 1"
                @blur="validateField('order')"
                :class="errors.order ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.order" class="mt-1.5 text-theme-xs text-error-500">{{ errors.order }}</p>
            </div>
          </div>

          <!-- Grid: Deskripsi + Syarat Khusus -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Deskripsi Layanan <span class="text-red-500">*</span>
              </label>
              <textarea
                v-model="form.description"
                rows="4"
                placeholder="Deskripsi layanan..."
                @blur="validateField('description')"
                :class="errors.description ? 'border-error-300 focus:border-error-300 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 dark:border-gray-700'"
                class="w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              ></textarea>
              <p v-if="errors.description" class="mt-1.5 text-theme-xs text-error-500">{{ errors.description }}</p>
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Syarat Khusus</label>
              <textarea
                v-model="form.special_requirements"
                rows="4"
                placeholder="Syarat khusus (opsional)..."
                class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              ></textarea>
            </div>
          </div>

          <!-- Grid: Thumbnail + Status -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 items-center">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Thumbnail <span class="text-red-500">*</span>
              </label>
              <div v-if="thumbnailPreview" class="mb-2">
                <img :src="thumbnailPreview" class="h-24 w-24 rounded-lg object-cover border border-gray-200 dark:border-gray-700" />
              </div>
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                Upload Foto
                <input type="file" accept="image/jpg,image/jpeg,image/png" class="hidden" @change="handleFile" />
              </label>
              <p class="mt-1 text-xs text-gray-400">JPG, JPEG, PNG. Maks 5MB</p>
              <p v-if="errors.thumbnail" class="mt-1.5 text-theme-xs text-error-500">{{ errors.thumbnail }}</p>
            </div>

            <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
              <div>
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Status Layanan</p>
                <p class="text-xs text-gray-400 mt-0.5">Tampilkan layanan ke pengguna</p>
              </div>
              <div class="flex items-center gap-2">
                <span class="text-xs font-medium" :class="form.is_active ? 'text-success-600' : 'text-gray-400'">
                  {{ form.is_active ? 'AKTIF' : 'NONAKTIF' }}
                </span>
                <button
                  type="button"
                  @click="form.is_active = !form.is_active"
                  :class="form.is_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                  class="relative inline-flex h-6 w-11 items-center rounded-full transition"
                >
                  <span :class="form.is_active ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 transform rounded-full bg-white transition" />
                </button>
              </div>
            </div>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Section Layanan Langsung -->
          <template v-if="form.type === 'Layanan Langsung'">
            <div>
              <h3 class="text-base font-semibold text-gray-800 dark:text-white/90 mb-4">Layanan Langsung</h3>
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Durasi <span class="text-red-500">*</span></label>
                  <input
                    v-model="form.direct.duration"
                    type="text"
                    placeholder="Contoh: 5"
                    @blur="validateField('direct.duration')"
                    :class="errors['direct.duration'] ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors['direct.duration']" class="mt-1.5 text-theme-xs text-error-500">{{ errors['direct.duration'] }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Satuan Durasi <span class="text-red-500">*</span></label>
                  <select
                    v-model="form.direct.duration_unit"
                    @blur="validateField('direct.duration_unit')"
                    :class="errors['direct.duration_unit'] ? 'border-error-300 focus:border-error-300 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="" disabled>Pilih satuan</option>
                    <option v-for="u in satuanDurasiOptions" :key="u" :value="u">{{ u }}</option>
                  </select>
                  <p v-if="errors['direct.duration_unit']" class="mt-1.5 text-theme-xs text-error-500">{{ errors['direct.duration_unit'] }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Harga Dasar <span class="text-red-500">*</span></label>
                  <input
                    v-model="form.direct.price"
                    type="text"
                    placeholder="Rp 100.000"
                    @input="formatHargaInput('direct')"
                    @blur="validateField('direct.price')"
                    :class="errors['direct.price'] ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors['direct.price']" class="mt-1.5 text-theme-xs text-error-500">{{ errors['direct.price'] }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Satuan Harga <span class="text-red-500">*</span></label>
                  <select
                    v-model="form.direct.price_unit"
                    @blur="validateField('direct.price_unit')"
                    :class="errors['direct.price_unit'] ? 'border-error-300 focus:border-error-300 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 dark:border-gray-700'"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="" disabled>Pilih satuan</option>
                    <option v-for="u in satuanHargaOptions" :key="u" :value="u">{{ u }}</option>
                  </select>
                  <p v-if="errors['direct.price_unit']" class="mt-1.5 text-theme-xs text-error-500">{{ errors['direct.price_unit'] }}</p>
                </div>
              </div>
            </div>
          </template>

          <!-- Section Layanan Paket -->
          <template v-if="form.type === 'Layanan Paket'">
            <div>
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Layanan Paket</h3>
                <button
                  type="button"
                  @click="openPaketModal()"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
                >
                  Tambah Paket
                </button>
              </div>

              <div v-if="form.packages.length === 0" class="rounded-lg border border-dashed border-gray-300 py-8 text-center text-sm text-gray-400 dark:border-gray-700">
                Belum ada paket. Klik "Tambah Paket" untuk menambahkan.
              </div>

              <!-- Bug 9: font size lebih besar, urutan deskripsi → durasi → harga -->
              <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div
                  v-for="(pkg, idx) in form.packages" :key="idx"
                  class="rounded-xl border border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-800/50 space-y-3"
                >
                  <!-- Bug 6: nama + status sejajar dengan items-center -->
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-sm text-gray-800 dark:text-white/90 leading-snug">{{ pkg.name }}</span>
                    <div class="flex items-center gap-1.5 shrink-0">
                      <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="pkg.is_active
                          ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                          : 'bg-gray-200 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                      >
                        {{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}
                      </span>
                      <button type="button" @click="openPaketModal(idx)" class="p-1 text-gray-400 hover:text-brand-500 transition" title="Ubah">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                      </button>
                      <button type="button" @click="confirmDeletePaket(idx)" class="p-1 text-gray-400 hover:text-error-500 transition" title="Hapus">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </div>
                  </div>

                  <!-- Deskripsi -->
                  <p v-if="pkg.description" class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2">{{ pkg.description }}</p>

                  <!-- Durasi + Harga -->
                  <div class="space-y-1 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      <span class="font-medium text-gray-600 dark:text-gray-300">Durasi:</span>
                      {{ pkg.duration }} {{ pkg.duration_unit }}
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      <span class="font-medium text-gray-600 dark:text-gray-300">Harga:</span>
                      {{ formatRupiah(pkg.price_raw) }} {{ pkg.price_unit }}
                    </p>
                  </div>
                </div>
              </div>
              <p v-if="errors.packages" class="mt-2 text-theme-xs text-error-500">{{ errors.packages }}</p>
            </div>
          </template>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <!-- Tombol -->
          <div class="flex justify-end gap-3">
            <button type="button" @click="$router.back()"
              class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="submit" :disabled="submitting"
              class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition">
              {{ submitting ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>
  </AdminLayout>

  <!-- Modal Tambah/Ubah Paket -->
  <Teleport to="body">
    <div v-if="paketModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closePaketModal" />
      <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">

        <div class="flex items-center justify-between mb-5">
          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
            {{ paketModal.editIndex !== null ? 'Ubah Layanan Paket' : 'Tambah Layanan Paket' }}
          </h3>
          <button type="button" @click="closePaketModal" class="text-gray-400 hover:text-gray-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="space-y-4">

          <!-- Bug 9: urutan di modal → Nama, Deskripsi, Durasi, Harga, Status -->

          <!-- Nama Paket -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Nama Paket <span class="text-red-500">*</span>
            </label>
            <input
              v-model="paketForm.name"
              type="text"
              placeholder="Contoh: Paket Harian"
              :class="paketErrors.name ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
            />
            <p v-if="paketErrors.name" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.name }}</p>
          </div>

          <!-- Deskripsi Paket -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
              Deskripsi Paket <span class="text-red-500">*</span>
            </label>
            <textarea
              v-model="paketForm.description"
              rows="3"
              placeholder="Deskripsi paket layanan..."
              :class="paketErrors.description ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
              class="w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
            ></textarea>
            <p v-if="paketErrors.description" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.description }}</p>
          </div>

          <!-- Durasi -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Durasi <span class="text-red-500">*</span>
              </label>
              <input
                v-model="paketForm.duration"
                type="text"
                placeholder="Contoh: 5"
                :class="paketErrors.duration ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="paketErrors.duration" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.duration }}</p>
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Satuan Durasi <span class="text-red-500">*</span>
              </label>
              <select
                v-model="paketForm.duration_unit"
                :class="paketErrors.duration_unit ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih satuan</option>
                <option v-for="u in satuanDurasiOptions" :key="u" :value="u">{{ u }}</option>
              </select>
              <p v-if="paketErrors.duration_unit" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.duration_unit }}</p>
            </div>
          </div>

          <!-- Harga -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Harga Dasar <span class="text-red-500">*</span>
              </label>
              <input
                v-model="paketForm.price"
                type="text"
                placeholder="Rp 100.000"
                @input="formatPaketHarga"
                :class="paketErrors.price ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="paketErrors.price" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.price }}</p>
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Satuan Harga <span class="text-red-500">*</span>
              </label>
              <select
                v-model="paketForm.price_unit"
                :class="paketErrors.price_unit ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih satuan</option>
                <option v-for="u in satuanHargaOptions" :key="u" :value="u">{{ u }}</option>
              </select>
              <p v-if="paketErrors.price_unit" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.price_unit }}</p>
            </div>
          </div>

          <!-- Bug 6: Status paket — full width, tidak di-grid dengan nama -->
          <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
            <div>
              <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Status Paket</p>
              <p class="text-xs text-gray-400 mt-0.5">Aktifkan paket ini</p>
            </div>
            <div class="flex items-center gap-2">
              <span class="text-xs font-medium" :class="paketForm.is_active ? 'text-success-600' : 'text-gray-400'">
                {{ paketForm.is_active ? 'AKTIF' : 'NONAKTIF' }}
              </span>
              <button
                type="button"
                @click="paketForm.is_active = !paketForm.is_active"
                :class="paketForm.is_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 items-center rounded-full transition"
              >
                <span :class="paketForm.is_active ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 transform rounded-full bg-white transition" />
              </button>
            </div>
          </div>

          <!-- Bug 12: error jika semua nonaktif -->
          <p v-if="paketErrors.active" class="text-theme-xs text-error-500">{{ paketErrors.active }}</p>

        </div>

        <div class="mt-6 flex justify-end gap-3">
          <button type="button" @click="closePaketModal"
            class="px-4 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
            Batal
          </button>
          <button type="button" @click="savePaket"
            class="px-4 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 transition">
            Simpan
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi Hapus Paket -->
    <div v-if="deletePaketModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="deletePaketModal.show = false" />
      <div class="relative z-10 mx-4 w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
        <h3 class="text-base font-semibold text-gray-800 dark:text-white/90 mb-2">Hapus Paket?</h3>
        <p class="text-sm text-gray-500 dark:text-gray-400">
          Apakah Anda yakin ingin menghapus paket
          <span class="font-semibold text-gray-700 dark:text-gray-300">{{ form.packages[deletePaketModal.index]?.name }}</span>?
        </p>
        <div class="mt-6 flex justify-end gap-3">
          <button type="button" @click="deletePaketModal.show = false"
            class="px-4 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition">
            Batal
          </button>
          <button type="button" @click="executDeletePaket"
            class="px-4 py-2.5 text-sm rounded-lg bg-error-500 text-white hover:bg-error-600 transition">
            Hapus
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()

const tipeOptions         = [
  { value: 'Layanan Langsung', label: 'Layanan Langsung' },
  { value: 'Layanan Paket',    label: 'Layanan Paket' },
]
const petugasOptions      = ['Caregiver', 'Dokter', 'Perawat', 'Fisioterapis', 'Bidan', 'Terapis']
const satuanDurasiOptions = ['Menit', 'Jam', 'Hari', 'Minggu', 'Bulan', 'Visit', 'Shift']
const satuanHargaOptions  = ['Per Jam', 'Per Hari', 'Per Minggu', 'Per Bulan', 'Per Visit', 'Per Shift']

// Petugas
const petugasSearch       = ref('')
const showPetugasDropdown = ref(false)

const filteredPetugasOptions = computed(() =>
  petugasOptions.filter(p =>
    p.toLowerCase().includes(petugasSearch.value.toLowerCase()) &&
    !form.value.caregivers.includes(p)
  )
)
const selectPetugas = (p) => { form.value.caregivers.push(p); petugasSearch.value = '' }
const removePetugas = (p) => { form.value.caregivers = form.value.caregivers.filter(c => c !== p) }
const onPetugasBlur = () => setTimeout(() => { showPetugasDropdown.value = false }, 200)

// Form
const form = ref({
  name:                '',
  type:                '',
  caregivers:          [],
  order:               null,
  description:         '',
  special_requirements:'',
  thumbnail:           null,
  is_active:           true,
  direct: { duration: '', duration_unit: '', price: '', price_unit: '' },
  packages: [],
})

const thumbnailPreview = ref(null)
const errors           = ref({})
const generalError     = ref('')
const submitting       = ref(false)

const onTipeChange = () => {
  delete errors.value.type
  form.value.direct   = { duration: '', duration_unit: '', price: '', price_unit: '' }
  form.value.packages = []
}

const handleFile = (event) => {
  const file = event.target.files[0]
  if (!file) return
  if (!['image/jpeg', 'image/jpg', 'image/png'].includes(file.type)) {
    errors.value.thumbnail = 'Foto harus berformat JPG atau PNG.'
    return
  }
  if (file.size > 5 * 1024 * 1024) {
    errors.value.thumbnail = 'Foto maksimal 5MB.'
    return
  }
  delete errors.value.thumbnail
  form.value.thumbnail   = file
  thumbnailPreview.value = URL.createObjectURL(file)
}

const toRaw = (str) => Number(String(str).replace(/\D/g, '')) || 0

const formatHargaInput = (target) => {
  const raw = toRaw(form.value[target].price)
  form.value[target].price = raw ? `Rp ${raw.toLocaleString('id-ID')}` : ''
}

const formatRupiah = (value) => {
  if (value == null || value === '') return '—'
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)
}

// Validation
const validateField = (field) => {
  if (field === 'name') {
    if (!form.value.name.trim()) errors.value.name = 'Nama layanan wajib diisi.'
    else if (form.value.name.length > 255) errors.value.name = 'Maksimal 255 karakter.'
    else delete errors.value.name
  }
  if (field === 'type') {
    if (!form.value.type) errors.value.type = 'Tipe layanan wajib dipilih.'
    else delete errors.value.type
  }
  if (field === 'order') {
    if (!form.value.order) errors.value.order = 'Urutan tampil wajib diisi.'
    else if (form.value.order < 1) errors.value.order = 'Urutan minimal 1.'
    else delete errors.value.order
  }
  if (field === 'description') {
    if (!form.value.description.trim()) errors.value.description = 'Deskripsi layanan wajib diisi.'
    else delete errors.value.description
  }
  if (field === 'direct.duration') {
    if (!form.value.direct.duration) errors.value['direct.duration'] = 'Durasi wajib diisi.'
    else delete errors.value['direct.duration']
  }
  if (field === 'direct.duration_unit') {
    if (!form.value.direct.duration_unit) errors.value['direct.duration_unit'] = 'Satuan durasi wajib dipilih.'
    else delete errors.value['direct.duration_unit']
  }
  if (field === 'direct.price') {
    if (!form.value.direct.price) errors.value['direct.price'] = 'Harga dasar wajib diisi.'
    else delete errors.value['direct.price']
  }
  if (field === 'direct.price_unit') {
    if (!form.value.direct.price_unit) errors.value['direct.price_unit'] = 'Satuan harga wajib dipilih.'
    else delete errors.value['direct.price_unit']
  }
}

const validateAll = () => {
  errors.value = {}
  validateField('name')
  validateField('type')
  validateField('order')
  validateField('description')
  if (!form.value.caregivers.length) errors.value.caregivers = 'Petugas wajib dipilih.'
  if (!form.value.thumbnail) errors.value.thumbnail = 'Thumbnail wajib diunggah.'
  if (form.value.type === 'Layanan Langsung') {
    validateField('direct.duration')
    validateField('direct.duration_unit')
    validateField('direct.price')
    validateField('direct.price_unit')
  }
  if (form.value.type === 'Layanan Paket') {
    if (form.value.packages.length === 0) {
      errors.value.packages = 'Minimal satu paket harus ditambahkan.'
    } else {
      // Bug 12: validasi minimal 1 paket aktif saat submit
      const adaYangAktif = form.value.packages.some(p => p.is_active)
      if (!adaYangAktif) errors.value.packages = 'Minimal satu paket harus berstatus aktif.'
    }
  }
  return Object.keys(errors.value).length === 0
}

// Paket Modal
const paketModal  = ref({ show: false, editIndex: null })
const paketErrors = ref({})

const paketFormDefault = () => ({
  name: '', is_active: true, duration: '', duration_unit: '',
  price: '', price_raw: 0, price_unit: '', description: '',
})

const paketForm = ref(paketFormDefault())

const openPaketModal = (editIndex = null) => {
  paketErrors.value = {}
  paketForm.value = editIndex !== null
    ? { ...form.value.packages[editIndex], price: form.value.packages[editIndex].price_raw ? `Rp ${Number(form.value.packages[editIndex].price_raw).toLocaleString('id-ID')}` : '' }
    : paketFormDefault()
  paketModal.value = { show: true, editIndex }
}

const closePaketModal = () => { paketModal.value.show = false }

const formatPaketHarga = () => {
  const raw = toRaw(paketForm.value.price)
  paketForm.value.price = raw ? `Rp ${raw.toLocaleString('id-ID')}` : ''
}

const validatePaket = () => {
  paketErrors.value = {}
  if (!paketForm.value.name.trim())        paketErrors.value.name          = 'Nama paket wajib diisi.'
  if (!paketForm.value.description.trim()) paketErrors.value.description   = 'Deskripsi paket wajib diisi.'
  if (!paketForm.value.duration)           paketErrors.value.duration      = 'Durasi wajib diisi.'
  if (!paketForm.value.duration_unit)      paketErrors.value.duration_unit = 'Satuan durasi wajib dipilih.'
  if (!paketForm.value.price)              paketErrors.value.price         = 'Harga dasar wajib diisi.'
  if (!paketForm.value.price_unit)         paketErrors.value.price_unit    = 'Satuan harga wajib dipilih.'

  // Bug 4: cek nama duplikat
  const existingNames = form.value.packages
    .filter((_, i) => i !== paketModal.value.editIndex)
    .map(p => p.name.toLowerCase())
  if (existingNames.includes(paketForm.value.name.trim().toLowerCase())) {
    paketErrors.value.name = 'Nama paket sudah digunakan.'
  }

  // Bug 12: cek minimal 1 aktif setelah simpan paket ini
  if (!paketForm.value.is_active) {
    const otherPackages = form.value.packages.filter((_, i) => i !== paketModal.value.editIndex)
    const adaYangAktif  = otherPackages.some(p => p.is_active) || paketForm.value.is_active
    if (!adaYangAktif) {
      paketErrors.value.active = 'Minimal satu paket harus berstatus aktif.'
    }
  }

  return Object.keys(paketErrors.value).length === 0
}

const savePaket = () => {
  if (!validatePaket()) return
  const saved = { ...paketForm.value, price_raw: toRaw(paketForm.value.price) }
  if (paketModal.value.editIndex !== null) {
    form.value.packages[paketModal.value.editIndex] = saved
  } else {
    form.value.packages.push(saved)
  }
  if (errors.value.packages) delete errors.value.packages
  closePaketModal()
}

// Hapus Paket
const deletePaketModal = ref({ show: false, index: null })
const confirmDeletePaket = (idx) => { deletePaketModal.value = { show: true, index: idx } }
const executDeletePaket  = () => {
  form.value.packages.splice(deletePaketModal.value.index, 1)
  deletePaketModal.value.show = false
}

// Submit
const handleSubmit = async () => {
  if (!validateAll()) return

  submitting.value   = true
  generalError.value = ''

  const fd = new FormData()
  fd.append('name',                 form.value.name)
  fd.append('type',                 form.value.type)
  fd.append('order',                form.value.order)
  fd.append('description',          form.value.description)
  fd.append('special_requirements', form.value.special_requirements || '')
  fd.append('is_active',            form.value.is_active ? 1 : 0)
  form.value.caregivers.forEach(c => fd.append('caregivers[]', c))
  if (form.value.thumbnail) fd.append('photo', form.value.thumbnail)

  if (form.value.type === 'Layanan Langsung') {
    fd.append('duration',      form.value.direct.duration)
    fd.append('duration_unit', form.value.direct.duration_unit)
    fd.append('base_price',    toRaw(form.value.direct.price))
    fd.append('price_unit',    form.value.direct.price_unit)
  }

  if (form.value.type === 'Layanan Paket') {
    form.value.packages.forEach((pkg, i) => {
      fd.append(`options[${i}][option_name]`,   pkg.name)
      fd.append(`options[${i}][type]`,          'Layanan Paket')
      fd.append(`options[${i}][duration]`,      pkg.duration)
      fd.append(`options[${i}][duration_unit]`, pkg.duration_unit)
      fd.append(`options[${i}][base_price]`,    pkg.price_raw)
      fd.append(`options[${i}][price_unit]`,    pkg.price_unit)
      fd.append(`options[${i}][description]`,   pkg.description || '')
      fd.append(`options[${i}][is_active]`,     pkg.is_active ? 1 : 0)
    })
  }

  try {
    await axios.post('/admin/layanan', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    // Bug 1: trigger refresh di halaman list
    router.push({ path: '/layanan', query: { refresh: Date.now() } })
  } catch (err) {
    // Bug 10: pastikan error dari backend selalu ditampilkan
    if (err.response?.status === 422) {
      const backendErrors = err.response.data.errors ?? {}
      // Map backend field errors ke display errors
      errors.value = {}
      if (backendErrors.name)        errors.value.name        = backendErrors.name[0]
      if (backendErrors.type)        errors.value.type        = backendErrors.type[0]
      if (backendErrors.order)       errors.value.order       = backendErrors.order[0]
      if (backendErrors.description) errors.value.description = backendErrors.description[0]
      if (backendErrors.caregivers)  errors.value.caregivers  = backendErrors.caregivers[0]
      if (backendErrors.photo)       errors.value.thumbnail   = backendErrors.photo[0]
      // Tangkap error options level atas
      const optionError = Object.keys(backendErrors).find(k => k.startsWith('options'))
      if (optionError) errors.value.packages = backendErrors[optionError][0]
      // Jika ada error yang tidak tertangkap, tampilkan di generalError
      if (Object.keys(errors.value).length === 0) {
        generalError.value = err.response.data.message || 'Validasi gagal, periksa kembali data Anda.'
      }
    } else {
      generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    submitting.value = false
  }
}
</script>