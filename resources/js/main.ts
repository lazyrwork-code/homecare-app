import './assets/main.css'
// Import Swiper styles
import 'swiper/css'
import 'swiper/css/navigation'
import 'swiper/css/pagination'
import 'jsvectormap/dist/jsvectormap.css'
import 'flatpickr/dist/flatpickr.css'

import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import VueApexCharts from 'vue3-apexcharts'
import axios from 'axios'

const app = createApp(App)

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

app.use(router)
app.use(VueApexCharts)

app.mount('#app')
