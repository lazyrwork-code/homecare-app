<template>
  <router-link to="/" class="lg:hidden">
    <img class="h-10 w-auto dark:hidden" src="/images/logo/logo.png" alt="Logo" />
    <img class="h-10 w-auto hidden dark:block" src="/images/logo/logo-dark.png" alt="Logo" />
  </router-link>
</template>

<script setup>
import { RouterLink } from 'vue-router'
</script>