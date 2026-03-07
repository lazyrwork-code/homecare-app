<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import axios from "axios";
import PageBreadcrumb from "@/components/common/PageBreadcrumb.vue";
import AdminLayout from "@/components/layout/AdminLayout.vue";
import ComponentCard from "@/components/common/ComponentCard.vue";
import UserTable from "@/components/tables/basic-tables/UserTable.vue";

const router = useRouter();
const currentPageTitle = ref("Admin Management");
const users = ref([]);

onMounted(async () => {
  try {
    const res = await axios.get("/api/admin/admins");
    users.value = res.data.users || [];
    console.log('users:', users.value)
  } catch (e) {
    console.error("Failed to load admins", e);
  }
});

const handleAdd = () => router.push('/admins/add')
const handleView = (u) => router.push(`/admins/${u.id}`);
const handleEdit = (u) => router.push(`/admins/${u.id}/edit`);

const handleDelete = async (u) => {
  try {
    await axios.delete(`/api/admin/admins/${u.id}`);
    users.value = users.value.filter((x) => x.id !== u.id);
  } catch (e) {
    console.error("Failed to delete admin", e);
  }
};
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Admin Management">
        <UserTable
          :items="users"
          @view="handleView"
          @edit="handleEdit"
          @delete="handleDelete"
        />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>