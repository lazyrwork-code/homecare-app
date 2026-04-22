<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PatientTable from '@/components/tables/basic-tables/PatientTable.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const router = useRouter()


const handleAdd    = () => router.push('/patient/add')
const handleView   = (p) => router.push(`/patient/${p.id}`)
const handleEdit   = (p) => router.push(`/patient/${p.id}/edit`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Pasien"
      pageTitle="Pasien"
      currentPageTitle="Daftar Pasien"
    />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Daftar Pasien">
        <PatientTable
        @add="handleAdd"
        @view="handleView"
        @edit="handleEdit"
        />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>