<template>
  <ThemeProvider>
    <SidebarProvider>
      <RouterView />
    </SidebarProvider>
  </ThemeProvider>

  <Toast
    :show="toastStore.show"
    :variant="toastStore.variant"
    :title="toastStore.title"
    :message="toastStore.message"
    @close="toastStore.close"
  />
</template>

<script setup lang="ts">
import ThemeProvider from './components/layout/ThemeProvider.vue'
import SidebarProvider from './components/layout/SidebarProvider.vue'
import Toast from '@/components/ui/Toast.vue'
import { useToastStore } from '@/stores/toastStore'

const toastStore = useToastStore()
</script>