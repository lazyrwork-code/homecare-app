<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">

      <!-- Loading -->
      <div v-if="pageLoading" class="flex items-center justify-center py-20">
        <svg class="animate-spin h-8 w-8 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
        </svg>
      </div>

      <!-- Error Load -->
      <div v-else-if="pageError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
        {{ pageError }}
      </div>

      <template v-else>
        <form @submit.prevent="handleSubmit" class="space-y-5 sm:space-y-6">

          <!-- Header Card -->
          <ComponentCard>
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
              <!-- Foto Profil -->
              <div class="shrink-0 relative group">
                <img
                  :src="photoPreview || currentPhotoUrl || '/images/user/default.jpg'"
                  :alt="form.name"
                  class="w-24 h-24 rounded-full object-cover ring-4 ring-brand-100 dark:ring-brand-500/20"
                />
                <label
                  for="photo-upload"
                  class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"
                >
                  <svg class="h-6 w-6 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                </label>
                <input id="photo-upload" type="file" accept="image/jpg,image/jpeg,image/png" class="hidden" @change="handlePhotoChange" />
              </div>

              <!-- Info -->
              <div class="flex-1 text-center sm:text-left">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ form.name || 'Nama User' }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ form.email }}</p>
                <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ form.gender === 'male' ? '♂ Laki-laki' : form.gender === 'female' ? '♀ Perempuan' : '-' }}
                  </span>
                  <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-medium text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    {{ form.role || 'user' }}
                  </span>
                </div>
                <p v-if="errors.photo" class="mt-2 text-xs text-error-500">{{ Array.isArray(errors.photo) ? errors.photo[0] : errors.photo }}</p>
                <p v-else class="mt-2 text-xs text-gray-400">Hover foto untuk mengganti</p>
              </div>

              <!-- Tombol -->
              <div class="flex gap-2 shrink-0">
                <button
                  type="submit"
                  :disabled="submitLoading"
                  class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 disabled:opacity-50 transition"
                >
                  <svg v-if="submitLoading" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                  {{ submitLoading ? 'Menyimpan...' : 'Simpan' }}
                </button>
                <button
                  type="button"
                  @click="$router.back()"
                  class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
                >
                  Batal
                </button>
              </div>
            </div>
          </ComponentCard>

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

            <!-- Data Diri -->
            <ComponentCard title="Data Diri">
              <dl class="space-y-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama Lengkap</dt>
                  <input v-model="form.name" type="text" placeholder="Nama lengkap"
                    @input="validateName" @blur="validateName"
                    :class="errors.name ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.name" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">No. Telepon</dt>
                  <input v-model="form.phone" type="text" placeholder="08xxxxxxxxxx" maxlength="20"
                    @input="validatePhone" @blur="validatePhone"
                    :class="errors.phone ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.phone" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.phone) ? errors.phone[0] : errors.phone }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tempat Lahir</dt>
                    <input v-model="form.birth_place" type="text" placeholder="Kota kelahiran"
                      @input="validateBirthPlace" @blur="validateBirthPlace"
                      :class="errors.birth_place ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <p v-if="errors.birth_place" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.birth_place) ? errors.birth_place[0] : errors.birth_place }}</p>
                  </div>
                  <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Tanggal Lahir</dt>
                    <div class="relative mt-1">
                      <flat-pickr v-model="form.birth_date" :config="flatpickrConfig" placeholder="Pilih tanggal"
                        @on-change="validateBirthDate"
                        :class="errors.birth_date ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                        class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                        <svg class="fill-current" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" /></svg>
                      </span>
                    </div>
                    <p v-if="errors.birth_date" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.birth_date) ? errors.birth_date[0] : errors.birth_date }}</p>
                  </div>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Jenis Kelamin</dt>
                  <div class="relative mt-1">
                    <select v-model="form.gender" @change="validateGender"
                      :class="[errors.gender ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700', form.gender ? 'text-gray-800 dark:text-white/90' : 'text-gray-400']"
                      class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900">
                      <option value="" disabled>Pilih</option>
                      <option value="male">Laki-laki</option>
                      <option value="female">Perempuan</option>
                    </select>
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                      <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.gender" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.gender) ? errors.gender[0] : errors.gender }}</p>
                </div>
              </dl>
            </ComponentCard>

            <!-- Informasi Akun -->
            <ComponentCard title="Informasi Akun">
              <dl class="space-y-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Email</dt>
                  <input v-model="form.email" type="email" disabled
                    class="mt-1 h-11 w-full rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-400 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-500" />
                  <p class="mt-1 text-xs text-gray-400">Email tidak dapat diubah</p>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Password Baru <span class="normal-case font-normal">(opsional)</span></dt>
                  <div class="relative mt-1">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="Kosongkan jika tidak ingin mengubah"
                      @input="validatePassword" @blur="validatePassword"
                      :class="errors.password ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span @click="showPassword = !showPassword" class="absolute z-30 -translate-y-1/2 cursor-pointer right-4 top-1/2">
                      <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.password) ? errors.password[0] : errors.password }}</p>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Konfirmasi Password <span class="normal-case font-normal">(opsional)</span></dt>
                  <div class="relative mt-1">
                    <input
                      :type="showPasswordConfirm ? 'text' : 'password'"
                      v-model="form.password_confirmation"
                      placeholder="Ulangi password baru"
                      @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
                      :class="errors.password_confirmation ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute z-30 -translate-y-1/2 cursor-pointer right-4 top-1/2">
                      <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.password_confirmation) ? errors.password_confirmation[0] : errors.password_confirmation }}</p>
                </div>
              </dl>
            </ComponentCard>

            <!-- Hapus Akun -->
            <ComponentCard title="Hapus Akun" class="sm:col-span-2">
              <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Setelah akun dihapus, semua data akan hilang permanen dan tidak bisa dipulihkan.</p>
              <button
                type="button"
                @click="showDeleteModal = true"
                class="inline-flex items-center gap-2 rounded-lg bg-red-500 px-4 py-2 text-sm font-medium text-white hover:bg-red-600 transition"
              >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                Hapus Akun
              </button>
            </ComponentCard>

          </div>
        </form>
      </template>

      <!-- Modal Konfirmasi Delete -->
      <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-lg p-6 w-full max-w-sm mx-4">
          <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Hapus Akun User</h3>
          <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">
            Yakin ingin menghapus akun <span class="font-medium text-gray-800 dark:text-white">{{ form.name }}</span>? Tindakan ini tidak bisa dibatalkan.
          </p>
          <div class="flex justify-end gap-3">
            <button @click="showDeleteModal = false"
              class="px-4 py-2 text-sm rounded-lg border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button @click="handleDelete" :disabled="deleteLoading"
              class="px-4 py-2 text-sm rounded-lg bg-red-500 text-white hover:bg-red-600 disabled:opacity-50 transition">
              {{ deleteLoading ? 'Menghapus...' : 'Hapus' }}
            </button>
          </div>
        </div>
      </div>

    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'

