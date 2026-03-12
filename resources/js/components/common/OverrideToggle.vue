<template>
  <div class="flex items-center gap-2">
    <!-- Label state -->
    <span :class="[
      'text-xs font-medium w-16 text-right',
      value === 'allowed' ? 'text-success-600 dark:text-success-400' :
      value === 'blocked' ? 'text-error-600 dark:text-error-400' :
      'text-gray-400'
    ]">
      {{ value === 'allowed' ? 'Diizinkan' : value === 'blocked' ? 'Diblokir' : 'Default' }}
    </span>

    <!-- Toggle -->
    <button
      type="button"
      @click="handleClick"
      :class="[
        'relative inline-flex h-6 w-11 items-center rounded-full transition-colors duration-200 focus:outline-none',
        value === 'allowed' ? 'bg-success-500' :
        value === 'blocked' ? 'bg-error-500' :
        'bg-gray-300 dark:bg-gray-600'
      ]"
      :title="value === 'allowed' ? 'Klik untuk blokir' : value === 'blocked' ? 'Klik untuk default' : 'Klik untuk izinkan'"
    >
      <!-- Knob -->
      <span :class="[
        'inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform duration-200',
        value === 'allowed' ? 'translate-x-6' :
        value === 'blocked' ? 'translate-x-1' :
        'translate-x-3'
      ]" />
    </button>

    <!-- Reset ke default -->
    <button
      v-if="value !== 'default'"
      @click="$emit('change', 'default')"
      class="text-gray-300 hover:text-gray-500 dark:hover:text-gray-300 transition"
      title="Reset ke default"
    >
      <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
      </svg>
    </button>
    <div v-else class="w-3.5" />
  </div>
</template>

<script setup>
const props = defineProps({
  value: {
    type: String,
    default: 'default', // 'default' | 'allowed' | 'blocked'
  },
})

const emit = defineEmits(['change'])

// Cycle: default → allowed → blocked → default
const handleClick = () => {
  if (props.value === 'default') emit('change', 'allowed')
  else if (props.value === 'allowed') emit('change', 'blocked')
  else emit('change', 'default')
}
</script>