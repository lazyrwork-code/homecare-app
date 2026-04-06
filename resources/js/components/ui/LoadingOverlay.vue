<template>
  <Teleport to="body">
    <div v-if="show" class="loading-overlay">
      <div class="loading-spinner" />
      <span class="loading-label">{{ label }}</span>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
defineProps<{ show: boolean; label?: string }>()
</script>

<style scoped>
.loading-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(255, 255, 255, 0.92);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 16px;
}
.loading-spinner {
  width: 48px;
  height: 48px;
  border: 3px solid #e5e7eb;
  border-top-color: #3b82f6;
  border-radius: 50%;
  animation: spin 0.75s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.loading-label {
  font-size: 14px;
  color: #6b7280;
}
</style>