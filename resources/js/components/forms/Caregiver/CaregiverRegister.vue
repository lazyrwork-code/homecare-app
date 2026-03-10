<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Tambah Caregiver">
        <form @submit.prevent="handleSubmit" class="space-y-6">

          <!-- Section: Informasi Akun -->
          <div>
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Informasi Akun</h4>
            <div class="grid grid-cols-1 gap-5">

              <!-- Email -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
                <input
                  v-model="form.email"
                  type="email"
                  placeholder="email@example.com"
                  @input="validateEmail"
                  @blur="validateEmail"
                  :class="errors.email ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="errors.email" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.email) ? errors.email[0] : errors.email }}</p>
              </div>
              <!-- Email -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Email <span class="text-red-500">*</span></label>
                <input
                  v-model="form.email"
                  type="email"
                  placeholder="email@example.com"
                  @input="validateEmail"
                  @blur="validateEmail"
                  :class="errors.email ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="errors.email" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.email) ? errors.email[0] : errors.email }}</p>
              </div>

              <!-- Nomor Telepon -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nomor Telepon <span class="text-red-500">*</span></label>
                <div class="relative">
                  <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-gray-500 dark:text-gray-400 pointer-events-none select-none">
                    +62
                  </span>
                  <input
                    v-model="form.phone"
                    type="text"
                    placeholder="8xxxxxxxxxx"
                    maxlength="13"
                    @input="validatePhone"
                    @blur="validatePhone"
                    :class="errors.phone ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent pl-12 pr-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                </div>
                <p v-if="errors.phone" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.phone) ? errors.phone[0] : errors.phone }}</p>
              </div>

            <!-- Password & Konfirmasi - 2 kolom -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                <!-- Password -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Password <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="Min. 8 karakter"
                      @input="validatePassword"
                      @blur="validatePassword"
                      :class="errors.password ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span @click="showPassword = !showPassword" class="absolute z-30 -translate-y-1/2 cursor-pointer right-4 top-1/2">
                      <svg v-if="!showPassword" class="fill-gray-500 dark:fill-gray-400" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500 dark:fill-gray-400" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.password) ? errors.password[0] : errors.password }}</p>
                </div>

                <!-- Konfirmasi Password -->
                <div>
                  <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Password <span class="text-red-500">*</span></label>
                  <div class="relative">
                    <input
                      :type="showPasswordConfirm ? 'text' : 'password'"
                      v-model="form.password_confirmation"
                      placeholder="Ulangi password"
                      @input="validatePasswordConfirm"
                      @blur="validatePasswordConfirm"
                      :class="errors.password_confirmation ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                      class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                    />
                    <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute z-30 -translate-y-1/2 cursor-pointer right-4 top-1/2">
                      <svg v-if="!showPasswordConfirm" class="fill-gray-500 dark:fill-gray-400" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
                      <svg v-else class="fill-gray-500 dark:fill-gray-400" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
                    </span>
                  </div>
                  <p v-if="errors.password_confirmation" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.password_confirmation) ? errors.password_confirmation[0] : errors.password_confirmation }}</p>
                </div>

              </div>
            </div>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Section: Data Diri -->
          <div>
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Data Diri</h4>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap <span class="text-red-500">*</span></label>
                <input
                  v-model="form.name"
                  type="text"
                  placeholder="Nama lengkap"
                  @input="validateName"
                  @blur="validateName"
                  :class="errors.name ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="errors.name" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.name) ? errors.name[0] : errors.name }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">NIK <span class="text-red-500">*</span></label>
                <input
                  v-model="form.nik"
                  type="text"
                  placeholder="16 digit NIK"
                  maxlength="16"
                  @input="validateNik"
                  @blur="validateNik"
                  :class="errors.nik ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="errors.nik" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.nik) ? errors.nik[0] : errors.nik }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tempat Lahir <span class="text-red-500">*</span></label>
                <input
                  v-model="form.birth_place"
                  type="text"
                  placeholder="Kota kelahiran"
                  @input="validateBirthPlace"
                  @blur="validateBirthPlace"
                  :class="errors.birth_place ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="errors.birth_place" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.birth_place) ? errors.birth_place[0] : errors.birth_place }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tanggal Lahir <span class="text-red-500">*</span></label>
                <div class="relative">
                  <flat-pickr
                    v-model="form.birth_date"
                    :config="flatpickrConfig"
                    placeholder="Pilih tanggal lahir"
                    @on-change="validateBirthDate"
                    :class="errors.birth_date ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                    class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                  <span class="absolute text-gray-500 -translate-y-1/2 pointer-events-none right-3 top-1/2 dark:text-gray-400">
                    <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" fill="" />
                    </svg>
                  </span>
                </div>
                <p v-if="errors.birth_date" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.birth_date) ? errors.birth_date[0] : errors.birth_date }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis Kelamin <span class="text-red-500">*</span></label>
                <div class="relative z-20 bg-transparent">
                  <select
                    v-model="form.gender"
                    @change="validateGender"
                    :class="[
                      errors.gender ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      form.gender ? 'text-gray-800 dark:text-white/90' : ''
                    ]"
                    class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-400 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:placeholder:text-white/30"
                  >
                    <option value="" disabled>Pilih jenis kelamin</option>
                    <option value="male" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Laki-laki</option>
                    <option value="female" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Perempuan</option>
                  </select>
                  <span class="absolute z-30 text-gray-700 -translate-y-1/2 pointer-events-none right-4 top-1/2 dark:text-gray-400">
                    <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </span>
                </div>
                <p v-if="errors.gender" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.gender) ? errors.gender[0] : errors.gender }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Profesi <span class="text-red-500">*</span></label>
                <div class="relative z-20 bg-transparent">
                  <select
                    v-model="form.profession"
                    @change="validateProfession"
                    :class="[
                      errors.profession ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700',
                      form.profession ? 'text-gray-800 dark:text-white/90' : ''
                    ]"
                    class="dark:bg-dark-900 h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-400 shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:placeholder:text-white/30"
                  >
                    <option value="" disabled>Pilih profesi</option>
                    <option value="Caregiver" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Caregiver</option>
                    <option value="Perawat" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Perawat</option>
                    <option value="Dokter" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Dokter</option>
                    <option value="Bidan" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Bidan</option>
                    <option value="Fisioterapis" class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">Fisioterapis</option>
                  </select>
                  <span class="absolute z-30 text-gray-700 -translate-y-1/2 pointer-events-none right-4 top-1/2 dark:text-gray-400">
                    <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </span>
                </div>
                <p v-if="errors.profession" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.profession) ? errors.profession[0] : errors.profession }}</p>
              </div>

            </div>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Section: Alamat -->
          <div>
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Alamat</h4>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

              <!-- Alamat Rumah -->
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Alamat Rumah <span class="text-red-500">*</span></label>
                <textarea
                  v-model="form.home_address"
                  placeholder="Alamat rumah lengkap"
                  rows="4"
                  @input="validateHomeAddress"
                  @blur="validateHomeAddress"
                  :class="errors.home_address ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="dark:bg-dark-900 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                ></textarea>
                <p v-if="errors.home_address" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.home_address) ? errors.home_address[0] : errors.home_address }}</p>
                <p v-else class="text-theme-xs text-gray-400"></p>
                <p :class="form.home_address.length >= 255 ? 'text-error-500' : 'text-gray-400'" class="text-theme-xs ml-auto">
                  {{ form.home_address.length }}/255
                </p>
              </div>

              <!-- Alamat Kerja — Fasyankes Autocomplete -->
              <div>
                <div class="flex items-center justify-between mb-1.5">
                  <label class="text-sm font-medium text-gray-700 dark:text-gray-400">
                    Tempat Kerja (Fasyankes) <span class="text-red-500">*</span>
                  </label>
                  <button
                    v-if="!selectedFasyankes"
                    type="button"
                    @click="toggleFasyankesManual"
                    class="text-xs text-brand-500 hover:text-brand-600 transition"
                  >
                    {{ fasyankesManual ? 'Cari dari data' : 'Isi manual' }}
                  </button>
                </div>

                <!-- Mode manual -->
                <template v-if="fasyankesManual">
                  <input
                    v-model="form.work_fasyankes_name"
                    type="text"
                    placeholder="Nama tempat kerja"
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 mb-2"
                  />
                  <input
                    v-model="form.work_address"
                    type="text"
                    placeholder="Alamat tempat kerja"
                    class="dark:bg-dark-900 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                  />
                </template>

                <!-- Mode autocomplete (default) -->
                <template v-else>
                  <!-- Sudah dipilih: tampil card ringkasan -->
                  <div
                    v-if="selectedFasyankes"
                    class="flex items-start gap-3 rounded-lg border border-brand-300 bg-brand-50 px-4 py-3 dark:border-brand-700 dark:bg-brand-500/10"
                  >
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ selectedFasyankes.nama }}</p>
                      <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ selectedFasyankes.jenis_sarana }}</p>
                      <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 line-clamp-2">{{ selectedFasyankes.alamat }}</p>
                    </div>
                    <button
                      type="button"
                      @click="clearFasyankes"
                      class="shrink-0 text-gray-400 hover:text-error-500 dark:hover:text-error-400 transition-colors mt-0.5"
                      title="Ganti fasyankes"
                    >
                      <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
                        <path d="M5 5L15 15M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                      </svg>
                    </button>
                  </div>

                  <!-- Belum dipilih: input search -->
                  <div v-else class="relative">
                    <div class="relative">
                      <input
                        v-model="fasyankes.keyword"
                        type="text"
                        placeholder="Ketik nama fasyankes..."
                        @input="onFasyankesInput"
                        @focus="onFasyankesInput"
                        @blur="onFasyankesBlur"
                        :class="errors.work_fasyankes_id ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                        class="dark:bg-dark-900 h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                      />
                      <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none">
                        <svg v-if="fasyankes.loading" class="animate-spin text-gray-400" width="18" height="18" viewBox="0 0 24 24" fill="none">
                          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                        </svg>
                        <svg v-else class="fill-gray-400" width="18" height="18" viewBox="0 0 20 20" fill="none">
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M9 3a6 6 0 100 12A6 6 0 009 3zM1 9a8 8 0 1114.32 4.906l3.387 3.387a1 1 0 01-1.414 1.414l-3.387-3.387A8 8 0 011 9z"/>
                        </svg>
                      </span>
                    </div>

                    <!-- Dropdown hasil pencarian -->
                    <div
                      v-if="fasyankes.showDropdown && (fasyankes.results.length > 0 || fasyankes.keyword.length >= 3)"
                      class="absolute z-50 mt-1 w-full rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900 max-h-60 overflow-y-auto"
                    >
                      <template v-if="fasyankes.results.length > 0">
                        <button
                          v-for="item in fasyankes.results"
                          :key="item.kode_satusehat"
                          type="button"
                          @mousedown.prevent="selectFasyankes(item)"
                          class="w-full px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 last:border-0"
                        >
                          <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">{{ item.nama }}</p>
                          <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ item.jenis_sarana }}</p>
                          <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 truncate">{{ item.alamat }}</p>
                        </button>
                      </template>
                      <div v-else-if="fasyankes.keyword.length >= 3 && !fasyankes.loading" class="px-4 py-3 text-sm text-gray-400 text-center">
                        Fasyankes tidak ditemukan
                      </div>
                      <div v-else-if="fasyankes.keyword.length > 0 && fasyankes.keyword.length < 3" class="px-4 py-3 text-sm text-gray-400 text-center">
                        Ketik minimal 3 karakter...
                      </div>
                    </div>
                  </div>
                </template>

                <p v-if="errors.work_fasyankes_id" class="mt-1.5 text-theme-xs text-error-500">
                  {{ Array.isArray(errors.work_fasyankes_id) ? errors.work_fasyankes_id[0] : errors.work_fasyankes_id }}
                </p>
                <p v-else-if="!fasyankesManual" class="mt-1 text-xs text-gray-400">Cari berdasarkan nama fasyankes</p>
              </div>

              <!-- Deskripsi -->
              <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Deskripsi</label>
                <textarea
                  v-model="form.description"
                  placeholder="Deskripsi singkat (opsional)"
                  rows="4"
                  class="dark:bg-dark-900 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                ></textarea>
              </div>

            </div>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Section: Dokumen & Foto -->
          <div>
            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4">Dokumen & Foto</h4>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto Profil <span class="text-red-500">*</span></label>
                <input
                  @change="handleFile('photo_profile', $event); validatePhotoProfile($event)"
                  type="file"
                  accept="image/jpg,image/jpeg,image/png"
                  class="focus:border-ring-brand-300 h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 shadow-theme-xs transition-colors file:mr-5 file:border-collapse file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3.5 file:pr-3 file:text-sm file:text-gray-700 placeholder:text-gray-400 hover:file:bg-gray-100 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                />
                <p class="mt-1 text-xs text-gray-400">JPG, JPEG, PNG. Maks 5MB</p>
                <p v-if="errors.photo_profile" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.photo_profile) ? errors.photo_profile[0] : errors.photo_profile }}</p>
              </div>

              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Foto KTP <span class="text-red-500">*</span></label>
                <input
                  @change="handleFile('ktp', $event); validateKtp($event)"
                  type="file"
                  accept="image/jpg,image/jpeg,image/png"
                  class="focus:border-ring-brand-300 h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 shadow-theme-xs transition-colors file:mr-5 file:border-collapse file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3.5 file:pr-3 file:text-sm file:text-gray-700 placeholder:text-gray-400 hover:file:bg-gray-100 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                />
                <p class="mt-1 text-xs text-gray-400">JPG, JPEG, PNG. Maks 10MB</p>
                <p v-if="errors.ktp" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.ktp) ? errors.ktp[0] : errors.ktp }}</p>
              </div>

              <div class="sm:col-span-2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Dokumen <span class="text-red-500">*</span></label>
                <input
                  @change="handleFile('document', $event); validateDocument($event)"
                  type="file"
                  accept=".pdf,.doc,.docx,image/jpg,image/jpeg,image/png"
                  class="focus:border-ring-brand-300 h-11 w-full overflow-hidden rounded-lg border border-gray-300 bg-transparent text-sm text-gray-500 shadow-theme-xs transition-colors file:mr-5 file:border-collapse file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:border-solid file:border-gray-200 file:bg-gray-50 file:py-3 file:pl-3.5 file:pr-3 file:text-sm file:text-gray-700 placeholder:text-gray-400 hover:file:bg-gray-100 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 dark:file:border-gray-800 dark:file:bg-white/[0.03] dark:file:text-gray-400"
                />
                <p class="mt-1 text-xs text-gray-400">PDF, DOC, DOCX, JPG, JPEG, PNG. Maks 10MB</p>
                <p v-if="errors.document" class="mt-1.5 text-theme-xs text-error-500">{{ Array.isArray(errors.document) ? errors.document[0] : errors.document }}</p>
              </div>

            </div>
          </div>

          <hr class="border-gray-200 dark:border-gray-700" />

          <!-- Error Umum -->
          <div v-if="generalError" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ generalError }}
          </div>

          <!-- Tombol -->
          <div class="flex justify-end gap-3">
            <button
              type="button"
              @click="$router.back()"
              class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="loading"
              class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition"
            >
              {{ loading ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>

        </form>
      </ComponentCard>
    </div>

    <Modal v-if="showSuccessModal">
      <template #body>
        <div class="relative w-full max-w-sm rounded-2xl bg-white p-6 dark:bg-gray-900 shadow-xl text-center">
          <!-- Icon centang -->
          <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/10">
            <svg class="text-success-500" width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
          <h4 class="text-base font-semibold text-gray-800 dark:text-white/90 mb-1">Caregiver Berhasil Ditambahkan</h4>
          <p class="text-sm text-gray-500 dark:text-gray-400">Mengalihkan ke halaman caregiver...</p>
          <!-- Loading dots -->
          <div class="mt-4 flex items-center justify-center gap-1">
            <span class="h-2 w-2 rounded-full bg-brand-500 animate-bounce [animation-delay:-0.3s]"></span>
            <span class="h-2 w-2 rounded-full bg-brand-500 animate-bounce [animation-delay:-0.15s]"></span>
            <span class="h-2 w-2 rounded-full bg-brand-500 animate-bounce"></span>
          </div>
        </div>
      </template>
    </Modal>

  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'
import Modal from '@/components/ui/Modal.vue'

const router = useRouter()
const currentPageTitle = ref('Tambah Caregiver')
const loading = ref(false)
const generalError = ref('')
const errors = ref({})
const showPassword = ref(false)
const showPasswordConfirm = ref(false)
const showSuccessModal = ref(false)
const showErrorModal = ref(false)

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

// ── Fasyankes manual mode ──
const fasyankesManual = ref(false)

const toggleFasyankesManual = () => {
  fasyankesManual.value = !fasyankesManual.value
  // reset semua data fasyankes saat toggle
  clearFasyankes()
}

// -----------------------------------------------------------------------
// Fasyankes autocomplete state
// -----------------------------------------------------------------------
const selectedFasyankes = ref(null)
const fasyankes = ref({
  keyword: '',
  results: [],
  loading: false,
  showDropdown: false,
  debounceTimer: null,
})

// -----------------------------------------------------------------------
// Form state
// -----------------------------------------------------------------------
const form = ref({
  name: '',
  nik: '',
  birth_place: '',
  birth_date: '',
  gender: '',
  profession: '',
  home_address: '',
  work_address: '',        // alamat fasyankes yang dipilih
  work_fasyankes_id: '',   // kode_satusehat
  work_fasyankes_name: '', // nama fasyankes
  work_fasyankes_type: '', // jenis sarana
  description: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  photo_profile: null,
  ktp: null,
  document: null,
})

// -----------------------------------------------------------------------
// Fasyankes handlers
// -----------------------------------------------------------------------
const onFasyankesInput = () => {
  fasyankes.value.showDropdown = true
  clearTimeout(fasyankes.value.debounceTimer)

  if (fasyankes.value.keyword.length < 3) {
    fasyankes.value.results = []
    return
  }

  fasyankes.value.debounceTimer = setTimeout(() => {
    searchFasyankes()
  }, 400)
}

const onFasyankesBlur = () => {
  setTimeout(() => {
    fasyankes.value.showDropdown = false
  }, 150)
}

const searchFasyankes = async () => {
  fasyankes.value.loading = true
  try {
    const res = await axios.get('/api/satusehat/fasyankes', {
      params: { keyword: fasyankes.value.keyword, limit: 10 },
    })
    const items = res.data?.data ?? res.data ?? []
      fasyankes.value.results = items.map((item) => ({
      kode_satusehat: item.kode_satusehat,
      nama:           item.nama,
      jenis_sarana:   item.jenis_sarana,
      alamat:         item.alamat
    }))
  } catch {
    fasyankes.value.results = []
  } finally {
    fasyankes.value.loading = false
  }
}

const selectFasyankes = (item) => {
  selectedFasyankes.value        = item
  form.value.work_fasyankes_id   = item.kode_satusehat
  form.value.work_fasyankes_name = item.nama
  form.value.work_fasyankes_type = item.jenis_sarana
  form.value.work_address        = item.alamat
  fasyankes.value.showDropdown   = false
  fasyankes.value.keyword        = ''
  delete errors.value.work_fasyankes_id
}

const clearFasyankes = () => {
  selectedFasyankes.value        = null
  form.value.work_fasyankes_id   = ''
  form.value.work_fasyankes_name = ''
  form.value.work_fasyankes_type = ''
  form.value.work_address        = ''
  fasyankes.value.keyword        = ''
  fasyankes.value.results        = []
}

// -----------------------------------------------------------------------
// File handler
// -----------------------------------------------------------------------
const handleFile = (field, event) => {
  form.value[field] = event.target.files[0] || null
}

// -----------------------------------------------------------------------
// Submit
// -----------------------------------------------------------------------
const handleSubmit = async () => {
  // validasi fasyankes: wajib pilih dari dropdown ATAU isi manual
  if (!fasyankesManual.value && !form.value.work_fasyankes_id) {
    errors.value.work_fasyankes_id = 'Tempat kerja wajib dipilih.'
  } else if (fasyankesManual.value && !form.value.work_fasyankes_name) {
    errors.value.work_fasyankes_id = 'Nama tempat kerja wajib diisi.'
  } else {
    delete errors.value.work_fasyankes_id
  }

  if (Object.keys(errors.value).length > 0) return

  loading.value = true
  generalError.value = ''

  const formData = new FormData()
  Object.entries(form.value).forEach(([key, value]) => {
    if (value !== null && value !== '') {
      if (key === 'phone') {
        if (value !== null && value !== '') {
          formData.append(key, '0' + value)
        }
      } else {
        formData.append(key, value)
      }
    }
  })
console.log('form.phone:', form.value.phone)
console.log('phone yang akan dikirim:', '0' + form.value.phone)

for (let [key, val] of formData.entries()) {
  console.log(key, ':', val)
}
return false
  try {
    await axios.post('/admin/caregivers', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    showSuccessModal.value = true
    setTimeout  (() => {
      showSuccessModal.value = false
      router.push('/caregivers')
    }, 2000)
  } catch (err) {
  if (err.response?.status === 422) {
      errors.value = err.response.data.errors || {}
    } else {
      showErrorModal.value = true
      generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    loading.value = false
  }
}

// -----------------------------------------------------------------------
// Validators
// -----------------------------------------------------------------------
const validateEmail = () => {
  if (!form.value.email) errors.value.email = 'Email wajib diisi.'
  else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.value.email)) errors.value.email = 'Format email tidak valid.'
  else delete errors.value.email
}

const validatePhone = () => {
  const val = form.value.phone
  if (!val) {
    errors.value.phone = 'Nomor telepon wajib diisi.'
  } else if (!/^\d+$/.test(val)) {
    errors.value.phone = 'Nomor telepon hanya boleh berisi angka.'
  } else if (!val.startsWith('8')) {
    errors.value.phone = 'Nomor telepon harus diawali angka 8.'
  } else if (val.length < 9 || val.length > 13) {
    errors.value.phone = 'Nomor telepon harus 9–13 digit (tanpa +62).'
  } else {
    delete errors.value.phone
  }
}

const validatePassword = () => {
  const val = form.value.password
  if (!val) errors.value.password = 'Password wajib diisi.'
  else if (val.length < 8) errors.value.password = 'Password minimal 8 karakter.'
  else if (!/[a-z]/.test(val)) errors.value.password = 'Password harus mengandung huruf kecil.'
  else if (!/[A-Z]/.test(val)) errors.value.password = 'Password harus mengandung huruf kapital.'
  else if (!/[0-9]/.test(val)) errors.value.password = 'Password harus mengandung angka.'
  else delete errors.value.password
  if (form.value.password_confirmation) validatePasswordConfirm()
}

const validatePasswordConfirm = () => {
  if (!form.value.password_confirmation) errors.value.password_confirmation = 'Konfirmasi password wajib diisi.'
  else if (form.value.password_confirmation !== form.value.password) errors.value.password_confirmation = 'Password tidak cocok.'
  else delete errors.value.password_confirmation
}

const validateNik = () => {
  const val = form.value.nik
  if (!val) errors.value.nik = 'NIK wajib diisi.'
  else if (!/^\d+$/.test(val)) errors.value.nik = 'NIK hanya boleh berisi angka.'
  else if (val.length !== 16) errors.value.nik = 'NIK harus 16 digit.'
  else delete errors.value.nik
}

const validateName = () => {
  const val = form.value.name
  if (!val) errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(val)) errors.value.name = 'Nama hanya boleh berisi huruf.'
  else if (val.length > 255) errors.value.name = 'Nama maksimal 255 karakter.'
  else delete errors.value.name
}

const validateBirthPlace = () => {
  const val = form.value.birth_place
  if (!val) errors.value.birth_place = 'Tempat lahir wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(val)) errors.value.birth_place = 'Tempat lahir hanya boleh berisi huruf.'
  else if (val.length > 255) errors.value.birth_place = 'Tempat lahir maksimal 255 karakter.'
  else delete errors.value.birth_place
}

const validateBirthDate = () => {
  const val = form.value.birth_date
  if (!val) {
    errors.value.birth_date = 'Tanggal lahir wajib diisi.'
  } else {
    const selected = new Date(val)
    const today = new Date()
    const minAge = new Date()
    minAge.setFullYear(today.getFullYear() - 17)
    if (selected > today) errors.value.birth_date = 'Tanggal lahir tidak boleh lebih dari hari ini.'
    else if (selected > minAge) errors.value.birth_date = 'Caregiver minimal berusia 17 tahun.'
    else delete errors.value.birth_date
  }
}

const validateGender = () => {
  if (!form.value.gender) errors.value.gender = 'Jenis kelamin wajib dipilih.'
  else if (!['male', 'female'].includes(form.value.gender)) errors.value.gender = 'Jenis kelamin tidak valid.'
  else delete errors.value.gender
}

const profesiOptions = ['Caregiver', 'Perawat', 'Dokter', 'Bidan', 'Fisioterapis']

const validateProfession = () => {
  if (!form.value.profession) errors.value.profession = 'Profesi wajib dipilih.'
  else if (!profesiOptions.includes(form.value.profession)) errors.value.profession = 'Profesi tidak valid.'
  else delete errors.value.profession
}

const validateHomeAddress = () => {
  if (!form.value.home_address) errors.value.home_address = 'Alamat rumah wajib diisi.'
  else if (form.value.home_address.length > 255) errors.value.home_address = 'Alamat rumah maksimal 255 karakter.'
  else delete errors.value.home_address
}

const validatePhotoProfile = (event) => {
  const file = event.target.files[0]
  if (!file) errors.value.photo_profile = ['Foto profil wajib diupload.']
  else if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.photo_profile = ['Foto profil harus berformat JPG atau PNG.']
  else if (file.size > 5 * 1024 * 1024) errors.value.photo_profile = ['Foto profil maksimal 5MB.']
  else delete errors.value.photo_profile
}

const validateKtp = (event) => {
  const file = event.target.files[0]
  if (!file) errors.value.ktp = ['Foto KTP wajib diupload.']
  else if (!['image/jpeg', 'image/png'].includes(file.type)) errors.value.ktp = ['Foto KTP harus berformat JPG atau PNG.']
  else if (file.size > 10 * 1024 * 1024) errors.value.ktp = ['Foto KTP maksimal 10MB.']
  else delete errors.value.ktp
}

const validateDocument = (event) => {
  const file = event.target.files[0]
  const allowedTypes = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png',
  ]
  if (!file) errors.value.document = ['Dokumen wajib diupload.']
  else if (!allowedTypes.includes(file.type)) errors.value.document = ['Dokumen harus berformat PDF, DOC, DOCX, JPG, atau PNG.']
  else if (file.size > 10 * 1024 * 1024) errors.value.document = ['Dokumen maksimal 10MB.']
  else delete errors.value.document
}
</script>