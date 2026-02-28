<script setup>
import { useRouter } from 'vue-router'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import AddressTable from '@/components/tables/basic-tables/AddressTable.vue'

const router = useRouter()

const handleAdd = (userId) => {
  router.push({ name: 'AddressAdd', query: { user_id: userId } })
}

const handleView = (address, userId) => {
  router.push({ name: 'AddressDetail', params: { id: address.id }, query: { user_id: userId } })
}

const handleEdit = (address, userId) => {
  router.push({ name: 'AddressEdit', params: { id: address.id }, query: { user_id: userId } })
}
</script>

<template>
  <AdminLayout>
    <PageBreadcrumb pageTitle="Address" />
    <div class="space-y-5 sm:space-y-6">
      <AddressTable
        @add="handleAdd"
        @view="handleView"
        @edit="handleEdit"
      />
    </div>
  </AdminLayout>
</template>