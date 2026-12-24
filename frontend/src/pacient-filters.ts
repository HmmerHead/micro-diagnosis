import type { PacientTipo } from './api'
import type {
  ListFilterField,
  ListQueryFilterValue,
} from './composables/useListQuery'

export type PacientListFilters = Record<string, ListQueryFilterValue> & {
  name: string
}

export function pacientFilterFields(
  tipos: Pick<PacientTipo, 'code' | 'label' | 'opcoes'>[],
): ListFilterField[] {
  return [
    {
      key: 'name',
      label: 'Nome',
      kind: 'text',
      placeholder: 'Buscar pelo nome',
      maxLength: 255,
    },
    ...tipos.map((tipo) => ({
      key: `tipos[${tipo.code}]`,
      label: tipo.label,
      kind: 'multi-select' as const,
      options: tipo.opcoes.map((opcao) => ({
        value: opcao.code,
        label: opcao.label,
      })),
    })),
  ]
}

export function emptyPacientFilters(): PacientListFilters {
  return { name: '' }
}
