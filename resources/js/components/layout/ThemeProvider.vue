<template>
  <slot></slot>
</template>

<script setup lang="ts">
import { ref, provide, watch, computed } from 'vue'

type Theme = 'light' | 'dark'

const savedTheme = localStorage.getItem('theme') as Theme | null
const theme = ref<Theme>(savedTheme || 'light')
const isInitialized = ref(true)

// Apply langsung sebelum render
if (theme.value === 'dark') {
  document.documentElement.classList.add('dark')
} else {
  document.documentElement.classList.remove('dark')
}

const isDarkMode = computed(() => theme.value === 'dark')

const toggleTheme = () => {
  theme.value = theme.value === 'light' ? 'dark' : 'light'
}

watch([theme, isInitialized], ([newTheme, newIsInitialized]) => {
  if (newIsInitialized) {
    localStorage.setItem('theme', newTheme)
    if (newTheme === 'dark') {
      document.documentElement.classList.add('dark')
    } else {
      document.documentElement.classList.remove('dark')
    }
  }
})

provide('theme', { isDarkMode, toggleTheme })
</script>

<script lang="ts">
import { inject } from 'vue'

export function useTheme() {
  const theme = inject('theme')
  if (!theme) {
    throw new Error('useTheme must be used within a ThemeProvider')
  }
  return theme
}
</script>
