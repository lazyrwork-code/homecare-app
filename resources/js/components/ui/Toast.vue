<template>
  <Transition
    enter-active-class="transition duration-300 ease-out"
    enter-from-class="translate-x-full opacity-0"
    enter-to-class="translate-x-0 opacity-100"
    leave-active-class="transition duration-200 ease-in"
    leave-from-class="translate-x-0 opacity-100"
    leave-to-class="translate-x-full opacity-0"
  >
    <div v-if="show" class="fixed top-5 right-5 z-99999 w-full max-w-sm">
      <Alert :variant="variant" :title="title" :message="message" />
    </div>
  </Transition>
</template>

<script setup lang="ts">
import { watch } from 'vue'
import Alert from '@/components/ui/Alert.vue'

interface ToastProps {
  show: boolean
  variant: 'success' | 'error' | 'warning' | 'info'
  title: string
  message: string
  duration?: number
}

const props = withDefaults(defineProps<ToastProps>(), {
  duration: 3000,
})

const emit = defineEmits(['close'])

watch(
  () => props.show,
  (val) => {
    if (val) {
      setTimeout(() => emit('close'), props.duration)
    }
  }
)
</script>