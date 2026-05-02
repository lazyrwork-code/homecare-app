import axios from 'axios'
import { stopAutoLogout } from '@/utils/autoLogout'

export const setupAxiosInterceptor = () => {
  console.log('interceptor registered')
  axios.interceptors.response.use(
    response => {
      return response
    },
    async error => {
      const status = error.response?.status
      const reason = error.response?.data?.reason

      const isLogoutRequest = error.config?.url?.includes('/api/logout')
      if (isLogoutRequest) return Promise.reject(error)

        
      if (status === 401) {
        const user = localStorage.getItem('admin_user')

        if (!user) return Promise.reject(error)
        stopAutoLogout()
        localStorage.removeItem('admin_user')

        const { useToastStore } = await import('@/stores/toastStore')
        const toastStore = useToastStore()

        if (reason === 'idle_timeout') {
          // toastStore.showToast('warning', 'Sesi Berakhir', 'Kamu otomatis keluar karena tidak aktif.')
          sessionStorage.setItem('logout_reason', 'Sesi Anda telah berakhir, Silahkan masuk kembali untuk melanjutkan.')
        } else {
          // toastStore.showToast('error', 'Sesi Berakhir', 'Sesi anda telah berakhir, silakan login kembali.')
          sessionStorage.setItem('logout_reason', 'Sesi Anda telah berakhir. Silakan login kembali.')
        }

        // Delay redirect biar toast sempat tampil
        setTimeout(async () => {
          const { default: router } = await import('@/router')
          if (router.currentRoute.value.name !== 'Signin') {
            router.push('/signin')
          }
        }, 2000)
      }

      if (status === 403 && reason === 'account_inactive') {
        stopAutoLogout()
        localStorage.removeItem('admin_user')

        const { useToastStore } = await import('@/stores/toastStore')
        const toastStore = useToastStore()

        // toastStore.showToast('error', 'Akun Dinonaktifkan', 'Akun kamu telah dinonaktifkan, hubungi administrator.')
        sessionStorage.setItem('logout_reason', 'Akun kamu telah dinonaktifkan.')

        setTimeout(async () => {
          const { default: router } = await import('@/router')
          if (router.currentRoute.value.name !== 'Signin') {
            router.push('/signin')
          }
        }, 2000)
      }
      
      return Promise.reject(error)
    }
  )
}