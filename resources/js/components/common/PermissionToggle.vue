<template>
  <div class="flex items-center justify-between gap-3">
    <span class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ label }}</span>
    <button
      type="button"
      @click="$emit('change', !modelValue)"
      :class="[
        'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none',
        modelValue ? 'bg-brand-500' : 'bg-gray-200 dark:bg-gray-700'
      ]"
    >
      <span
        :class="[
          'pointer-events-none inline-block h-4 w-4 rounded-full bg-white shadow transform transition duration-200 ease-in-out',
          modelValue ? 'translate-x-4' : 'translate-x-0'
        ]"
      />
    </button>
  </div>
</template>

<script setup>
defineProps({
  label: String,
  modelValue: Boolean,
})

defineEmits(['change'])
</script>