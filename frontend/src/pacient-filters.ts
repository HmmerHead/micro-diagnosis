import { TIPOS, type PacientTipo } from './api'
import type {
  ListFilterField,
  ListQueryFilterValue,
} from './composables/useListQuery'

export type PacientListFilters = Record<string, ListQueryFilterValue> & {
  name: string
  tipo: PacientTipo[]
}

export const PACIENT_FILTER_FIELDS: ListFilterField[] = [
  {
    key: 'name',
    label: 'Nome',
    kind: 'text',
    placeholder: 'Buscar pelo nome',
    maxLength: 255,
  },
  {
    key: 'tipo',
    label: 'Tipos',
    kind: 'multi-select',
    options: TIPOS.map((item) => ({ value: item.value, label: item.label })),
  },
]

export function emptyPacientFilters(): PacientListFilters {
  return { name: '', tipo: [] }
}
