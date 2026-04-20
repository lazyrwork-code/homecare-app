<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PatientTable from '@/components/tables/basic-tables/PatientTable.vue'

const router = useRouter()

const handleAdd    = () => router.push('/pasien/add')
const handleView   = (p) => router.push(`/pasien/${p.id}`)
const handleEdit   = (p) => router.push(`/pasien/${p.id}/edit`)
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb
      parent="Manajemen Profil"
      pageTitle="Manajemen Profil"
      currentPageTitle="Pasien"
    />
    <div class="space-y-5 sm:space-y-6">
      <PatientTable
        @add="handleAdd"
        @view="handleView"
        @edit="handleEdit"
      />
    </div>
  </AdminLayout>
</template>