<template>
  <div class="space-y-4">

    <!-- Drop Zone -->
    <div 
    v-if="!uploading && !props.readonly"
      @dragover.prevent="isDragging = true"
      @dragleave.prevent="isDragging = false"
      @drop.prevent="handleDrop"
      @click="triggerFileInput"
      :class="[
        'relative flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-6 py-8 text-center cursor-pointer transition',
        isDragging
          ? 'border-brand-400 bg-brand-50 dark:border-brand-500 dark:bg-brand-500/10'
          : 'border-gray-300 hover:border-brand-400 hover:bg-gray-50 dark:border-gray-700 dark:hover:border-brand-500 dark:hover:bg-white/[0.03]'
      ]"
    >
      <div class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
        </svg>
      </div>
      <div>
        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
          Drag & drop file ke sini
        </p>
        <p class="text-xs text-gray-400 mt-0.5">atau klik untuk pilih file</p>
      </div>
      <p class="text-xs text-gray-400">PDF, DOC, DOCX, JPG, PNG — Maks 10MB</p>
      <input
        ref="fileInput"
        type="file"
        accept=".pdf,.doc,.docx,image/jpg,image/jpeg,image/png"
        class="hidden"
        @change="handleFileChange"
      />
    </div>

    <!-- Uploading State -->
    <div v-if="uploading" class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-800">
      <svg class="animate-spin h-5 w-5 text-brand-500 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
      </svg>
      <div class="flex-1 min-w-0">
        <p class="text-sm text-gray-700 dark:text-gray-300 truncate">{{ uploadingFileName }}</p>
        <p class="text-xs text-gray-400 mt-0.5">Mengupload...</p>
      </div>
    </div>

    <!-- Form Metadata (muncul setelah file dipilih, sebelum upload) -->
    <div v-if="pendingFile && !uploading && !props.readonly" class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-4 space-y-3 dark:border-brand-700 dark:bg-brand-500/10">
      <p class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate">
        📄 {{ pendingFile.name }}
        <span class="text-xs text-gray-400 font-normal ml-1">({{ formatSize(pendingFile.size) }})</span>
      </p>

      <!-- Nama Dokumen -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Nama Dokumen <span class="text-gray-400 font-normal">(opsional)</span></label>
        <input
          v-model="meta.name"
          type="text"
          placeholder="Contoh: Sertifikat Pelatihan 2024"
          class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
        />
      </div>

      <!-- Tipe Dokumen -->
      <div>
        <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-400">Tipe Dokumen <span class="text-gray-400 font-normal">(opsional)</span></label>
        <div class="relative">
          <select
            v-model="meta.type"
            class="h-10 w-full appearance-none rounded-lg border border-gray-300 bg-white px-3 py-2 pr-8 text-sm text-gray-800 focus:border-brand-300 focus:outline-none focus:ring-2 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
          >
            <option value="">Pilih tipe</option>
            <option value="STR">STR</option>
            <option value="SIP">SIP</option>
            <option value="Sertifikat">Sertifikat</option>
            <option value="Ijazah">Ijazah</option>
            <option value="Lainnya">Lainnya</option>
          </select>
          <span class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
            <svg class="stroke-current" width="14" height="14" viewBox="0 0 20 20" fill="none">
              <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </span>
        </div>
      </div>

      <!-- Error -->
      <p v-if="uploadError" class="text-xs text-error-500">{{ uploadError }}</p>

      <!-- Tombol -->
      <div class="flex gap-2 pt-1">
        <button
          v-if="!props.readonly"
          type="button"
          @click="cancelPending"
          class="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition"
        >
          Batal
        </button>
        <button
          type="button"
          @click="uploadFile"
          class="flex-1 rounded-lg bg-brand-500 px-3 py-2 text-xs font-medium text-white hover:bg-brand-600 transition"
        >
          Upload
        </button>
      </div>
    </div>

    <!-- List Dokumen -->
    <div v-if="documents.length > 0" class="space-y-2">
      <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">
        Dokumen ({{ documents.length }})
      </p>
      <div
        v-for="doc in documents"
        :key="doc.id"
        class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-white/[0.03]"
      >
        <!-- Icon -->
        <div class="shrink-0 flex h-9 w-9 items-center justify-center rounded-lg" :class="iconBg(doc.mime_type)">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" :class="iconColor(doc.mime_type)" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
        </div>

        <!-- Info -->
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-gray-800 dark:text-white/90 truncate">
            {{ doc.name || doc.original_name }}
          </p>
          <div class="flex items-center gap-2 mt-0.5">
            <span v-if="doc.type" class="text-xs text-brand-500 font-medium">{{ doc.type }}</span>
            <span class="text-xs text-gray-400">{{ formatSize(doc.file_size) }}</span>
          </div>
        </div>

        <!-- Aksi -->
        <div class="flex items-center gap-1.5 shrink-0">
          <!-- <a
            :href="doc.url"
            target="_blank"
            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-blue-50 text-blue-500 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 transition"
            title="Lihat"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
            </svg>
          </a> -->
          <button
            type="button"
            @click="deleteDocument(doc)"
            :disabled="deletingId === doc.id"
            class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-red-50 text-red-500 hover:bg-red-100 disabled:opacity-50 dark:bg-red-500/10 dark:text-red-400 transition"
            title="Hapus"
          >
            <svg v-if="deletingId === doc.id" class="animate-spin h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Empty state -->
    <div v-else-if="!pendingFile && !uploading" class="text-center py-2">
      <p class="text-xs text-gray-400">Belum ada dokumen.</p>
    </div>

  </div>
