import { computed, shallowRef } from 'vue'

export type ListQueryFilterValue =
  string | number | boolean | string[] | number[] | boolean[] | null | undefined

export type ListQueryFilterValues = Record<string, ListQueryFilterValue>

interface ListFilterOption {
  value: string
  label: string
}

export interface ListFilterField {
  key: string
  label: string
  kind: 'text' | 'number' | 'select' | 'multi-select' | 'textarea'
  placeholder?: string
  options?: ListFilterOption[]
  maxLength?: number
}

function isActiveValue(value: unknown): boolean {
  if (value === null || value === undefined) return false
  if (Array.isArray(value)) return value.length > 0
  return typeof value !== 'string' || value.trim() !== ''
}

export function useListQuery<TFilters extends ListQueryFilterValues>(
  initialFilters: TFilters,
) {
  const filters = shallowRef<TFilters>({ ...initialFilters })
  const appliedFilters = shallowRef<TFilters>({ ...initialFilters })
  const requestedPage = shallowRef(1)
  const hasActiveFilters = computed(() =>
    Object.values(appliedFilters.value).some(isActiveValue),
  )

  function setFilters(nextFilters: TFilters) {
    filters.value = { ...nextFilters }
  }

  function setRequestedPage(page: number) {
    requestedPage.value = page
  }

  function applyFilters(nextFilters: TFilters = filters.value) {
    filters.value = { ...nextFilters }
    appliedFilters.value = { ...nextFilters }
    requestedPage.value = 1
  }

  function clearFilters() {
    filters.value = { ...initialFilters }
    appliedFilters.value = { ...initialFilters }
    requestedPage.value = 1
  }

  function buildPath(basePath: string, page = requestedPage.value): string {
    const query = new URLSearchParams()

    for (const [key, value] of Object.entries(appliedFilters.value)) {
      if (!isActiveValue(value)) continue
      const values = Array.isArray(value) ? value : [value]
      const queryKey = Array.isArray(value) ? `${key}[]` : key

      for (const item of values) {
        if (!isActiveValue(item)) continue
        query.append(
          queryKey,
          typeof item === 'string' ? item.trim() : String(item),
        )
      }
    }

    if (page > 1) query.set('page', String(page))

    const serialized = query.toString()
    return serialized === '' ? basePath : `${basePath}?${serialized}`
  }

  return {
    filters,
    appliedFilters,
    requestedPage,
    hasActiveFilters,
    setFilters,
    setRequestedPage,
    applyFilters,
    clearFilters,
    buildPath,
  }
}
