<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="currentPageTitle" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="Layanan">
        <ServiceTable
          :items="services"
          @add="handleAdd"
          @view="handleView"
        />
      </ComponentCard>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import axios from 'axios'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'
import ServiceTable from '@/components/tables/basic-tables/ServiceTable.vue'

const currentPageTitle = ref('Layanan')
const services = ref([])
const router = useRouter()

const handleAdd  = () => router.push('/layanan/add')
const handleView = (s) => router.push(`/layanan/${s.id}`)

onMounted(async () => {
  try {
    const res = await axios.get('/admin/layanan')
    services.value = res.data.data || []
  } catch (e) {
    console.error('Failed to load services', e)
  }
})
</script>