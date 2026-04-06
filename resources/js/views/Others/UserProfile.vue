<template>
  <admin-layout>
    <PageBreadcrumb :pageTitle="pageTitle" :currentPageTitle="currentPageTitle" />

    <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">
      <h3 class="mb-5 text-lg font-semibold text-gray-800 dark:text-white/90 lg:mb-7">Profile</h3>
      <ProfileCard />
      <PasswordCard />
    </div>
  </admin-layout>
</template>

<script setup>
import { ref } from 'vue'
import AdminLayout from '../../components/layout/AdminLayout.vue'
import PageBreadcrumb from '../../components/common/PageBreadcrumb.vue'
import ProfileCard from '../../components/profile/ProfileCard.vue'
import PasswordCard from '../../components/profile/PersonalInfoCard.vue'

const pageTitle = ref('User Profile')
const currentPageTitle = ref('User Profile')
</script>