// composables/useDataTable.js
import { ref, computed, watch } from 'vue'

export function useDataTable(sourceItems, searchFields = []) {
  const search      = ref('')
  const sortKey     = ref('')
  const sortDir     = ref('asc')
  const currentPage = ref(1)
  const perPage     = ref(10)

  // Reset ke halaman 1 kalau search atau perPage berubah
  watch([search, perPage], () => { currentPage.value = 1 })

  // ── Sort ──────────────────────────────────────────────
  const setSort = (key) => {
    if (sortKey.value === key) {
      sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc'
    } else {
      sortKey.value = key
      sortDir.value = 'asc'
    }
    currentPage.value = 1
  }

  // ── Filter + Sort ─────────────────────────────────────
  const filteredItems = computed(() => {
    const q = search.value.trim().toLowerCase()
    let result = sourceItems.value ?? []

    // Search
    if (q && searchFields.length) {
      result = result.filter(row =>
        searchFields.some(field =>
          (row[field] ?? '').toString().toLowerCase().includes(q)
        )
      )
    }

    // Sort
    if (sortKey.value) {
      result = [...result].sort((a, b) => {
        const av = (a[sortKey.value] ?? '').toString().toLowerCase()
        const bv = (b[sortKey.value] ?? '').toString().toLowerCase()
        return sortDir.value === 'asc'
          ? av.localeCompare(bv)
          : bv.localeCompare(av)
      })
    }

    return result
  })

  // ── Pagination ────────────────────────────────────────
  const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredItems.value.length / perPage.value))
  )

  // Pastikan currentPage tidak melebihi totalPages
  watch(totalPages, (val) => {
    if (currentPage.value > val) currentPage.value = val
  })

  const paginatedItems = computed(() => {
    const start = (currentPage.value - 1) * perPage.value
    return filteredItems.value.slice(start, start + perPage.value)
  })

  // ── Info range: "Menampilkan 1–10 dari 50" ────────────
  const rangeStart = computed(() =>
    filteredItems.value.length === 0 ? 0 : (currentPage.value - 1) * perPage.value + 1
  )
  const rangeEnd = computed(() =>
    Math.min(currentPage.value * perPage.value, filteredItems.value.length)
  )

  // ── Nomor halaman dengan ellipsis ─────────────────────
  const visiblePages = computed(() => {
    const total = totalPages.value
    const cur   = currentPage.value
    if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)

    const pages = [1]
    if (cur > 3)         pages.push('...')
    for (let i = Math.max(2, cur - 1); i <= Math.min(total - 1, cur + 1); i++) {
      pages.push(i)
    }
    if (cur < total - 2) pages.push('...')
    pages.push(total)

    return pages
  })

  return {
    // State
    search,
    sortKey,
    sortDir,
    currentPage,
    perPage,
    // Methods
    setSort,
    // Computed
    filteredItems,
    paginatedItems,
    totalPages,
    rangeStart,
    rangeEnd,
    visiblePages,
  }
}