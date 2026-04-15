<template>
  <FullScreenLayout>
    <div class="relative p-6 bg-white z-1 sm:p-0">
      <div class="relative flex flex-col justify-center w-full h-screen lg:flex-row">
        
        <!-- Panel Kiri -->
        <div class="relative items-center hidden w-full h-full lg:w-1/2 bg-gray-800 lg:grid">
          <div class="flex items-center justify-center z-1">
            <CommonGridShape />
            <div class="flex flex-col items-center max-w-xs">
              <router-link to="/" class="block mb-4">
                <img width="200" height="40" src="/images/logo/logo.png" alt="Logo" />
              </router-link>
              <p class="text-center text-white/70 text-sm leading-relaxed">
                Platform manajemen homecare terintegrasi untuk memudahkan pengelolaan caregiver, pasien, dan layanan kesehatan di rumah.
              </p>
            </div>
          </div>
        </div>

        <!-- Panel Kanan -->
        <div class="flex flex-col flex-1 w-full lg:w-1/2 bg-white">
          <div class="flex flex-col justify-center flex-1 w-full max-w-md mx-auto">
            <div>
              <div class="mb-5 sm:mb-8">
                <h1 class="mb-2 font-semibold text-gray-800 text-title-sm sm:text-title-md">
                   Masuk
                </h1>
                <p class="text-sm text-gray-500">
                  Silahkan masuk menggunakan username dan kata sandi untuk mengakses Homecare-Go.
                </p>
              </div>

              <!-- Alert Error -->
              <div
                v-if="authError"
                class="mb-5 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
              >
                <svg class="shrink-0" width="16" height="16" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-5.25a.75.75 0 001.5 0v-4a.75.75 0 00-1.5 0v4zm.75-7a1 1 0 100 2 1 1 0 000-2z" />
                </svg>
                {{ authError }}
              </div>

              <form @submit.prevent="handleLogin">
                <div class="space-y-5">

                  <!-- Username -->
                  <div>
                    <label for="username" class="mb-1.5 block text-sm font-medium text-gray-700">
                      Username<span class="text-error-500">*</span>
                    </label>
                    <input
                      v-model="username"
                      type="text"
                      id="username"
                      placeholder="Enter your username"
                      class="h-11 w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10"
                    />
                  </div>

                  <!-- Password -->
                  <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">
                      Kata Sandi<span class="text-error-500">*</span>
                    </label>
                    <div class="relative">
                      <input
                        v-model="password"
                        :type="showPassword ? 'text' : 'password'"
                        id="password"
                        placeholder="Enter your password"
                        class="h-11 w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-4 pr-11 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10"
                      />
                      <span
                        @click="togglePasswordVisibility"
                        class="absolute z-30 text-gray-500 -translate-y-1/2 cursor-pointer right-4 top-1/2"
                      >
                        <svg v-if="!showPassword" class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M10.0002 13.8619C7.23361 13.8619 4.86803 12.1372 3.92328 9.70241C4.86804 7.26761 7.23361 5.54297 10.0002 5.54297C12.7667 5.54297 15.1323 7.26762 16.0771 9.70243C15.1323 12.1372 12.7667 13.8619 10.0002 13.8619ZM10.0002 4.04297C6.48191 4.04297 3.49489 6.30917 2.4155 9.4593C2.3615 9.61687 2.3615 9.78794 2.41549 9.94552C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C13.5184 15.3619 16.5055 13.0957 17.5849 9.94555C17.6389 9.78797 17.6389 9.6169 17.5849 9.45932C16.5055 6.30919 13.5184 4.04297 10.0002 4.04297ZM9.99151 7.84413C8.96527 7.84413 8.13333 8.67606 8.13333 9.70231C8.13333 10.7286 8.96527 11.5605 9.99151 11.5605H10.0064C11.0326 11.5605 11.8646 10.7286 11.8646 9.70231C11.8646 8.67606 11.0326 7.84413 10.0064 7.84413H9.99151Z" fill="#98A2B3"/>
                        </svg>
                        <svg v-else class="fill-current" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M4.63803 3.57709C4.34513 3.2842 3.87026 3.2842 3.57737 3.57709C3.28447 3.86999 3.28447 4.34486 3.57737 4.63775L4.85323 5.91362C3.74609 6.84199 2.89363 8.06395 2.4155 9.45936C2.3615 9.61694 2.3615 9.78801 2.41549 9.94558C3.49488 13.0957 6.48191 15.3619 10.0002 15.3619C11.255 15.3619 12.4422 15.0737 13.4994 14.5598L15.3625 16.4229C15.6554 16.7158 16.1302 16.7158 16.4231 16.4229C16.716 16.13 16.716 15.6551 16.4231 15.3622L4.63803 3.57709ZM12.3608 13.4212L10.4475 11.5079C10.3061 11.5423 10.1584 11.5606 10.0064 11.5606H9.99151C8.96527 11.5606 8.13333 10.7286 8.13333 9.70237C8.13333 9.5461 8.15262 9.39434 8.18895 9.24933L5.91885 6.97923C5.03505 7.69015 4.34057 8.62704 3.92328 9.70247C4.86803 12.1373 7.23361 13.8619 10.0002 13.8619C10.8326 13.8619 11.6287 13.7058 12.3608 13.4212ZM16.0771 9.70249C15.7843 10.4569 15.3552 11.1432 14.8199 11.7311L15.8813 12.7925C16.6329 11.9813 17.2187 11.0143 17.5849 9.94561C17.6389 9.78803 17.6389 9.61696 17.5849 9.45938C16.5055 6.30925 13.5184 4.04303 10.0002 4.04303C9.13525 4.04303 8.30244 4.17999 7.52218 4.43338L8.75139 5.66259C9.1556 5.58413 9.57311 5.54303 10.0002 5.54303C12.7667 5.54303 15.1323 7.26768 16.0771 9.70249Z" fill="#98A2B3"/>
                        </svg>
                      </span>
                    </div>
                  </div>

                  <!-- Button -->
                  <div>
                    <button
                      type="submit"
                      class="flex items-center justify-center w-full px-4 py-3 text-sm font-medium text-white transition rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600 disabled:opacity-60"
                      :disabled="isLoading"
                    >
                      {{ isLoading ? 'Loading...' : 'Masuk' }}
                    </button>
                  </div>

                </div>
              </form>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- Toast -->
    <Toast
      :show="toast.show"
      :variant="toast.variant"
      :title="toast.title"
      :message="toast.message"
      @close="toast.show = false"
    />

  </FullScreenLayout>
  <LoadingOverlay :show="showOverlay" label="Masuk..." />
