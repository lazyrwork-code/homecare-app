<script setup>
import { useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import ServiceTable from '@/components/tables/basic-tables/ServiceTable.vue'

const router = useRouter()

const handleAdd  = () => router.push('/layanan/add')
const handleView = (s) => router.push(`/layanan/${s.id}`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Layanan"
      pageTitle="Layanan"
      currentPageTitle="Daftar Layanan"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Daftar Layanan">
        <ServiceTable
          @add="handleAdd"
          @view="handleView"
        />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>