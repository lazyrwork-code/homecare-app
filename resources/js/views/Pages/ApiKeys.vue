<template>
  <AdminLayout>
    <PageBreadcrumb :pageTitle="'API Key Management'" />
    <div class="space-y-5 sm:space-y-6">
      <ComponentCard title="API Key Management">

        <!-- Toolbar -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
          <p class="text-sm text-gray-500 dark:text-gray-400">
            Key disimpan dalam bentuk hash. Plain key hanya bisa di-copy saat pertama kali di-generate atau di-regenerate.
          </p>
          <button
            @click="openAdd"
            class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2 text-sm font-medium text-white hover:bg-brand-600 transition"
          >
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            Generate API Key
          </button>
        </div>

        <!-- Table -->
        <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
          <div class="max-w-full overflow-x-auto">
            <table class="min-w-full">
              <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700">
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Nama</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">API Key</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Status</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Terakhir Digunakan</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Dibuat</p>
                  </th>
                  <th class="px-5 py-3 text-left">
                    <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">Aksi</p>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100 dark:divide-gray-800">

                <!-- Loading -->
                <tr v-if="tableLoading">
                  <td colspan="6" class="px-5 py-10 text-center">
                    <div class="flex items-center justify-center">
                      <svg class="animate-spin h-6 w-6 text-brand-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                      </svg>
                    </div>
                  </td>
                </tr>

                <!-- Data -->
                <tr v-else v-for="item in items" :key="item.id" class="border-t border-gray-100 dark:border-gray-800">
                  <td class="px-5 py-4">
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ item.name }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <code class="text-sm font-mono text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">
                      {{ item.prefix }}••••••••••••••••
                    </code>
                  </td>
                  <td class="px-5 py-4">
                    <span
                      :class="item.is_active
                        ? 'bg-success-50 text-success-600 dark:bg-success-500/10 dark:text-success-400'
                        : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400'"
                      class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium"
                    >
                      <span :class="item.is_active ? 'bg-success-500' : 'bg-gray-400'" class="h-1.5 w-1.5 rounded-full" />
                      {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                      {{ item.last_used_at ? formatDate(item.last_used_at) : 'Belum pernah' }}
                    </p>
                  </td>
                  <td class="px-5 py-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ formatDate(item.created_at) }}</p>
                  </td>
                  <td class="px-5 py-4">
                    <div class="flex items-center gap-2">
                      <!-- Regenerate -->
                      <button
                        @click="openRegenerate(item)"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 dark:bg-blue-500/10 dark:text-blue-400 transition"
                        title="Regenerate"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                      </button>
                      <!-- Toggle aktif/nonaktif -->
                      <button
                        @click="openToggle(item)"
                        :class="item.is_active
                          ? 'bg-yellow-50 text-yellow-600 hover:bg-yellow-100 dark:bg-yellow-500/10 dark:text-yellow-400'
                          : 'bg-success-50 text-success-600 hover:bg-success-100 dark:bg-success-500/10 dark:text-success-400'"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg transition"
                        :title="item.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                      >
                        <svg v-if="item.is_active" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                      </button>
                      <!-- Hapus -->
                      <button
                        @click="openDelete(item)"
                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 transition"
                        title="Hapus"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                      </button>
                    </div>
                  </td>
                </tr>

                <!-- Empty -->
                <tr v-if="!tableLoading && items.length === 0">
                  <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-400">
                    Belum ada API key. Klik "Generate API Key" untuk membuat yang pertama.
                  </td>
                </tr>

              </tbody>
            </table>
          </div>
        </div>

      </ComponentCard>
    </div>

    <!-- ── Modal Generate ───────────────────────────────────────────── -->
    <Teleport to="body">
      <div v-if="addModal.show" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeAddModal" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Step 1: isi nama -->
          <template v-if="!addModal.plainKey">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90 mb-5">Generate API Key Baru</h3>
            <form @submit.prevent="submitGenerate" class="space-y-4">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                  Nama Key <span class="text-red-500">*</span>
                </label>
                <input
                  v-model="addForm.name"
                  type="text"
                  placeholder="Contoh: Mobile App Production"
                  autofocus
                  :class="addErrors.name
                    ? 'border-error-300 focus:border-error-300 focus:ring-error-500/10 dark:border-error-700'
                    : 'border-gray-300 focus:border-brand-300 focus:ring-brand-500/10 dark:border-gray-700'"
                  class="h-11 w-full rounded-lg border bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:outline-none focus:ring-3 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                />
                <p v-if="addErrors.name" class="mt-1.5 text-xs text-error-500">
                  {{ addErrors.name[0] ?? addErrors.name }}
                </p>
              </div>
              <div v-if="addModal.error" class="rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
                {{ addModal.error }}
              </div>
              <div class="flex justify-end gap-3 pt-2">
                <button type="button" @click="closeAddModal" :disabled="addModal.loading"
                  class="px-5 py-2.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
                  Batal
                </button>
                <button type="submit" :disabled="addModal.loading"
                  class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 disabled:opacity-50 transition">
                  {{ addModal.loading ? 'Generating...' : 'Generate' }}
                </button>
              </div>
            </form>
          </template>

          <!-- Step 2: tampil plain key SEKALI -->
          <template v-else>
            <div class="flex items-center justify-center mb-4">
              <div class="flex h-14 w-14 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/10">
                <svg class="h-7 w-7 text-success-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
              </div>
            </div>
            <h3 class="text-center text-lg font-semibold text-gray-800 dark:text-white/90">API Key Berhasil Dibuat!</h3>
            <p class="mt-1 text-center text-sm text-gray-500 dark:text-gray-400">
              Salin key ini sekarang. Key <span class="font-semibold text-error-500">tidak akan ditampilkan lagi</span> setelah modal ini ditutup.
            </p>
            <div class="mt-5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-4">
              <div class="flex items-center justify-between gap-3">
                <code class="text-sm font-mono text-gray-700 dark:text-gray-300 break-all select-all leading-relaxed">
                  {{ addModal.plainKey }}
                </code>
                <button @click="copyKey(addModal.plainKey)"
                  class="flex-shrink-0 inline-flex items-center gap-1.5 rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                  <svg v-if="!copied" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-success-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                  {{ copied ? 'Tersalin!' : 'Copy' }}
                </button>
              </div>
            </div>
            <div class="mt-6 flex justify-end">
              <button @click="closeAddModal"
                class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 transition">
                Selesai
              </button>
            </div>
          </template>

        </div>
      </div>
    </Teleport>

    <!-- ── Modal Regenerate ─────────────────────────────────────────── -->
    <Teleport to="body">
      <div v-if="regenerateModal.show" class="fixed inset-0 z-50 flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeRegenerateModal" />
        <div class="relative z-10 mx-4 w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">

          <!-- Step 1: konfirmasi -->
          <template v-if="!regenerateModal.plainKey">
            <div class="flex items-center justify-center mb-4">
              <div class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 dark:bg-blue-500/10">
                <svg class="h-7 w-7 text-blue-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
              </div>
            </div>
            <div class="text-center">
              <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Regenerate API Key</h3>
              <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                Key lama untuk <span class="font-semibold text-gray-700 dark:text-gray-300">{{ regenerateModal.item?.name }}</span> akan diganti dengan key baru.
                Aplikasi yang pakai key lama akan langsung <span class="font-semibold text-error-500">gagal autentikasi</span>.
              </p>
            </div>
            <div v-if="regenerateModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
              {{ regenerateModal.error }}
            </div>
            <div class="mt-6 flex gap-3">
              <button @click="closeRegenerateModal" :disabled="regenerateModal.loading"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
                Batal
              </button>
              <button @click="confirmRegenerate" :disabled="regenerateModal.loading"
                class="flex-1 rounded-lg bg-blue-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-600 disabled:opacity-50 transition">
                <span v-if="regenerateModal.loading" class="flex items-center justify-center gap-2">
                  <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                  </svg>
                  Memproses...
                </span>
                <span v-else>Ya, Regenerate</span>
              </button>
            </div>
          </template>

          <!-- Step 2: tampil plain key baru -->
          <template v-else>
            <div class="flex items-center justify-center mb-4">
              <div class="flex h-14 w-14 items-center justify-center rounded-full bg-success-50 dark:bg-success-500/10">
                <svg class="h-7 w-7 text-success-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
              </div>
            </div>
            <h3 class="text-center text-lg font-semibold text-gray-800 dark:text-white/90">Key Baru Berhasil Dibuat!</h3>
            <p class="mt-1 text-center text-sm text-gray-500 dark:text-gray-400">
              Salin key ini sekarang. Key <span class="font-semibold text-error-500">tidak akan ditampilkan lagi</span> setelah modal ini ditutup.
            </p>
            <div class="mt-5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-4">
              <div class="flex items-center justify-between gap-3">
                <code class="text-sm font-mono text-gray-700 dark:text-gray-300 break-all select-all leading-relaxed">
                  {{ regenerateModal.plainKey }}
                </code>
                <button @click="copyKey(regenerateModal.plainKey)"
                  class="flex-shrink-0 inline-flex items-center gap-1.5 rounded-lg border border-gray-300 dark:border-gray-600 px-3 py-1.5 text-xs font-medium text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                  <svg v-if="!copied" xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                  </svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-success-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                  </svg>
                  {{ copied ? 'Tersalin!' : 'Copy' }}
                </button>
              </div>
            </div>
            <div class="mt-6 flex justify-end">
              <button @click="closeRegenerateModal"
                class="px-5 py-2.5 text-sm rounded-lg bg-brand-500 text-white hover:bg-brand-600 transition">
                Selesai
              </button>
            </div>
          </template>

        </div>
      </div>
    </Teleport>

    <!-- ── Modal Toggle ─────────────────────────────────────────────── -->
    <Teleport to="body">
      <div v-if="toggleModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeToggleModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div :class="toggleModal.item?.is_active ? 'bg-yellow-50 dark:bg-yellow-500/10' : 'bg-success-50 dark:bg-success-500/10'"
              class="flex h-14 w-14 items-center justify-center rounded-full">
              <svg :class="toggleModal.item?.is_active ? 'text-yellow-500' : 'text-success-500'"
                class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path v-if="toggleModal.item?.is_active" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
              {{ toggleModal.item?.is_active ? 'Nonaktifkan' : 'Aktifkan' }} API Key
            </h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              API key <span class="font-semibold text-gray-700 dark:text-gray-300">{{ toggleModal.item?.name }}</span>
              akan {{ toggleModal.item?.is_active ? 'dinonaktifkan dan tidak bisa digunakan' : 'diaktifkan kembali' }}.
            </p>
          </div>
          <div v-if="toggleModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ toggleModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button @click="closeToggleModal" :disabled="toggleModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button @click="confirmToggle" :disabled="toggleModal.loading"
              :class="toggleModal.item?.is_active
                ? 'bg-yellow-500 hover:bg-yellow-600'
                : 'bg-success-500 hover:bg-success-600'"
              class="flex-1 rounded-lg px-4 py-2.5 text-sm font-medium text-white disabled:opacity-50 transition">
              <span v-if="toggleModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Memproses...
              </span>
              <span v-else>Ya, {{ toggleModal.item?.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- ── Modal Hapus ──────────────────────────────────────────────── -->
    <Teleport to="body">
      <div v-if="deleteModal.show" class="fixed inset-0 z-[99999] flex items-center justify-center">
        <div class="absolute inset-0 bg-black/50 dark:bg-black/70" @click="closeDeleteModal" />
        <div class="relative z-10 mx-4 w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark:bg-gray-900">
          <div class="mb-4 flex items-center justify-center">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-error-50 dark:bg-error-500/10">
              <svg class="h-7 w-7 text-error-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
              </svg>
            </div>
          </div>
          <div class="text-center">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">Hapus API Key</h3>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
              Apakah kamu yakin ingin menghapus key
              <span class="font-semibold text-gray-700 dark:text-gray-300">{{ deleteModal.item?.name }}</span>?
              Tindakan ini tidak dapat dibatalkan.
            </p>
          </div>
          <div v-if="deleteModal.error" class="mt-4 rounded-lg bg-error-50 px-4 py-3 text-sm text-error-600 dark:bg-error-500/10 dark:text-error-400">
            {{ deleteModal.error }}
          </div>
          <div class="mt-6 flex gap-3">
            <button @click="closeDeleteModal" :disabled="deleteModal.loading"
              class="flex-1 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:text-gray-400 transition">
              Batal
            </button>
            <button @click="confirmDelete" :disabled="deleteModal.loading"
              class="flex-1 rounded-lg bg-error-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-error-600 disabled:opacity-50 transition">
              <span v-if="deleteModal.loading" class="flex items-center justify-center gap-2">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                </svg>
                Menghapus...
              </span>
              <span v-else>Ya, Hapus</span>
            </button>
          </div>
        </div>
      </div>
    </Teleport>

  </AdminLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from 'axios'
import AdminLayout from '@/components/layout/AdminLayout.vue'
import PageBreadcrumb from '@/components/common/PageBreadcrumb.vue'
import ComponentCard from '@/components/common/ComponentCard.vue'

const items        = ref([])
const tableLoading = ref(false)

const formatDate = (val) => {
  if (!val) return '-'
  return new Date(val).toLocaleString('id-ID', {
    day: '2-digit', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit',
  })
}

const fetchData = async () => {
  tableLoading.value = true
  try {
    const res   = await axios.get('admin/api-keys')
    items.value = res.data?.data ?? []
  } catch (e) {
    console.error(e)
    items.value = []
  } finally {
    tableLoading.value = false
  }
}

const copied = ref(false)

const copyKey = async (key) => {
  try {
    await navigator.clipboard.writeText(key)
    copied.value = true
    setTimeout(() => { copied.value = false }, 2000)
  } catch (e) {
    console.error('Clipboard error:', e)
  }
}

const addModal  = ref({ show: false, loading: false, error: '', plainKey: null })
const addForm   = ref({ name: '' })
const addErrors = ref({})

const openAdd = () => {
  addForm.value   = { name: '' }
  addErrors.value = {}
  addModal.value  = { show: false, loading: false, error: '', plainKey: null }
  copied.value    = false
  // nextTick supaya modal muncul setelah state reset
  addModal.value.show = true
}

const closeAddModal = () => {
  if (addModal.value.loading) return
  addModal.value.show = false
  if (addModal.value.plainKey) fetchData()
}

const submitGenerate = async () => {
  addModal.value.loading = true
  addModal.value.error   = ''
  addErrors.value        = {}
  try {
    const res              = await axios.post('admin/api-keys', addForm.value)
    addModal.value.plainKey = res.data.plain_key
  } catch (err) {
    if (err.response?.status === 422) {
      addErrors.value = err.response.data.errors ?? {}
    } else {
      addModal.value.error = err.response?.data?.message ?? 'Terjadi kesalahan, coba lagi.'
    }
  } finally {
    addModal.value.loading = false
  }
}

const regenerateModal = ref({ show: false, item: null, loading: false, error: '', plainKey: null })

const openRegenerate = (item) => {
  copied.value      = false
  regenerateModal.value = { show: true, item, loading: false, error: '', plainKey: null }
}

const closeRegenerateModal = () => {
  if (regenerateModal.value.loading) return
  regenerateModal.value.show = false
  if (regenerateModal.value.plainKey) fetchData()
}

const confirmRegenerate = async () => {
  regenerateModal.value.loading = true
  regenerateModal.value.error   = ''
  try {
    const res = await axios.post(`admin/api-keys/${regenerateModal.value.item.id}/regenerate`)
    regenerateModal.value.plainKey = res.data.plain_key
  } catch (err) {
    regenerateModal.value.error = err.response?.data?.message ?? 'Gagal regenerate key, coba lagi.'
  } finally {
    regenerateModal.value.loading = false
  }
}

const toggleModal = ref({ show: false, item: null, loading: false, error: '' })

const openToggle      = (item) => { toggleModal.value = { show: true, item, loading: false, error: '' } }
const closeToggleModal = () => { if (toggleModal.value.loading) return; toggleModal.value.show = false }

const confirmToggle = async () => {
  toggleModal.value.loading = true
  toggleModal.value.error   = ''
  try {
    await axios.patch(`admin/api-keys/${toggleModal.value.item.id}/toggle`)
    toggleModal.value.show = false
    await fetchData()
  } catch (err) {
    toggleModal.value.error = err.response?.data?.message ?? 'Gagal mengubah status key, coba lagi.'
  } finally {
    toggleModal.value.loading = false
  }
}

const deleteModal = ref({ show: false, item: null, loading: false, error: '' })

const openDelete       = (item) => { deleteModal.value = { show: true, item, loading: false, error: '' } }
const closeDeleteModal  = () => { if (deleteModal.value.loading) return; deleteModal.value.show = false }

const confirmDelete = async () => {
  deleteModal.value.loading = true
  deleteModal.value.error   = ''
  try {
    await axios.delete(`admin/api-keys/${deleteModal.value.item.id}`)
    deleteModal.value.show = false
    await fetchData()
  } catch (err) {
    deleteModal.value.error = err.response?.data?.message ?? 'Gagal menghapus key, coba lagi.'
  } finally {
    deleteModal.value.loading = false
  }
}

onMounted(fetchData)
</script>