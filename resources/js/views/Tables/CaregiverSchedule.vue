<script setup>
import { useRouter } from 'vue-router'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import CaregiverScheduleTable from '@/components/tables/basic-tables/CaregiverScheduleTable.vue'

const router = useRouter()

const handleView = (item) => router.push(`/jadwal-caregiver/${item.id}`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Jadwal Caregiver"
      pageTitle="Daftar Jadwal"
      currentPageTitle="Daftar Jadwal Caregiver"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Daftar Jadwal">
        <CaregiverScheduleTable @view="handleView" />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>