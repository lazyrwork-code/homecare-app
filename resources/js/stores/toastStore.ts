import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useToastStore = defineStore('toast', () => {
  const show    = ref(false)
  const variant = ref<'success' | 'error' | 'warning' | 'info'>('info')
  const title   = ref('')
  const message = ref('')

  const showToast = (
    v: 'success' | 'error' | 'warning' | 'info',
    t: string,
    m: string
  ) => {
    variant.value = v
    title.value   = t
    message.value = m
    show.value    = true
  }

  const close = () => { show.value = false }

  return { show, variant, title, message, showToast, close }
})