const route  = useRoute()
const router = useRouter()
const currentPageTitle = ref('Edit User')

const pageLoading   = ref(true)
const pageError     = ref('')
const submitLoading = ref(false)
const deleteLoading = ref(false)
const generalError  = ref('')
const errors        = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)
const showDeleteModal     = ref(false)

const photoPreview    = ref('')
const currentPhotoUrl = ref('')

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

const form = ref({
  name: '', email: '', phone: '', birth_place: '', birth_date: '',
  gender: '', role: '', password: '', password_confirmation: '', photo: null,
})

onMounted(async () => {
  try {
    const res  = await axios.get(`/api/admin/pengguna/${route.params.id}`)
    const data = res.data.user || res.data

    form.value.name        = data.name        || ''
    form.value.email       = data.email       || ''
    form.value.phone       = data.phone       || ''
    form.value.birth_place = data.birth_place || ''
    form.value.birth_date  = data.birth_date  || ''
    form.value.gender      = data.gender      || ''
    form.value.role        = data.role        || ''

    currentPhotoUrl.value = data.profile_photo_url || ''
  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data user.'
  } finally {
    pageLoading.value = false
  }
})

const handlePhotoChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  form.value.photo = file
  photoPreview.value = URL.createObjectURL(file)
  validatePhoto(event)
}

