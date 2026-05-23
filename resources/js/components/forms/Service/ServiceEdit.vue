<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Layanan"
      parentTo="/layanan"
      pageTitle="Layanan"
      currentPageTitle="Ubah Layanan"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Ubah Layanan">
        <form @submit.prevent="handleSubmit" class="space-y-6">

          <!-- Row 1: Nama + Tipe -->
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
                :class="inputClass('name')"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p v-if="errors.name" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.name) }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Tipe Layanan <span class="text-red-500">*</span>
              </label>
              <select
                v-model="form.service_type"
                @change="onTipeChange"
                :class="inputClass('service_type')"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="">Pilih tipe layanan</option>
                <option value="langsung">Layanan Langsung</option>
                <option value="paket">Layanan Paket</option>
              </select>
              <p v-if="errors.service_type" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.service_type) }}</p>
            </div>
          </div>

          <!-- Row 2: Petugas + Urutan -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Petugas <span class="text-red-500">*</span>
              </label>
              <div class="relative" ref="petugasRef">
                <div
                  class="flex flex-wrap gap-1 min-h-[44px] w-full rounded-lg border px-3 py-2 cursor-text focus-within:ring-3"
                  :class="errors.officers
                    ? 'border-error-300 focus-within:border-error-300 focus-within:ring-error-500/10'
                    : 'border-gray-300 focus-within:border-brand-300 focus-within:ring-brand-500/10 dark:border-gray-700'"
                  @click="$refs.petugasInputRef.focus()"
                >
                  <span
                    v-for="p in form.officers" :key="p"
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
              <p v-if="errors.officers" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.officers) }}</p>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Urutan Tampil <span class="text-red-500">*</span>
              </label>
              <input
                v-model.number="form.display_order"
                type="number"
                min="1"
                placeholder="Contoh: 1"
                @blur="validateField('display_order')"
                :class="inputClass('display_order')"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              />
              <p class="mt-1 text-xs text-gray-400">Nilai lebih kecil tampil lebih atas.</p>
              <p v-if="errors.display_order" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.display_order) }}</p>
            </div>
          </div>

          <!-- Row 3: Deskripsi + Syarat Khusus -->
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
                :class="errors.description ? 'border-error-300 dark:border-error-700' : 'border-gray-300 dark:border-gray-700'"
                class="w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
              ></textarea>
              <p v-if="errors.description" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.description) }}</p>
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

          <!-- Thumbnail + Status -->
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 items-center">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                Thumbnail <span class="text-red-500">*</span>
              </label>
              <div v-if="existingPhoto && !newPhoto" class="mb-2">
                <img
                  :src="existingPhoto"
                  class="h-24 w-auto max-w-[96px] rounded-lg object-contain border border-gray-200 dark:border-gray-700 cursor-pointer"
                  @click="showZoom = true"
                />
              </div>
              <div v-else-if="newPhotoPreview" class="mb-2">
                <img :src="newPhotoPreview" class="h-24 w-auto max-w-[96px] rounded-lg object-contain border border-gray-200 dark:border-gray-700" />
              </div>
              <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                {{ existingPhoto || newPhotoPreview ? 'Ganti Foto' : 'Upload Foto' }}
                <input type="file" accept="image/jpg,image/jpeg,image/png" class="hidden" @change="handleFile" />
              </label>
              <p class="mt-1 text-xs text-gray-400">JPG, JPEG, PNG. Maks 5MB</p>
              <p v-if="errors.thumbnail" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.thumbnail) }}</p>
            </div>

          <div class="flex items-center justify-between rounded-lg border border-gray-200 px-4 py-3 dark:border-gray-700">
            <div>
              <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Status Paket</p>
              <p class="text-xs text-gray-400 mt-0.5">Aktifkan paket ini</p>
            </div>
            <div class="flex items-center gap-2">
              <!-- ✅ FIX: min-w-[64px] + text-right agar lebar konsisten antara AKTIF dan NONAKTIF -->
              <span class="text-xs font-medium min-w-[64px] text-right" :class="paketForm.is_active ? 'text-success-600' : 'text-gray-400'">
                {{ paketForm.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
              <button
                type="button"
                @click="paketForm.is_active = !paketForm.is_active"
                :class="paketForm.is_active ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'"
                class="relative inline-flex h-6 w-11 items-center rounded-full transition shrink-0"
              >
                <span :class="paketForm.is_active ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 transform rounded-full bg-white transition" />
              </button>
            </div>
          </div>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Layanan Langsung -->
          <template v-if="form.service_type === 'langsung'">
            <div>
              <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Layanan Langsung</p>
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Durasi <span class="text-red-500">*</span></label>
                  <input
                    v-model="form.duration"
                    type="text"
                    placeholder="Contoh: 5"
                    :class="inputClass('duration')"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.duration" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.duration) }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Satuan Durasi <span class="text-red-500">*</span></label>
                  <select
                    v-model="form.duration_unit"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="" disabled>Pilih satuan</option>
                    <option v-for="u in durationUnits" :key="u" :value="u">{{ u }}</option>
                  </select>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Harga Dasar <span class="text-red-500">*</span></label>
                  <input
                    v-model.number="form.base_price"
                    type="number"
                    placeholder="Contoh: 100000"
                    :class="inputClass('base_price')"
                    class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <p v-if="errors.base_price" class="mt-1.5 text-theme-xs text-error-500">{{ errMsg(errors.base_price) }}</p>
                </div>
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Satuan Harga <span class="text-red-500">*</span></label>
                  <select
                    v-model="form.price_unit"
                    class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                  >
                    <option value="" disabled>Pilih satuan</option>
                    <option v-for="u in priceUnits" :key="u" :value="u">{{ u }}</option>
                  </select>
                </div>
              </div>
            </div>
          </template>

          <!-- Layanan Paket -->
          <template v-if="form.service_type === 'paket'">
            <div>
              <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Layanan Paket</h3>
                <button type="button" @click="openAddPaket"
                  class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                  Tambah Paket
                </button>
              </div>

              <div v-if="form.packages.length === 0" class="rounded-lg border border-dashed border-gray-300 py-8 text-center text-sm text-gray-400 dark:border-gray-700">
                Belum ada paket. Klik "Tambah Paket" untuk menambahkan.
              </div>

              <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div
                  v-for="(pkg, idx) in form.packages" :key="pkg._key"
                  class="rounded-xl border border-gray-200 bg-gray-50 px-5 py-4 dark:border-gray-700 dark:bg-gray-800/50 space-y-3"
                >
                  <!-- Nama + Status -->
                  <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-sm text-gray-800 dark:text-white/90">{{ pkg.name }}</span>
                    <div class="flex items-center gap-1.5 shrink-0">
                      <span
                        class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="pkg.is_active
                          ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                          : 'bg-gray-200 text-gray-500 dark:bg-gray-700 dark:text-gray-400'"
                      >
                        {{ pkg.is_active ? 'Aktif' : 'Nonaktif' }}
                      </span>
                      <button type="button" @click="editPaket(idx)" class="p-1 text-gray-400 hover:text-brand-500 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                      </button>
                      <button type="button" @click="confirmDeletePaket(idx)" class="p-1 text-gray-400 hover:text-error-500 transition">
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
                      {{ formatRupiah(pkg.base_price) }} {{ pkg.price_unit }}
                    </p>
                  </div>
                </div>
              </div>
              <p v-if="errors.packages" class="mt-2 text-theme-xs text-error-500">{{ errMsg(errors.packages) }}</p>
            </div>
          </template>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <!-- Tombol -->
          <div class="flex justify-end gap-3">
            <button type="button" @click="$router.back()"
              class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
              Batal
            </button>
            <button type="submit" :disabled="loading"
              class="rounded-lg bg-brand-500 px-5 py-2.5 text-sm text-white hover:bg-brand-600 disabled:opacity-50 transition">
              {{ loading ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>

  </AdminLayout>

  <!-- Modal Tambah/Edit Paket -->
  <Teleport to="body">
    <div v-if="showPaketModal" class="fixed inset-0 z-[99999] flex items-center justify-center">
      <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closePaketModal" />
      <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900 max-h-[90vh] overflow-y-auto">

        <div class="flex items-center justify-between mb-5">
          <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">
            {{ editingPaketIdx !== null ? 'Ubah Layanan Paket' : 'Tambah Layanan Paket' }}
          </h3>
          <button type="button" @click="closePaketModal" class="text-gray-400 hover:text-gray-600 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="space-y-4">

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

          <!-- Deskripsi -->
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
              <!-- Bug 11: key force re-render agar value terbind saat edit -->
              <select
                :key="`du-${editingPaketIdx}`"
                v-model="paketForm.duration_unit"
                :class="paketErrors.duration_unit ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih satuan</option>
                <option v-for="u in durationUnits" :key="u" :value="u">{{ u }}</option>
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
                :key="`pu-${editingPaketIdx}`"
                v-model="paketForm.price_unit"
                :class="paketErrors.price_unit ? 'border-error-300' : 'border-gray-300 focus:border-brand-300'"
                class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 focus:outline-none focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
              >
                <option value="" disabled>Pilih satuan</option>
                <option v-for="u in priceUnits" :key="u" :value="u">{{ u }}</option>
              </select>
              <p v-if="paketErrors.price_unit" class="mt-1.5 text-theme-xs text-error-500">{{ paketErrors.price_unit }}</p>
            </div>
          </div>

          <!-- Status Paket -->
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

          <!-- Bug 12: error minimal 1 aktif -->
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
          <button type="button" @click="executeDeletePaket"
            class="px-4 py-2.5 text-sm rounded-lg bg-error-500 text-white hover:bg-error-600 transition">
            Hapus
          </button>
        </div>
      </div>
    </div>
  </Teleport>

  <!-- Modal Zoom -->
  <Teleport to="body">
    <div v-if="showZoom" class="fixed inset-0 z-50 flex items-center justify-center bg-black/80" @click="showZoom = false">
      <img :src="existingPhoto" alt="Thumbnail" class="max-h-[90vh] max-w-[90vw] rounded-xl object-contain shadow-2xl" />
      <button class="absolute right-4 top-4 text-white hover:text-gray-300" @click.stop="showZoom = false">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()
const route  = useRoute()

const loading        = ref(false)
const generalError   = ref('')
const errors         = ref({})
const existingPhoto  = ref(null)
const newPhoto       = ref(null)
const newPhotoPreview = ref(null)
const showZoom       = ref(false)

const petugasSearch       = ref('')
const showPetugasDropdown = ref(false)
const showPaketModal      = ref(false)
const editingPaketIdx     = ref(null)
const deletePaketModal    = ref({ show: false, index: null })

const petugasOptions = ['Caregiver', 'Dokter', 'Perawat', 'Fisioterapis', 'Bidan', 'Terapis']
const durationUnits  = ['Menit', 'Jam', 'Hari', 'Minggu', 'Bulan', 'Visit', 'Shift']
const priceUnits     = ['Per Jam', 'Per Hari', 'Per Minggu', 'Per Bulan', 'Per Visit', 'Per Shift']

const form = ref({
  name: '', service_type: '', officers: [], display_order: null,
  description: '', special_requirements: '', thumbnail: null, is_active: true,
  duration: '', duration_unit: '', base_price: null, price_unit: '',
  packages: [],
})

const paketForm   = ref({ name: '', is_active: true, duration: '', duration_unit: '', price: '', price_raw: 0, price_unit: '', description: '', _key: null })
const paketErrors = ref({})

// Helpers
const errMsg     = (e) => Array.isArray(e) ? e[0] : e
const inputClass = (field) => errors.value[field]
  ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
  : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'
const toRaw      = (str) => Number(String(str).replace(/\D/g, '')) || 0
const formatRupiah = (value) => {
  if (value == null || value === '') return '—'
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value)
}
const formatPaketHarga = () => {
  const raw = toRaw(paketForm.value.price)
  paketForm.value.price = raw ? `Rp ${raw.toLocaleString('id-ID')}` : ''
}

// Validasi
const validateField = (field) => {
  if (field === 'name') {
    if (!form.value.name) errors.value.name = 'Nama layanan wajib diisi.'
    else if (form.value.name.length > 255) errors.value.name = 'Maksimal 255 karakter.'
    else delete errors.value.name
  }
  if (field === 'description') {
    if (!form.value.description) errors.value.description = 'Deskripsi layanan wajib diisi.'
    else delete errors.value.description
  }
  if (field === 'display_order') {
    if (!form.value.display_order) errors.value.display_order = 'Urutan tampil wajib diisi.'
    else delete errors.value.display_order
  }
  if (field === 'service_type') {
    if (!form.value.service_type) errors.value.service_type = 'Tipe layanan wajib dipilih.'
    else delete errors.value.service_type
  }
}

// Petugas
const filteredPetugasOptions = computed(() =>
  petugasOptions.filter(p =>
    p.toLowerCase().includes(petugasSearch.value.toLowerCase()) &&
    !form.value.officers.includes(p)
  )
)
const selectPetugas = (p) => { form.value.officers.push(p); petugasSearch.value = ''; showPetugasDropdown.value = true }
const removePetugas = (p) => { form.value.officers = form.value.officers.filter(o => o !== p) }
const onPetugasBlur = () => setTimeout(() => { showPetugasDropdown.value = false }, 200)

// Tipe change
const onTipeChange = () => {
  errors.value = {}
  form.value.duration = ''; form.value.duration_unit = ''
  form.value.base_price = null; form.value.price_unit = ''
  form.value.packages = []
}

// Thumbnail
const handleFile = (e) => {
  const file = e.target.files[0]
  if (!file) return
  if (!['image/jpeg', 'image/jpg', 'image/png'].includes(file.type)) {
    errors.value.thumbnail = 'Format harus JPG atau PNG.'
    return
  }
  if (file.size > 5 * 1024 * 1024) {
    errors.value.thumbnail = 'Ukuran foto maksimal 5MB.'
    return
  }
  delete errors.value.thumbnail
  form.value.thumbnail = file
  newPhoto.value       = file
  newPhotoPreview.value = URL.createObjectURL(file)
}

// Paket
const resetPaketForm = () => {
  paketForm.value = { name: '', is_active: true, duration: '', duration_unit: '', price: '', price_raw: 0, price_unit: '', description: '', _key: Date.now() }
  paketErrors.value = {}
}

const openAddPaket = () => {
  editingPaketIdx.value = null
  resetPaketForm()
  showPaketModal.value = true
}

const editPaket = (idx) => {
  editingPaketIdx.value = idx
  const pkg = form.value.packages[idx]
  // Bug 11: set semua field secara eksplisit termasuk duration_unit & price_unit
  paketForm.value = {
    _key:          pkg._key,
    name:          pkg.name,
    is_active:     pkg.is_active,
    duration:      pkg.duration,
    duration_unit: pkg.duration_unit, // pastikan ini ter-set
    price:         pkg.base_price != null ? `Rp ${Number(pkg.base_price).toLocaleString('id-ID')}` : '',
    price_raw:     pkg.base_price ?? 0,
    price_unit:    pkg.price_unit,    // pastikan ini ter-set
    description:   pkg.description || '',
  }
  paketErrors.value = {}
  showPaketModal.value = true
}

const closePaketModal   = () => { showPaketModal.value = false }
const confirmDeletePaket = (idx) => { deletePaketModal.value = { show: true, index: idx } }
const executeDeletePaket = () => { form.value.packages.splice(deletePaketModal.value.index, 1); deletePaketModal.value.show = false }

const savePaket = () => {
  paketErrors.value = {}
  if (!paketForm.value.name.trim())        paketErrors.value.name          = 'Nama paket wajib diisi.'
  if (!paketForm.value.description.trim()) paketErrors.value.description   = 'Deskripsi paket wajib diisi.'
  if (!paketForm.value.duration)           paketErrors.value.duration      = 'Durasi wajib diisi.'
  if (!paketForm.value.duration_unit)      paketErrors.value.duration_unit = 'Satuan durasi wajib dipilih.'
  if (!paketForm.value.price)              paketErrors.value.price         = 'Harga dasar wajib diisi.'
  if (!paketForm.value.price_unit)         paketErrors.value.price_unit    = 'Satuan harga wajib dipilih.'

  // Cek duplikat nama
  const dup = form.value.packages.find((p, i) =>
    p.name.toLowerCase() === paketForm.value.name.trim().toLowerCase() && i !== editingPaketIdx.value
  )
  if (dup) paketErrors.value.name = 'Nama paket sudah digunakan dalam layanan ini.'

  // Bug 12: cek minimal 1 aktif
  if (!paketForm.value.is_active) {
    const otherActive = form.value.packages
      .filter((_, i) => i !== editingPaketIdx.value)
      .some(p => p.is_active)
    if (!otherActive) paketErrors.value.active = 'Minimal satu paket harus berstatus aktif.'
  }

  if (Object.keys(paketErrors.value).length > 0) return

  const saved = {
    ...paketForm.value,
    base_price: toRaw(paketForm.value.price),
  }

  if (editingPaketIdx.value !== null) {
    form.value.packages[editingPaketIdx.value] = saved
  } else {
    form.value.packages.push({ ...saved, _key: Date.now() })
  }
  closePaketModal()
}

// Submit
const handleSubmit = async () => {
  errors.value = {}
  validateField('name')
  validateField('description')
  validateField('display_order')
  validateField('service_type')

  if (form.value.officers.length === 0)
    errors.value.officers = 'Petugas wajib dipilih.'

  if (form.value.service_type === 'paket') {
    if (form.value.packages.length === 0) {
      errors.value.packages = 'Minimal satu paket harus ditambahkan.'
    } else {
      // Bug 12: validasi saat submit
      const adaAktif = form.value.packages.some(p => p.is_active)
      if (!adaAktif) errors.value.packages = 'Minimal satu paket harus berstatus aktif.'
    }
  }

  if (form.value.service_type === 'langsung') {
    if (!form.value.duration)   errors.value.duration   = 'Durasi wajib diisi.'
    if (!form.value.base_price) errors.value.base_price = 'Harga dasar wajib diisi.'
  }

  if (Object.keys(errors.value).length > 0) return

  loading.value      = true
  generalError.value = ''

  try {
    const fd = new FormData()
    fd.append('_method',              'PUT')
    fd.append('name',                 form.value.name)
    fd.append('type',                 form.value.service_type === 'langsung' ? 'Layanan Langsung' : 'Layanan Paket')
    fd.append('order',                form.value.display_order)
    fd.append('description',          form.value.description)
    fd.append('special_requirements', form.value.special_requirements || '')
    fd.append('is_active',            form.value.is_active ? 1 : 0)
    form.value.officers.forEach(o => fd.append('caregivers[]', o))

    if (form.value.service_type === 'langsung') {
      fd.append('duration',      form.value.duration)
      fd.append('duration_unit', form.value.duration_unit)
      fd.append('base_price',    form.value.base_price)
      fd.append('price_unit',    form.value.price_unit)
    }

    if (form.value.service_type === 'paket') {
      form.value.packages.forEach((pkg, i) => {
        fd.append(`options[${i}][option_name]`,   pkg.name)
        fd.append(`options[${i}][type]`,          'Layanan Paket')
        fd.append(`options[${i}][duration]`,      pkg.duration)
        fd.append(`options[${i}][duration_unit]`, pkg.duration_unit)
        fd.append(`options[${i}][base_price]`,    pkg.base_price)
        fd.append(`options[${i}][price_unit]`,    pkg.price_unit)
        fd.append(`options[${i}][description]`,   pkg.description || '')
        fd.append(`options[${i}][is_active]`,     pkg.is_active ? 1 : 0)
      })
    }

    if (form.value.thumbnail) fd.append('photo', form.value.thumbnail)

    await axios.post(`/admin/layanan/${route.params.id}`, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })

    router.push({ path: '/layanan', query: { refresh: Date.now() } })
  } catch (err) {
    if (err.response?.status === 422) {
      const be = err.response.data.errors ?? {}
      errors.value = {}
      if (be.name)        errors.value.name          = be.name[0]
      if (be.type)        errors.value.service_type  = be.type[0]
      if (be.order)       errors.value.display_order = be.order[0]
      if (be.description) errors.value.description   = be.description[0]
      if (be.caregivers)  errors.value.officers       = be.caregivers[0]
      if (be.photo)       errors.value.thumbnail      = be.photo[0]
      const optErr = Object.keys(be).find(k => k.startsWith('options'))
      if (optErr) errors.value.packages = be[optErr][0]
      if (Object.keys(errors.value).length === 0)
        generalError.value = err.response.data.message || 'Validasi gagal, periksa kembali data Anda.'
    } else {
      generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    loading.value = false
  }
}

// Load Data
onMounted(async () => {
  try {
    const res = await axios.get(`/admin/layanan/${route.params.id}`)
    const s = res.data.data ?? res.data

    form.value.name                 = s.name
    form.value.service_type         = s.type === 'Layanan Langsung' ? 'langsung' : 'paket'
    form.value.officers             = Array.isArray(s.caregivers) ? s.caregivers : []
    form.value.display_order        = s.order
    form.value.description          = s.description || ''
    form.value.special_requirements = s.special_requirements || ''
    form.value.is_active            = !!s.is_active
    existingPhoto.value             = s.photo ?? null

    if (s.type === 'Layanan Langsung') {
      form.value.duration      = s.duration || ''
      form.value.duration_unit = s.duration_unit || ''
      form.value.base_price    = s.base_price ?? null
      form.value.price_unit    = s.price_unit || ''
    }

    if (s.type === 'Layanan Paket') {
      form.value.packages = (s.options ?? []).map((o, i) => ({
        _key:          i,
        name:          o.option_name,
        is_active:     !!o.is_active,
        duration:      o.duration,
        duration_unit: o.duration_unit, // pastikan field ini ada dari API
        base_price:    o.base_price,
        price_unit:    o.price_unit,
        description:   o.description || '',
      }))
    }
  } catch (e) {
    generalError.value = 'Gagal memuat data layanan.'
  }
})
</script>