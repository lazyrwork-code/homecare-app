<template>
  <div class="p-5 mb-6 border border-gray-200 rounded-2xl dark:border-gray-800 lg:p-6">
    <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
      <div>
        <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90 lg:mb-6">
          Personal Information
        </h4>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 lg:gap-7 2xl:gap-x-32">
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Nama Lengkap</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.name || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Username</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.username || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Email</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.email || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">No. Telepon</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.phone || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Tempat Lahir</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.birth_place || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Tanggal Lahir</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.birth_date || '-' }}</p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Jenis Kelamin</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">
              {{ user?.gender === 'male' ? 'Laki-laki' : user?.gender === 'female' ? 'Perempuan' : '-' }}
            </p>
          </div>
          <div>
            <p class="mb-2 text-xs leading-normal text-gray-500 dark:text-gray-400">Role</p>
            <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ user?.role || '-' }}</p>
          </div>
        </div>
      </div>

      <button class="edit-button" @click="openModal">
        <svg class="fill-current" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M15.0911 2.78206C14.2125 1.90338 12.7878 1.90338 11.9092 2.78206L4.57524 10.116C4.26682 10.4244 4.0547 10.8158 3.96468 11.2426L3.31231 14.3352C3.25997 14.5833 3.33653 14.841 3.51583 15.0203C3.69512 15.1996 3.95286 15.2761 4.20096 15.2238L7.29355 14.5714C7.72031 14.4814 8.11172 14.2693 8.42013 13.9609L15.7541 6.62695C16.6327 5.74827 16.6327 4.32365 15.7541 3.44497L15.0911 2.78206ZM12.9698 3.84272C13.2627 3.54982 13.7376 3.54982 14.0305 3.84272L14.6934 4.50563C14.9863 4.79852 14.9863 5.2734 14.6934 5.56629L14.044 6.21573L12.3204 4.49215L12.9698 3.84272ZM11.2597 5.55281L5.6359 11.1766C5.53309 11.2794 5.46238 11.4099 5.43238 11.5522L5.01758 13.5185L6.98394 13.1037C7.1262 13.0737 7.25666 13.003 7.35947 12.9002L12.9833 7.27639L11.2597 5.55281Z" fill="" />
        </svg>
        Edit
      </button>
    </div>
  </div>

  <!-- Modal Edit -->
  <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
    <div class="no-scrollbar relative w-full max-w-[600px] overflow-y-auto rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-10 mx-4 max-h-[90vh]">
      <!-- Close btn -->
      <button
        @click="showModal = false"
        class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400 hover:bg-gray-200 dark:bg-white/[0.05] dark:hover:bg-white/[0.07]"
      >
        <svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" fill="none">
          <path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5418C5.65237 16.9323 5.65237 17.5655 6.04289 17.956C6.43342 18.3465 7.06658 18.3465 7.45711 17.956L11.9987 13.4144L16.5408 17.9565C16.9313 18.347 17.5645 18.347 17.955 17.9565C18.3455 17.566 18.3455 16.9328 17.955 16.5423L13.4129 12.0002L17.955 7.45808C18.3455 7.06756 18.3455 6.43439 17.955 6.04387C17.5645 5.65335 16.9313 5.65335 16.5408 6.04387L11.9987 10.586L7.45711 6.04439C7.06658 5.65386 6.43342 5.65386 6.04289 6.04439C5.65237 6.43491 5.65237 7.06808 6.04289 7.4586L10.5845 12.0002L6.04289 16.5418Z" fill="" />
        </svg>
      </button>

      <div class="mb-6">
        <h4 class="text-xl font-semibold text-gray-800 dark:text-white/90">Edit Personal Information</h4>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Update your details to keep your profile up-to-date.</p>
      </div>

      <!-- General Error -->
      <div v-if="generalError" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-600 dark:bg-red-500/10 dark:text-red-400">
        {{ generalError }}
      </div>

      <form @submit.prevent="saveProfile" class="space-y-4">
        <!-- Nama -->
        <div>
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Nama Lengkap</label>
          <input v-model="form.name" type="text" placeholder="Nama lengkap"
            @input="validateName" @blur="validateName"
            :class="errors.name ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
            class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
          <p v-if="errors.name" class="mt-1 text-xs text-red-500">{{ errors.name }}</p>
        </div>

        <!-- Phone -->
        <div>
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">No. Telepon</label>
          <input v-model="form.phone" type="text" placeholder="08xxxxxxxxxx" maxlength="20"
            @input="validatePhone" @blur="validatePhone"
            :class="errors.phone ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
            class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
          <p v-if="errors.phone" class="mt-1 text-xs text-red-500">{{ errors.phone }}</p>
        </div>

        <!-- Tempat & Tanggal Lahir -->
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tempat Lahir</label>
            <input v-model="form.birth_place" type="text" placeholder="Kota kelahiran"
              @input="validateBirthPlace" @blur="validateBirthPlace"
              :class="errors.birth_place ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
            <p v-if="errors.birth_place" class="mt-1 text-xs text-red-500">{{ errors.birth_place }}</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tanggal Lahir</label>
            <div class="relative">
              <flat-pickr v-model="form.birth_date" :config="flatpickrConfig" placeholder="Pilih tanggal"
                @on-change="validateBirthDate"
                :class="errors.birth_date ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
              <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
                <svg class="fill-current" width="16" height="16" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.66659 1.5415C7.0808 1.5415 7.41658 1.87729 7.41658 2.2915V2.99984H12.5833V2.2915C12.5833 1.87729 12.919 1.5415 13.3333 1.5415C13.7475 1.5415 14.0833 1.87729 14.0833 2.2915V2.99984L15.4166 2.99984C16.5212 2.99984 17.4166 3.89527 17.4166 4.99984V7.49984V15.8332C17.4166 16.9377 16.5212 17.8332 15.4166 17.8332H4.58325C3.47868 17.8332 2.58325 16.9377 2.58325 15.8332V7.49984V4.99984C2.58325 3.89527 3.47868 2.99984 4.58325 2.99984L5.91659 2.99984V2.2915C5.91659 1.87729 6.25237 1.5415 6.66659 1.5415ZM6.66659 4.49984H4.58325C4.30711 4.49984 4.08325 4.7237 4.08325 4.99984V6.74984H15.9166V4.99984C15.9166 4.7237 15.6927 4.49984 15.4166 4.49984H13.3333H6.66659ZM15.9166 8.24984H4.08325V15.8332C4.08325 16.1093 4.30711 16.3332 4.58325 16.3332H15.4166C15.6927 16.3332 15.9166 16.1093 15.9166 15.8332V8.24984Z" /></svg>
              </span>
            </div>
            <p v-if="errors.birth_date" class="mt-1 text-xs text-red-500">{{ errors.birth_date }}</p>
          </div>
        </div>

        <!-- Jenis Kelamin -->
        <div>
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Jenis Kelamin</label>
          <div class="relative">
            <select v-model="form.gender"
              :class="[errors.gender ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700', form.gender ? 'text-gray-800 dark:text-white/90' : 'text-gray-400']"
              class="h-11 w-full appearance-none rounded-lg border bg-transparent px-4 py-2.5 pr-10 text-sm shadow-theme-xs focus:outline-hidden focus:ring-3 dark:bg-gray-900">
              <option value="" disabled>Pilih</option>
              <option value="male">Laki-laki</option>
              <option value="female">Perempuan</option>
            </select>
            <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-500">
              <svg class="stroke-current" width="16" height="16" viewBox="0 0 20 20" fill="none"><path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </span>
          </div>
          <p v-if="errors.gender" class="mt-1 text-xs text-red-500">{{ errors.gender }}</p>
        </div>

        <!-- Password Baru (opsional) -->
        <div>
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Password Baru <span class="font-normal text-gray-400">(opsional)</span></label>
          <div class="relative">
            <input :type="showPassword ? 'text' : 'password'" v-model="form.password"
              placeholder="Kosongkan jika tidak ingin mengubah"
              @input="validatePassword" @blur="validatePassword"
              :class="errors.password ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
            <span @click="showPassword = !showPassword" class="absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-gray-500">
              <svg v-if="!showPassword" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
              <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
            </span>
          </div>
          <p v-if="errors.password" class="mt-1 text-xs text-red-500">{{ errors.password }}</p>
        </div>

        <!-- Konfirmasi Password -->
        <div v-if="form.password">
          <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Konfirmasi Password</label>
          <div class="relative">
            <input :type="showPasswordConfirm ? 'text' : 'password'" v-model="form.password_confirmation"
              placeholder="Ulangi password baru"
              @input="validatePasswordConfirm" @blur="validatePasswordConfirm"
              :class="errors.password_confirmation ? 'border-red-300' : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
              class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-hidden focus:ring-3 dark:bg-gray-900 dark:text-white/90" />
            <span @click="showPasswordConfirm = !showPasswordConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-gray-500">
              <svg v-if="!showPasswordConfirm" class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" /></svg>
              <svg v-else class="fill-gray-500" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" /></svg>
            </span>
          </div>
          <p v-if="errors.password_confirmation" class="mt-1 text-xs text-red-500">{{ errors.password_confirmation }}</p>
        </div>

        <!-- Actions -->
        <div class="flex justify-end gap-3 pt-2">
          <button type="button" @click="showModal = false"
            class="px-4 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
            Batal
          </button>
          <button type="submit" :disabled="loading"
            class="px-4 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition">
            {{ loading ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import axios from 'axios'
import flatPickr from 'vue-flatpickr-component'
import 'flatpickr/dist/flatpickr.css'

const showModal   = ref(false)
const loading     = ref(false)
const generalError = ref('')
const errors      = ref({})
const showPassword        = ref(false)
const showPasswordConfirm = ref(false)

const flatpickrConfig = {
  dateFormat: 'Y-m-d',
  altInput: true,
  altFormat: 'D, d F Y',
  maxDate: 'today',
}

const user = computed(() => {
  const data = localStorage.getItem('admin_user')
  return data ? JSON.parse(data) : null
})

const form = ref({
  name: '', phone: '', birth_place: '', birth_date: '', gender: '',
  password: '', password_confirmation: '',
})

const openModal = () => {
  // Isi form dengan data user saat ini
  form.value.name        = user.value?.name        || ''
  form.value.phone       = user.value?.phone       || ''
  form.value.birth_place = user.value?.birth_place || ''
  form.value.birth_date  = user.value?.birth_date  || ''
  form.value.gender      = user.value?.gender      || ''
  form.value.password    = ''
  form.value.password_confirmation = ''
  errors.value    = {}
  generalError.value = ''
  showModal.value = true
}

const saveProfile = async () => {
  validateName()
  validatePhone()
  validateBirthPlace()
  validateBirthDate()
  if (form.value.password) {
    validatePassword()
    validatePasswordConfirm()
  }
  if (Object.keys(errors.value).length > 0) return

  loading.value = true
  generalError.value = ''

  try {
    await axios.put(`/api/admin/admins/${user.value.id}`, {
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

    // Update localStorage
    const updated = {
      ...user.value,
      name:        form.value.name,
      phone:       form.value.phone,
      birth_place: form.value.birth_place,
      birth_date:  form.value.birth_date,
      gender:      form.value.gender,
    }
    localStorage.setItem('admin_user', JSON.stringify(updated))

    showModal.value = false
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors || {}
    else generalError.value = err.response?.data?.message || 'Terjadi kesalahan, coba lagi.'
  } finally {
    loading.value = false
  }
}

const validateName = () => {
  const v = form.value.name
  if (!v)                             errors.value.name = 'Nama wajib diisi.'
  else if (!/^[a-zA-Z\s]+$/.test(v)) errors.value.name = 'Hanya huruf.'
  else if (v.length > 255)           errors.value.name = 'Maks 255 karakter.'
  else delete errors.value.name
}
const validatePhone = () => {
  const v = form.value.phone
  if (!v) { delete errors.value.phone; return }
  if (!/^\d+$/.test(v))   errors.value.phone = 'Hanya angka.'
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
const validatePassword = () => {
  if (!form.value.password) { delete errors.value.password; return }
  if (form.value.password.length < 8) errors.value.password = 'Minimal 8 karakter.'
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
</script>