const handleSubmit = async () => {
  // Validasi semua field sebelum submit
  validateName()
  validatePhone()
  validateBirthPlace()
  validateBirthDate()
  validateGender()
  if (form.value.password) {
    validatePassword()
    validatePasswordConfirm()
  }
  if (Object.keys(errors.value).length > 0) return

  submitLoading.value = true
  generalError.value  = ''

  try {
    // Update profil dulu
    await axios.put(`/api/admin/pengguna/${route.params.id}`, {
      name:        form.value.name,
      phone:       form.value.phone,
      birth_place: form.value.birth_place,
      birth_date:  form.value.birth_date,
      gender:      form.value.gender,
      ...(form.value.password && {
        password:              form.value.password,
        password_confirmation: form.value.password_confirmation,
      }),
    })

    // Upload foto jika ada
    if (form.value.photo) {
      const fd = new FormData()
      fd.append('photo', form.value.photo)
      await axios.post(`/api/admin/pengguna/${route.params.id}/photo`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
    }

    router.push('/pengguna')
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    submitLoading.value = false
  }
}

const handleDelete = async () => {
  deleteLoading.value = true
  try {
    await axios.delete(`/api/admin/pengguna/${route.params.id}`)
    router.push('/pengguna')
  } catch (err) {
    generalError.value = err.response?.data?.message || 'Gagal menghapus akun.'
    showDeleteModal.value = false
  } finally {
    deleteLoading.value = false
  }
}

const validateName = () => {
  const v = form.value.name
  if (!v)                              errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v))  errors.value.name = 'Hanya huruf.'
  else if (v.length > 255)            errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}
const validatePhone = () => {
  const v = form.value.phone
  if (!v) { delete errors.value.phone; return }
  if (!/^\d+$/.test(v))  errors.value.phone = 'Hanya angka.'
  else if (v.length > 20) errors.value.phone = 'Maks 20 digit.'
  else delete errors.value.phone
}
const validateBirthPlace = () => {
  const v = form.value.birth_place
  if (!v) { delete errors.value.birth_place; return }
  if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.birth_place = 'Hanya huruf.'
  else delete errors.value.birth_place
}
const validateBirthDate = () => {
  const v = form.value.birth_date
  if (!v) { delete errors.value.birth_date; return }
  if (new Date(v) > new Date()) errors.value.birth_date = 'Tidak boleh lebih dari hari ini.'
  else delete errors.value.birth_date
}
const validateGender = () => {
  if (form.value.gender && !['male', 'female'].includes(form.value.gender))
    errors.value.gender = 'Pilihan tidak valid.'
  else delete errors.value.gender
}
const validatePassword = () => {
  if (!form.value.password) { delete errors.value.password; return }
  const v = form.value.password
  if (v.length < 8)          errors.value.password = 'Minimal 8 karakter.'
  else if (!/[a-z]/.test(v)) errors.value.password = 'Harus ada huruf kecil.'
  else if (!/[A-Z]/.test(v)) errors.value.password = 'Harus ada huruf kapital.'
  else if (!/[0-9]/.test(v)) errors.value.password = 'Harus ada angka.'
  else delete errors.value.password
  if (form.value.password_confirmation) validatePasswordConfirm()
}
const validatePasswordConfirm = () => {
  if (!form.value.password) { delete errors.value.password_confirmation; return }
  if (!form.value.password_confirmation)
    errors.value.password_confirmation = 'Wajib diisi.'
  else if (form.value.password_confirmation !== form.value.password)
    errors.value.password_confirmation = 'Password tidak cocok.'
  else delete errors.value.password_confirmation
}
const validatePhoto = (event) => {
  const file = event.target.files[0]
  if (!file) { delete errors.value.photo; return }
  if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.photo = 'Harus JPG atau PNG.'
  else if (file.size > 2 * 1024 * 1024)                 errors.value.photo = 'Maks 2MB.'
  else delete errors.value.photo
}
</script>