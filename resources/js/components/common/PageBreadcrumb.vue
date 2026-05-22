<template>
  <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
      {{ pageTitle }}
    </h2>
    <nav>
      <ol class="flex items-center gap-1.5">
        <!-- Parent hanya tampil kalau ada -->
        <li v-if="parent">
          <router-link
            class="inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400"
            :to="parentTo || '/'"
          >
            {{ parent }}
            <svg class="stroke-current" width="17" height="16" viewBox="0 0 17 16" fill="none">
              <path d="M6.0765 12.667L10.2432 8.50033L6.0765 4.33366" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </router-link>
        </li>

        <template v-if="breadcrumbs && breadcrumbs.length">
          <li v-for="crumb in breadcrumbs" :key="crumb.label">
            <router-link
              class="inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400"
              :to="crumb.to"
            >
              {{ crumb.label }}
              <svg class="stroke-current" width="17" height="16" viewBox="0 0 17 16" fill="none">
                <path d="M6.0765 12.667L10.2432 8.50033L6.0765 4.33366" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </router-link>
          </li>
        </template>

        <li class="text-sm text-blue-500 dark:text-blue-400">
          {{ currentPageTitle }}
        </li>
      </ol>
    </nav>
  </div>
</template>

<script setup lang="ts">
interface Crumb {
  label: string
  to: string
}

interface BreadcrumbProps {
  parent?: string
  parentTo?: string
  pageTitle: string
  currentPageTitle: string
  breadcrumbs?: Crumb[]
}

defineProps<BreadcrumbProps>()
</script>