</template>

<script setup>
import { ref } from 'vue'
import axios from 'axios'

const props = defineProps({
  caregiverId: {
    type: Number,
    required: true,
  },
  initialDocuments: {
    type: Array,
    default: () => [],
  },
  readonly: {
    type: Boolean,
    default: false,
  },
  offlineMode: {
    type: Boolean, default: false 
  },
})

const emit = defineEmits(['uploaded', 'deleted', 'queued'])

// State
const documents      = ref([...props.initialDocuments])
const fileInput      = ref(null)
const isDragging     = ref(false)
const uploading      = ref(false)
const uploadingFileName = ref('')
const uploadError    = ref('')
const deletingId     = ref(null)
const pendingFile    = ref(null)
const meta           = ref({ name: '', type: '' })

// Trigger input file
const triggerFileInput = () => fileInput.value?.click()

// Handle drop
const handleDrop = (e) => {
  isDragging.value = false
  const file = e.dataTransfer.files[0]
  if (file) setPendingFile(file)
}

// Handle input change
const handleFileChange = (e) => {
  const file = e.target.files[0]
  if (file) setPendingFile(file)
  // reset input supaya bisa pilih file yang sama lagi
  e.target.value = ''
}

const setPendingFile = (file) => {
  uploadError.value = ''
  // Validasi client side
  const allowed = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'image/jpeg', 'image/png']
  if (!allowed.includes(file.type)) {
    uploadError.value = 'Format tidak didukung. Gunakan PDF, DOC, DOCX, JPG, atau PNG.'
    return
  }
  if (file.size > 10 * 1024 * 1024) {
    uploadError.value = 'Ukuran file maksimal 10MB.'
    return
  }
  pendingFile.value = file
  meta.value = { name: '', type: '' }
}

const cancelPending = () => {
  pendingFile.value = null
  uploadError.value = ''
  meta.value = { name: '', type: '' }
}

const uploadFile = async () => {
  if (!pendingFile.value) return

  // Jika offline mode, simpan ke queue saja (tidak upload dulu)
  if (props.offlineMode) {
    const queued = {
      _tempId: Date.now(),
      file: pendingFile.value,
      name: meta.value.name,
      type: meta.value.type,
      original_name: pendingFile.value.name,
      file_size: pendingFile.value.size,
      mime_type: pendingFile.value.type,
    }
    documents.value.push(queued)
    emit('queued', queued)
    pendingFile.value = null
    meta.value = { name: '', type: '' }
    return
  }

  // Mode normal (sudah ada caregiverId)
  uploading.value = true
  uploadingFileName.value = pendingFile.value.name
  uploadError.value = ''

  const formData = new FormData()
  formData.append('file', pendingFile.value)
  if (meta.value.name) formData.append('name', meta.value.name)
  if (meta.value.type) formData.append('type', meta.value.type)

  try {
    const res = await axios.post(`/admin/caregivers/${props.caregiverId}/documents`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    const doc = res.data.data
    documents.value.push(doc)
    pendingFile.value = null
    meta.value = { name: '', type: '' }
    emit('uploaded', doc)
  } catch (err) {
    uploadError.value = err.response?.data?.message || 'Gagal mengupload dokumen, coba lagi.'
  } finally {
    uploading.value = false
  }
}

// Hapus dokumen
const deleteDocument = async (doc) => {
  // Jika masih di queue (belum punya id dari server)
  if (doc._tempId) {
    documents.value = documents.value.filter((d) => d._tempId !== doc._tempId)
    emit('deleted', doc)
    return
  }

  deletingId.value = doc.id
  try {
    await axios.delete(`/admin/caregivers/${props.caregiverId}/documents/${doc.id}`)
    documents.value = documents.value.filter((d) => d.id !== doc.id)
    emit('deleted', doc)
  } catch (err) {
    console.error('Gagal menghapus dokumen', err)
  } finally {
    deletingId.value = null
  }
}

// Helpers
const formatSize = (bytes) => {
  if (!bytes) return '-'
  if (bytes < 1024) return bytes + ' B'
  if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB'
  return (bytes / (1024 * 1024)).toFixed(1) + ' MB'
}

const iconBg = (mime) => {
  if (!mime) return 'bg-gray-100 dark:bg-gray-800'
  if (mime.includes('pdf')) return 'bg-red-50 dark:bg-red-500/10'
  if (mime.includes('image')) return 'bg-blue-50 dark:bg-blue-500/10'
  return 'bg-yellow-50 dark:bg-yellow-500/10'
}

const iconColor = (mime) => {
  if (!mime) return 'text-gray-400'
  if (mime.includes('pdf')) return 'text-red-500'
  if (mime.includes('image')) return 'text-blue-500'
  return 'text-yellow-500'
}
</script>