</template>

<script setup lang="ts">
import { ref, reactive, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import CommonGridShape from '@/components/common/CommonGridShape.vue'
import FullScreenLayout from '@/components/layout/FullScreenLayout.vue'
import Toast from '@/components/ui/Toast.vue'
import LoadingOverlay from '@/components/ui/LoadingOverlay.vue'
import { startAutoLogout } from '@/utils/autoLogout'
import { useMenuStore } from '@/stores/menuStore'

const menuStore = useMenuStore()
const router = useRouter()

const username     = ref('')
const password     = ref('')
const showPassword = ref(false)
const authError    = ref('')
const isLoading    = ref(false)
const showOverlay = ref(false)

// Force light mode di halaman login
onMounted(() => {
  document.documentElement.classList.remove('dark')
  const reason = sessionStorage.getItem('logout_reason')
  if (reason) {
    authError.value = reason
    sessionStorage.removeItem('logout_reason')
  }
})

onUnmounted(() => {
  const savedTheme = localStorage.getItem('theme')
  if (savedTheme === 'dark') {
    document.documentElement.classList.add('dark')
  }
})

const toast = reactive({
  show:    false,
  variant: 'success' as 'success' | 'error' | 'warning' | 'info',
  title:   '',
  message: '',
})

const showToast = (variant: 'success' | 'error', title: string, message: string) => {
  toast.variant = variant
  toast.title   = title
  toast.message = message
  toast.show    = true
}

const togglePasswordVisibility = () => {
  showPassword.value = !showPassword.value
}

const handleLogin = async () => {
  isLoading.value = true
  authError.value = ''
  toast.show      = false

  try {
    const response = await axios.post('/api/login', {
      username: username.value,
      password: password.value,
    })

    if (response.data.success) {
      localStorage.setItem('admin_user', JSON.stringify(response.data.user))
      menuStore.invalidate()
      startAutoLogout()
      showToast('success', 'Berhasil Masuk', 'Selamat datang kembali!')
      showOverlay.value = true
      setTimeout(() => router.push('/dashboard'), 1500)
    }
  } catch (error: any) {
    const message   = error.response?.data?.message || 'Terjadi kesalahan, coba lagi'
    authError.value = message
    showToast('error', 'Login Gagal', message)
  } finally {
    isLoading.value = false
  }
}
</script>