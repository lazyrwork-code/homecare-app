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

          <!-- Header Card: mirip detail -->
          <ComponentCard>
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
              <!-- Foto Profil dengan overlay ganti -->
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

              <!-- Nama, email, badge -->
              <div class="flex-1 text-center sm:text-left">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ form.name || 'Nama Caregiver' }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">{{ form.email }}</p>
                <div class="flex flex-wrap gap-2 mt-3 justify-center sm:justify-start">
                  <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ form.profession || 'Profesi' }}
                  </span>
                  <!-- Status toggle badge -->
                  <button
                    type="button"
                    @click="form.status = form.status === 'active' ? 'inactive' : 'active'"
                    :class="[
                      'inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-medium transition',
                      form.status === 'active'
                        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500'
                        : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400'
                    ]"
                    title="Klik untuk ubah status"
                  >
                    {{ form.status === 'active' ? 'Aktif' : 'Tidak Aktif' }}
                    <svg class="h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                  </button>
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ form.gender === 'male' ? '♂ Laki-laki' : form.gender === 'female' ? '♀ Perempuan' : '-' }}
                  </span>
                </div>
                <p v-if="errors.photo_profile" class="mt-2 text-xs text-error-500">{{ Array.isArray(errors.photo_profile) ? errors.photo_profile[0] : errors.photo_profile }}</p>
                <p v-else class="mt-2 text-xs text-gray-400">Hover foto untuk mengganti • Klik badge status untuk mengubah</p>
              </div>

              <!-- Tombol Simpan & Batal -->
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

            <!-- Data Diri -->
            <ComponentCard title="Data Diri">
              <dl class="space-y-4">
                <div class="grid grid-cols-2 gap-4">
                  <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">NIK</dt>
                    <input v-model="form.nik" type="text" placeholder="16 digit" maxlength="16"
                      @input="validateNik" @blur="validateNik"
                      :class="errors.nik ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <p v-if="errors.nik" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.nik) ? errors.nik[0] : errors.nik }}</p>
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
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Nama Lengkap</dt>
                  <input v-model="form.name" type="text" placeholder="Nama lengkap"
                    @input="validateName" @blur="validateName"
                    :class="errors.name ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <p v-if="errors.name" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Profesi</dt>
                  <input v-model="form.profession" type="text" placeholder="Contoh: Perawat, Bidan" maxlength="100"
                    @input="validateProfession" @blur="validateProfession"
                    :class="errors.profession ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                  <div class="flex justify-between mt-1">
                    <p v-if="errors.profession" class="text-xs text-error-500">{{ Array.isArray(errors.profession) ? errors.profession[0] : errors.profession }}</p>
                    <p :class="form.profession.length >= 100 ? 'text-error-500' : 'text-gray-400'" class="text-xs ml-auto">{{ form.profession.length }}/100</p>
                  </div>
                </div>
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Deskripsi</dt>
                  <textarea v-model="form.description" placeholder="Deskripsi singkat (opsional)" rows="3"
                    class="mt-1 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                </div>
              </dl>
            </ComponentCard>

            <!-- Alamat Rumah -->
            <ComponentCard title="Alamat Rumah">
              <dl class="space-y-4">
                <div>
                  <dt class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">Alamat</dt>
                  <textarea v-model="form.home_address" placeholder="Alamat rumah lengkap" rows="6"
                    @input="validateHomeAddress" @blur="validateHomeAddress"
                    :class="errors.home_address ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="mt-1 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
                  <div class="flex justify-between mt-1">
                    <p v-if="errors.home_address" class="text-xs text-error-500">{{ Array.isArray(errors.home_address) ? errors.home_address[0] : errors.home_address }}</p>
                    <p :class="form.home_address.length >= 255 ? 'text-error-500' : 'text-gray-400'" class="text-xs ml-auto">{{ form.home_address.length }}/255</p>
                  </div>
                </div>
              </dl>
            </ComponentCard>

            <!-- Tempat Kerja -->
            <ComponentCard title="Tempat Kerja (Fasyankes)">
              <dl class="space-y-3">
                <!-- Sudah dipilih -->
                <div v-if="selectedFasyankes" class="flex items-start gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-3 dark:border-brand-700 dark:bg-brand-500/10">
                  <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ selectedFasyankes.nama }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ selectedFasyankes.jenis_sarana }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 line-clamp-2">{{ selectedFasyankes.alamat }}</p>
                  </div>
                  <button type="button" @click="clearFasyankes" class="shrink-0 text-gray-400 hover:text-error-500 transition-colors mt-0.5" title="Ganti fasyankes">
                    <svg width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" /></svg>
                  </button>
                </div>

                <!-- Input search -->
                <div v-else class="relative">
                  <div class="relative">
                    <input v-model="fasyankes.keyword" type="text" placeholder="Ketik nama fasyankes..."
                      @input="onFasyankesInput" @focus="onFasyankesInput" @blur="onFasyankesBlur"
                      :class="errors.work_fasyankes_id ? 'border-error-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" />
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                      <svg v-if="fasyankes.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                      <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/></svg>
                    </span>
                  </div>
                  <div v-if="fasyankes.showDropdown && (fasyankes.results.length > 0 || fasyankes.keyword.length >= 3)"
                    class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-60 overflow-y-auto">
                    <template v-if="fasyankes.results.length > 0">
                      <button v-for="item in fasyankes.results" :key="item.kode_satusehat" type="button"
                        @mousedown.prevent="selectFasyankes(item)"
                        class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0">
                        <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ item.nama }}</p>
                        <p class="text-xs text-gray-500 mt-0.5">{{ item.jenis_sarana }}</p>
                        <p class="text-xs text-gray-400 mt-0.5 truncate">{{ item.alamat }}</p>
                      </button>
                    </template>
                    <div v-else-if="fasyankes.keyword.length >= 3 && !fasyankes.loading" class="px-4 py-3 text-sm text-gray-400 text-center">Fasyankes tidak ditemukan</div>
                    <div v-else class="px-4 py-3 text-sm text-gray-400 text-center">Ketik minimal 3 karakter...</div>
                  </div>
                </div>

                <p v-if="errors.work_fasyankes_id" class="text-xs text-error-500">{{ Array.isArray(errors.work_fasyankes_id) ? errors.work_fasyankes_id[0] : errors.work_fasyankes_id }}</p>
                <p v-else class="text-xs text-gray-400">Cari berdasarkan nama fasyankes</p>
              </dl>
            </ComponentCard>

            <!-- Dokumen & Foto -->
            <ComponentCard title="Dokumen & Foto" class="sm:col-span-2">
              <p class="text-xs text-gray-400 mb-4">Kosongkan jika tidak ingin mengganti file yang sudah ada.</p>
              <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">

                <!-- Foto KTP -->
                <div>
                  <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Foto KTP</p>
                  <div v-if="currentKtpUrl && !newFiles.ktp" class="relative group mb-2">
                    <img :src="currentKtpUrl" alt="Foto KTP" class="w-full h-32 object-cover rounded-lg border border-gray-200 dark:border-gray-700" />
                    <a :href="currentKtpUrl" target="_blank" class="absolute inset-0 flex items-center justify-center rounded-lg bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity">
                      <span class="text-white text-xs font-medium">Lihat Penuh</span>
                    </a>
                  </div>
                  <input @change="handleFile('ktp', $event); validateKtp($event)" type="file" accept="image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
                  <p class="mt-1 text-xs text-gray-400">JPG, PNG. Maks 10MB</p>
                  <p v-if="errors.ktp" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.ktp) ? errors.ktp[0] : errors.ktp }}</p>
                </div>

                <!-- Dokumen -->
                <div>
                  <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-2">Dokumen</p>
                  <div v-if="currentDocumentUrl && !newFiles.document" class="mb-2">
                    <a :href="currentDocumentUrl" target="_blank"
                      class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-brand-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                      </svg>
                      Lihat Dokumen
                    </a>
                  </div>
                  <input @change="handleFile('document', $event); validateDocument($event)" type="file" accept=".pdf,.doc,.docx,image/jpg,image/jpeg,image/png"
                    class="h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 file:mr-4 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3 file:pr-3 file:text-sm file:text-gray-700 hover:file:bg-gray-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400" />
                  <p class="mt-1 text-xs text-gray-400">PDF, DOC, DOCX, JPG, PNG. Maks 10MB</p>
                  <p v-if="errors.document" class="mt-1 text-xs text-error-500">{{ Array.isArray(errors.document) ? errors.document[0] : errors.document }}</p>
                </div>

              </div>
            </ComponentCard>

          </div>
        </form>
      </template>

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
const currentPageTitle = ref('Edit Caregiver')

