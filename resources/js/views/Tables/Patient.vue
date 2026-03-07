<script setup>
import { useRouter } from "vue-router";
import PageBreadcrumb from "@/components/common/PageBreadcrumb.vue";
import AdminLayout from "@/components/layout/AdminLayout.vue";
import ComponentCard from "@/components/common/ComponentCard.vue";
import PatientTable from "@/components/tables/basic-tables/PatientTable.vue";

const router = useRouter();

const handleAdd = (userId) => {
  router.push({ path: '/patient/add', query: { user_id: userId } });
};

const handleView = (p, userId) => {
  router.push({ path: `/patient/${p.id}`, query: { user_id: userId } });
};

const handleEdit = (p, userId) => {
  router.push({ path: `/patient/${p.id}/edit`, query: { user_id: userId } });
};
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb pageTitle="Patient" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Patient">
        <PatientTable
          @add="handleAdd"
          @view="handleView"
          @edit="handleEdit"
        />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>