import axios from 'axios'
import router from '@/router'

// const TIMEOUT = 10 * 1000 // 10 detik (sementara test)
const TIMEOUT = 30 * 60 * 1000 // 30 menit
let timer: ReturnType<typeof setTimeout>

const resetTimer = () => {
  clearTimeout(timer)
  timer = setTimeout(async () => {
    try {
      await axios.post('/api/logout')
    } catch (e) {
      console.error('Logout error', e)
    } finally {
      localStorage.removeItem('admin_user')
      router.push('/signin')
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