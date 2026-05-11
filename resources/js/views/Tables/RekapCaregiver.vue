<script setup>
import { useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import RekapCaregiverTable from '@/components/tables/basic-tables/RekapCaregiverTable.vue'

const router = useRouter()
const handleView = (item) => router.push(`/layanan/rekap-caregiver/${item.id}`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb parent="Layanan" pageTitle="Layanan" currentPageTitle="Rekap Caregiver" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Rekap Caregiver">
        <RekapCaregiverTable @view="handleView" />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>