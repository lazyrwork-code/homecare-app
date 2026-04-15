<template>
  <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-t border-gray-100 dark:border-gray-800">
    
    <!-- Info range -->
    <p class="text-xs text-gray-500 dark:text-gray-400">
      Menampilkan <span class="font-medium text-gray-700 dark:text-gray-300">{{ rangeStart }}–{{ rangeEnd }}</span>
      dari <span class="font-medium text-gray-700 dark:text-gray-300">{{ total }}</span> data
    </p>

    <div class="flex items-center gap-3">
      
      <!-- Per page -->
      <!-- <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
        <span>Tampilkan</span>
        <select
          :value="perPage"
          @change="$emit('update:perPage', +$event.target.value)"
          class="h-8 rounded-md border border-gray-300 bg-transparent px-2 text-xs text-gray-700 focus:outline-none focus:border-brand-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
        >
          <option :value="5">5</option>
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>
        <span>baris</span>
      </div> -->

      <!-- Tombol halaman -->
      <div class="flex items-center gap-1">
        
        <!-- Pertama -->
        <button
          @click="$emit('go', 1)"
          :disabled="currentPage === 1"
          class="pag-btn"
          title="Halaman pertama"
        >«</button>

        <!-- Sebelumnya -->
        <button
          @click="$emit('go', currentPage - 1)"
          :disabled="currentPage === 1"
          class="pag-btn"
          title="Sebelumnya"
        >‹</button>

        <!-- Nomor halaman -->
        <template v-for="page in visiblePages" :key="page">
          <span
            v-if="page === '...'"
            class="flex h-8 w-8 items-center justify-center text-gray-400 text-xs select-none"
          >…</span>
          <button
            v-else
            @click="$emit('go', page)"
            :class="[
              'flex h-8 w-8 items-center justify-center rounded-md border text-xs transition',
              currentPage === page
                ? 'border-brand-500 bg-brand-500 text-white'
                : 'border-gray-300 text-gray-500 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800'
            ]"
          >{{ page }}</button>
        </template>

        <!-- Berikutnya -->
        <button
          @click="$emit('go', currentPage + 1)"
          :disabled="currentPage === totalPages"
          class="pag-btn"
          title="Berikutnya"
        >›</button>

        <!-- Terakhir -->
        <button
          @click="$emit('go', totalPages)"
          :disabled="currentPage === totalPages"
          class="pag-btn"
          title="Halaman terakhir"
        >»</button>

      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  currentPage:  { type: Number, required: true },
  perPage:      { type: Number, required: true },
  totalPages:   { type: Number, required: true },
  rangeStart:   { type: Number, required: true },
  rangeEnd:     { type: Number, required: true },
  total:        { type: Number, required: true },
  visiblePages: { type: Array,  required: true },
})

defineEmits(['go', 'update:perPage'])
</script>

<style scoped>
@reference "tailwindcss";

.pag-btn {
  @apply flex h-8 w-8 items-center justify-center rounded-md border border-gray-300
         text-gray-500 text-xs transition
         hover:bg-gray-50
         disabled:opacity-40 disabled:cursor-not-allowed
         dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800;
}
</style>