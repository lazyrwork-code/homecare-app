<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
        <ComponentCard title="User">
          <UserTable :items="users" />
        </ComponentCard>
      </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import PageBreadcrumb from "@/components/common/PageBreadcrumb.vue";
import AdminLayout from "@/components/layout/AdminLayout.vue";
import ComponentCard from "@/components/common/ComponentCard.vue";
import UserTable from "@/components/tables/basic-tables/UserTable.vue";
import axios from 'axios';
const currentPageTitle = ref("User");
const users = ref([]);

onMounted(async () => {
  try {
    const res = await axios.get('/api/user/profiles');
    users.value = res.data.users || [];
  } catch (e) {
    console.error('Failed to load users', e);
  }
});
</script>
