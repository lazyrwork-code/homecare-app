<template>
  <span class="inline-flex flex-col gap-px ml-1">
    <!-- Panah atas (asc) -->
    <svg
      viewBox="0 0 10 6"
      :class="[
        'w-2 h-2 transition-colors',
        isActive && isAsc ? 'text-brand-500' : 'text-gray-300 dark:text-gray-600'
      ]"
      fill="currentColor"
    >
      <path d="M5 0L10 6H0z" />
    </svg>
    <!-- Panah bawah (desc) -->
    <svg
      viewBox="0 0 10 6"
      :class="[
        'w-2 h-2 transition-colors',
        isActive && !isAsc ? 'text-brand-500' : 'text-gray-300 dark:text-gray-600'
      ]"
      fill="currentColor"
    >
      <path d="M5 6L0 0h10z" />
    </svg>
  </span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  field:   { type: String, required: true },
  sortKey: { type: String, required: true },
  sortDir: { type: String, required: true }, // 'asc' | 'desc'
})

const isActive = computed(() => props.sortKey === props.field)
const isAsc    = computed(() => props.sortDir === 'asc')
</script>