<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
        <ComponentCard title="Caregiver">
          <CaregiverTable 
            :items="caregivers" 
            @add="handleAdd"
            @view="handleView"
            @edit="handleEdit"
            @delete="handleDelete"
            />
        </ComponentCard>
      </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from "vue";
import { useRouter } from "vue-router";
import PageBreadcrumb from "@/components/common/PageBreadcrumb.vue";
import AdminLayout from "@/components/layout/AdminLayout.vue";
import ComponentCard from "@/components/common/ComponentCard.vue";
import CaregiverTable from "@/components/tables/basic-tables/CaregiverTable.vue";
import axios from 'axios';

const currentPageTitle = ref("Caregiver");
const caregivers = ref([]);
const router = useRouter();
const handleAdd = () => router.push('/caregiver/register')

onMounted(async () => {
  try {
    const res = await axios.get('/api/caregiver/profiles');
    caregivers.value = res.data.profiles || [];
  } catch (e) {
    console.error('Failed to load caregivers', e);
  }
});
</script>
