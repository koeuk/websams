/**
 * Live text search over rows already loaded in the page.
 * `fields` picks the values a row is searched by (what the table shows).
 */
export const useTableSearch = <T>(rows: Ref<T[]>, fields: (row: T) => unknown[]) => {
  const search = ref('')
  const filtered = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return rows.value
    return rows.value.filter((row) => fields(row).some((v) => String(v ?? '').toLowerCase().includes(q)))
  })
  return { search, filtered }
}
