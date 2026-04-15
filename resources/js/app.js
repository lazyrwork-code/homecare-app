import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia'
import App from './App.vue';
import router from './router';
import './assets/main.css';
import VueApexCharts from 'vue3-apexcharts'
import { setupAxiosInterceptor } from '@/utils/axiosInterceptor'

const pinia = createPinia()

setupAxiosInterceptor()

createApp(App)
    .use(router)
    .use(pinia)
    .use(VueApexCharts)
    .mount('#app');