const pageLoading    = ref(true)
const pageError      = ref('')
const submitLoading  = ref(false)
const generalError   = ref('')
const errors         = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)

const photoPreview       = ref('')
const currentPhotoUrl    = ref('')
const currentKtpUrl      = ref('')
const currentDocumentUrl = ref('')
const newFiles = ref({ photo_profile: null, ktp: null, document: null })

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

const selectedFasyankes = ref(null)
const fasyankes = ref({
  keyword: '', results: [], loading: false, showDropdown: false, debounceTimer: null,
})

const form = ref({
  name: '', nik: '', birth_place: '', birth_date: '', gender: '',
  profession: '', status: 'active', home_address: '',
  work_address: '', work_fasyankes_id: '', work_fasyankes_name: '', work_fasyankes_type: '',
  description: '', email: '', password: '', password_confirmation: '',
  photo_profile: null, ktp: null, document: null,
})

onMounted(async () => {
  try {
    const res  = await axios.get(`/api/caregiver/profiles/${route.params.id}`)
    const data = res.data.profile || res.data

    form.value.name                = data.name                || ''
    form.value.email               = data.email               || ''
    form.value.nik                 = data.nik                 || ''
    form.value.birth_place         = data.birth_place         || ''
    form.value.birth_date          = data.birth_date          || ''
    form.value.gender              = data.gender              || ''
    form.value.profession          = data.profession          || ''
    form.value.status              = data.status              || 'active'
    form.value.description         = data.description         || ''
    form.value.home_address        = data.home_address        || ''
    form.value.work_address        = data.work_address        || ''
    form.value.work_fasyankes_id   = data.work_fasyankes_id   || ''
    form.value.work_fasyankes_name = data.work_fasyankes_name || ''
    form.value.work_fasyankes_type = data.work_fasyankes_type || ''

    // ✅ Prefill fasyankes — gunakan fallback supaya selalu tampil jika ada data kerja
    if (data.work_fasyankes_id || data.work_fasyankes_name || data.work_address) {
      selectedFasyankes.value = {
        kode_satusehat: data.work_fasyankes_id   || '',
        nama:           data.work_fasyankes_name || 'Fasyankes',
        jenis_sarana:   data.work_fasyankes_type || '',
        alamat:         data.work_address        || '',
      }
    }

    currentPhotoUrl.value    = data.profile_photo_url || data.profile_photo_path || ''
    currentKtpUrl.value      = data.ktp_photo_path    || ''
    currentDocumentUrl.value = data.document_path     || ''

  } catch (err) {
    pageError.value = err.response?.data?.message || 'Gagal memuat data caregiver.'
  } finally {
    pageLoading.value = false
  }
})

