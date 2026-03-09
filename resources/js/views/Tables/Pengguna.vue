<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import axios from "axios";
import PageBreadcrumb from "@/components/common/PageBreadcrumb.vue";
import AdminLayout from "@/components/layout/AdminLayout.vue";
import ComponentCard from "@/components/common/ComponentCard.vue";
import UserTable from "@/components/tables/basic-tables/PenggunaTable.vue";

const router = useRouter();
const currentPageTitle = ref("User");
const users = ref([]);

onMounted(async () => {
  try {
    const res = await axios.get("/api/admin/pengguna");
    users.value = res.data.users || [];
  } catch (e) {
    console.error("Failed to load users", e);
  }
});

const handleView = (u) => {
  router.push(`/pengguna/${u.id}`);
};

const handleEdit = (u) => {
  router.push(`/pengguna/${u.id}/edit`);
};

const handleDelete = async (u) => {
  try {
    await axios.delete(`/api/admin/pengguna/${u.id}`);
    users.value = users.value.filter((x) => x.id !== u.id);
  } catch (e) {
    console.error("Failed to delete user", e);
  }
};
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="User">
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