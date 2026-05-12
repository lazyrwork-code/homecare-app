<script setup>
import { useRoute, useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import RekapCaregiverDetailTable from '@/components/tables/basic-tables/RekapCaregiverDetailTable.vue'

const route  = useRoute()
const router = useRouter()

const handleEdit = (item) => {
  if (item.type === 'Layanan Paket') {
    router.push(`/layanan/rekap-layanan/${item.id}/caregiver/${route.params.id}`)
  } else {
    router.push(`/layanan/rekap-caregiver/${route.params.id}/edit/${item.id}`)
  }
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb parent="Layanan" pageTitle="Rekap Caregiver" currentPageTitle="Detail" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Detail Rekap Caregiver">
        <RekapCaregiverDetailTable @edit="handleEdit" />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>