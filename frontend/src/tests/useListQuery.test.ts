import { expect, it } from 'vitest'
import { useListQuery } from '../composables/useListQuery'

it('serializes filters and resets pagination when filters change', () => {
  const query = useListQuery<{
    name: string
    'tipos[tipo_a]': string[]
  }>({
    name: '',
    'tipos[tipo_a]': [],
  })

  query.setRequestedPage(3)
  query.setFilters({
    name: 'Ana Maria',
    'tipos[tipo_a]': ['2', '3'],
  })
  query.applyFilters()

  expect(query.requestedPage.value).toBe(1)
  expect(query.hasActiveFilters.value).toBe(true)

  const path = new URL(query.buildPath('/pacients'), 'http://localhost')
  expect(path.searchParams.get('name')).toBe('Ana Maria')
  expect(path.searchParams.getAll('tipos[tipo_a][]')).toEqual(['2', '3'])
  expect(path.searchParams.has('page')).toBe(false)

  query.setRequestedPage(2)
  expect(query.buildPath('/pacients')).toContain('page=2')

  query.clearFilters()
  expect(query.buildPath('/pacients')).toBe('/pacients')
  expect(query.hasActiveFilters.value).toBe(false)
})