const handlePhotoChange = (event) => {
  const file = event.target.files[0]
  if (!file) return
  form.value.photo_profile = file
  newFiles.value.photo_profile = file
  photoPreview.value = URL.createObjectURL(file)
  validatePhotoProfile(event)
}

const onFasyankesInput = () => {
  fasyankes.value.showDropdown = true
  clearTimeout(fasyankes.value.debounceTimer)
  if (fasyankes.value.keyword.length < 3) { fasyankes.value.results = []; return }
  fasyankes.value.debounceTimer = setTimeout(searchFasyankes, 400)
}
const onFasyankesBlur = () => { setTimeout(() => { fasyankes.value.showDropdown = false }, 150) }
const searchFasyankes = async () => {
  fasyankes.value.loading = true
  try {
    const res = await axios.get('/api/satusehat/fasyankes', { params: { keyword: fasyankes.value.keyword, limit: 10 } })
    const items = res.data?.data ?? res.data ?? []
    fasyankes.value.results = items.map((i) => ({ kode_satusehat: i.kode_satusehat, nama: i.nama, jenis_sarana: i.jenis_sarana, alamat: i.alamat }))
  } catch { fasyankes.value.results = [] }
  finally { fasyankes.value.loading = false }
}
const selectFasyankes = (item) => {
  selectedFasyankes.value = item
  form.value.work_fasyankes_id   = item.kode_satusehat
  form.value.work_fasyankes_name = item.nama
  form.value.work_fasyankes_type = item.jenis_sarana
  form.value.work_address        = item.alamat
  fasyankes.value.showDropdown = false
  fasyankes.value.keyword = ''
  delete errors.value.work_fasyankes_id
}
const clearFasyankes = () => {
  selectedFasyankes.value = null
  form.value.work_fasyankes_id = form.value.work_fasyankes_name = form.value.work_fasyankes_type = form.value.work_address = ''
  fasyankes.value.keyword = ''; fasyankes.value.results = []
}

const handleFile = (field, event) => {
  const file = event.target.files[0] || null
  form.value[field] = file
  newFiles.value[field] = file
}

