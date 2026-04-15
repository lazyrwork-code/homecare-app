import axios from 'axios'
import router from '@/router'

const TIMEOUT = 30 * 60 * 1000 // 30 menit
// const TIMEOUT = 10 * 1000 // 10 detik coba
let timer: ReturnType<typeof setTimeout>

const resetTimer = () => {
  clearTimeout(timer)
  timer = setTimeout(async () => {
    try {
      await axios.post('/api/logout')
    } catch (e) {
      console.error('Logout error', e)
    } finally {
      const { useToastStore } = await import('@/stores/toastStore')
      const toastStore = useToastStore()
      toastStore.showToast('warning', 'Sesi Berakhir', 'Kamu otomatis keluar karena tidak aktif.')
      sessionStorage.setItem('logout_reason', 'Kamu otomatis keluar karena tidak aktif.')
      
      localStorage.removeItem('admin_user')
      setTimeout(() => router.push('/signin'), 2000) // delay biar toast sempat tampil
    }
  }, TIMEOUT)
}

const events = ['mousemove', 'keydown', 'click', 'scroll', 'touchstart']

export const startAutoLogout = () => {
  resetTimer()
  events.forEach((e) => window.addEventListener(e, resetTimer))
}

export const stopAutoLogout = () => {
  clearTimeout(timer)
  events.forEach((e) => window.removeEventListener(e, resetTimer))
}