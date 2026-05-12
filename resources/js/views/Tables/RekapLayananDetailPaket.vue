<script setup>
import { useRoute, useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import RekapLayananDetailPaketTable from '@/components/tables/basic-tables/RekapLayananDetailPaketTable.vue'

const route  = useRoute()
const router = useRouter()

const handleEdit = (item) =>
  router.push(`/layanan/rekap-layanan/${item.serviceId}/caregiver/${item.caregiverId}/edit/${item.optionId}`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb parent="Layanan" pageTitle="Rekap Layanan" currentPageTitle="Detail Paket" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Detail Paket Caregiver">
        <RekapLayananDetailPaketTable @edit="handleEdit" />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>