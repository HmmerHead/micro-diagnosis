export type PacientTipo = 'um' | 'dois' | 'tres' | 'quatro'

export interface Pacient {
  id: number
  name: string
  age: number
  observation: string | null
  tipo: PacientTipo
}

export interface PacientInput {
  name: string
  age: number
  observation: string | null
  tipo: PacientTipo
}

export interface Paginated<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface TipoRank {
  tipo: PacientTipo
  label: string
  total: number
  posicao: number
}

export interface DashboardData {
  total: number
  ranking_por_tipo: TipoRank[]
  pacientes: Paginated<Pacient>
}

export const TIPOS: { value: PacientTipo; label: string }[] = [
  { value: 'um', label: 'Um' },
  { value: 'dois', label: 'Dois' },
  { value: 'tres', label: 'Três' },
  { value: 'quatro', label: 'Quatro' },
]

export function tipoLabel(tipo: PacientTipo): string {
  return TIPOS.find((item) => item.value === tipo)?.label ?? tipo
}

interface RequestOptions {
  method?: string
  token?: string
  body?: unknown
}

export async function apiRequest<T>(
  path: string,
  { method = 'GET', token, body }: RequestOptions = {},
): Promise<T> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (token) headers['X-CSRF-TOKEN'] = token
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  const response = await fetch(`/api/v1${path}`, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
  })
  if (response.status === 422)
    throw new Error('Dados inválidos. Revise os campos e tente novamente.')
  if (!response.ok)
    throw new Error('Não foi possível concluir a operação. Tente novamente.')
  return response.status === 204 ? (undefined as T) : await response.json()
}
