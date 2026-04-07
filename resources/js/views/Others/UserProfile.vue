<template>
  <admin-layout>
    <PageBreadcrumb :pageTitle="pageTitle" :currentPageTitle="currentPageTitle" />

    <!-- Alert global (di luar modal) -->
    <transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0 -translate-y-2"
      enter-to-class="opacity-100 translate-y-0"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100 translate-y-0"
      leave-to-class="opacity-0 -translate-y-2"
    >
      <div
        v-if="notification.show"
        :class="notification.type === 'success'
          ? 'bg-green-50 border-green-200 text-green-700 dark:bg-green-500/10 dark:border-green-500/30 dark:text-green-400'
          : 'bg-red-50 border-red-200 text-red-700 dark:bg-red-500/10 dark:border-red-500/30 dark:text-red-400'"
        class="mb-5 flex items-center gap-3 rounded-xl border px-4 py-3 text-sm"
      >
        <!-- Icon success -->
        <svg v-if="notification.type === 'success'" class="shrink-0" width="16" height="16" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"/>
        </svg>
        <!-- Icon error -->
        <svg v-else class="shrink-0" width="16" height="16" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-5.25a.75.75 0 001.5 0v-4a.75.75 0 00-1.5 0v4zm.75-7a1 1 0 100 2 1 1 0 000-2z"/>
        </svg>
        {{ notification.message }}
      </div>
    </transition>

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">
      <h3 class="mb-1 text-lg font-semibold text-gray-800 dark:text-white/90">Profil Saya</h3>
      <p class="mb-5 text-sm text-gray-500 dark:text-gray-400 lg:mb-7">Informasi Personal</p>

      <ProfileCard @notify="handleNotify" />
      <PasswordCard @notify="handleNotify" />
    </div>
  </admin-layout>
</template>

<script setup>
import { ref, reactive } from 'vue'
import AdminLayout from '../../components/layout/AdminLayout.vue'
import PageBreadcrumb from '../../components/common/PageBreadcrumb.vue'
import ProfileCard from '../../components/profile/ProfileCard.vue'
import PasswordCard from '../../components/profile/PasswordCard.vue'

const pageTitle        = ref('Profil')
const currentPageTitle = ref('Profil')

const notification = reactive({
  show:    false,
  type:    'success',
  message: '',
})

let notifTimer = null

const handleNotify = ({ type, message }) => {
  if (notifTimer) clearTimeout(notifTimer)
  notification.type    = type
  notification.message = message
  notification.show    = true
  // Auto hide setelah 4 detik
  notifTimer = setTimeout(() => { notification.show = false }, 4000)
}
</script>