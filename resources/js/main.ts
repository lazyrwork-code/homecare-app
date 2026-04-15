import './assets/main.css'
import 'swiper/css'
import 'swiper/css/navigation'
import 'swiper/css/pagination'
import 'jsvectormap/dist/jsvectormap.css'
import 'flatpickr/dist/flatpickr.css'

import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import VueApexCharts from 'vue3-apexcharts'
import { setupAxiosInterceptor } from '@/utils/axiosInterceptor'

const app = createApp(App)

setupAxiosInterceptor()

app.use(router)
app.use(VueApexCharts)

app.mount('#app')