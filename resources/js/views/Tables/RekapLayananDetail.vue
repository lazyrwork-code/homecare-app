<script setup>
import { useRoute, useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import RekapLayananDetailTable from '@/components/tables/basic-tables/RekapLayananDetailTable.vue'

const route  = useRoute()
const router = useRouter()

const handleEdit = (item) => router.push(`/layanan/rekap-layanan/${route.params.id}/caregiver/${item.id}/edit`)
const handleViewPaket = (item) => router.push(`/layanan/rekap-layanan/${route.params.id}/caregiver/${item.id}`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb parent="Layanan" pageTitle="Rekap Layanan" currentPageTitle="Detail" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Detail Rekap Layanan">
        <RekapLayananDetailTable
          @edit="handleEdit"
          @view-paket="handleViewPaket"
        />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>