const handleSubmit = async () => {
  if (!form.value.work_fasyankes_id) errors.value.work_fasyankes_id = 'Tempat kerja wajib dipilih.'
  if (Object.keys(errors.value).length > 0) return

  submitLoading.value = true
  generalError.value  = ''

  const fd = new FormData()
  // fd.append('_method', 'PUT')
  ;['name','nik','birth_place','birth_date','gender','profession','status','home_address','work_address','work_fasyankes_id','work_fasyankes_name','work_fasyankes_type','description']
    .forEach((k) => { if (form.value[k] !== null && form.value[k] !== '') fd.append(k, form.value[k]) })
  if (form.value.password) { fd.append('password', form.value.password); fd.append('password_confirmation', form.value.password_confirmation) }
  if (form.value.photo_profile) fd.append('photo_profile', form.value.photo_profile)
  if (form.value.ktp)           fd.append('ktp', form.value.ktp)
  if (form.value.document)      fd.append('document', form.value.document)

  try {
    await axios.post(`/api/caregiver/profiles/${route.params.id}`, fd, { headers: { 'Content-Type': 'multipart/form-data' } })
    router.push(`/caregiver/${route.params.id}`)
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally { submitLoading.value = false }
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
  if (!form.value.password_confirmation)                              errors.value.password_confirmation = 'Wajib diisi.'
  else if (form.value.password_confirmation !== form.value.password) errors.value.password_confirmation = 'Password tidak cocok.'
  else delete errors.value.password_confirmation
}
const validateNik = () => {
  const v = form.value.nik
  if (!v) errors.value.nik = 'NIK wajib diisi.'
  else if (!/^\d+$/.test(v)) errors.value.nik = 'Hanya angka.'
  else if (v.length !== 16)  errors.value.nik = 'Harus 16 digit.'
  else delete errors.value.nik
}
const validateName = () => {
  const v = form.value.name
  if (!v) errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.name = 'Hanya huruf.'
  else if (v.length > 255) errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}
const validateBirthPlace = () => {
  const v = form.value.birth_place
  if (!v) errors.value.birth_place = 'Wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.birth_place = 'Hanya huruf.'
  else delete errors.value.birth_place
}
const validateBirthDate = () => {
  const v = form.value.birth_date
  if (!v) { errors.value.birth_date = 'Wajib diisi.'; return }
  const sel = new Date(v), minAge = new Date()
  minAge.setFullYear(minAge.getFullYear() - 17)
  if (sel > new Date())  errors.value.birth_date = 'Tidak boleh lebih dari hari ini.'
  else if (sel > minAge) errors.value.birth_date = 'Minimal berusia 17 tahun.'
  else delete errors.value.birth_date
}
const validateGender = () => {
  if (!form.value.gender || !['male','female'].includes(form.value.gender)) errors.value.gender = 'Wajib dipilih.'
  else delete errors.value.gender
}
const validateProfession = () => {
  const v = form.value.profession
  if (!v) errors.value.profession = 'Wajib diisi.'
  else if (v.length > 100) errors.value.profession = 'Maks 100 karakter.'
  else delete errors.value.profession
}
const validateHomeAddress = () => {
  if (!form.value.home_address)                  errors.value.home_address = 'Wajib diisi.'
  else if (form.value.home_address.length > 255) errors.value.home_address = 'Maks 255 karakter.'
  else delete errors.value.home_address
}
const validatePhotoProfile = (event) => {
  const file = event.target.files[0]
  if (!file) { delete errors.value.photo_profile; return }
  if (!['image/jpeg','image/png'].includes(file.type)) errors.value.photo_profile = 'Harus JPG atau PNG.'
  else if (file.size > 5 * 1024 * 1024)               errors.value.photo_profile = 'Maks 5MB.'
  else delete errors.value.photo_profile
}
const validateKtp = (event) => {
  const file = event.target.files[0]
  if (!file) { delete errors.value.ktp; return }
  if (!['image/jpeg','image/png'].includes(file.type)) errors.value.ktp = ['Harus JPG atau PNG.']
  else if (file.size > 10 * 1024 * 1024)              errors.value.ktp = ['Maks 10MB.']
  else delete errors.value.ktp
}
const validateDocument = (event) => {
  const file = event.target.files[0]
  if (!file) { delete errors.value.document; return }
  const ok = ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','image/jpeg','image/png']
  if (!ok.includes(file.type))          errors.value.document = ['Format tidak didukung.']
  else if (file.size > 10 * 1024 * 1024) errors.value.document = ['Maks 10MB.']
  else delete errors.value.document
}
</script>