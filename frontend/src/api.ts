interface PacientTipoOpcao {
  code: string
  label: string
}

export interface PacientTipo {
  code: string
  label: string
  opcoes: PacientTipoOpcao[]
}

interface PacientTipoSelection {
  tipo: PacientTipoOpcao
  opcao: PacientTipoOpcao
}

export interface PacientTipoAvaliacaoRevision {
  id: number
  revision: number
  evaluated_at: string
  observation: string | null
  correction_reason: string | null
  is_correction: boolean
  created_at: string | null
  tipos: PacientTipoSelection[]
}

export interface PacientTipoAvaliacao {
  id: number
  created_at: string | null
  revisao_atual: PacientTipoAvaliacaoRevision | null
  revisoes?: PacientTipoAvaliacaoRevision[]
}

export interface PacientTipoAvaliacaoInput {
  evaluated_at: string
  observation: string | null
  tipos: { tipo: string; opcao: string }[]
}

export interface Pacient {
  id: number
  name: string
  age: number
  observation: string | null
  tipo_avaliacao_atual: PacientTipoAvaliacao | null
  created_at?: string | null
  updated_at?: string | null
}

export interface PacientInput {
  name: string
  age: number
  observation: string | null
}

export interface CreatePacientInput extends PacientInput {
  avaliacao: PacientTipoAvaliacaoInput
}

export interface Paginated<T> {
  data: T[]
  current_page: number
  last_page: number
  per_page: number
  total: number
  next_page_url?: string | null
  prev_page_url?: string | null
}

interface TipoOpcaoRank {
  opcao: string
  label: string
  total: number
  posicao: number
}

export interface TipoRank {
  tipo: string
  label: string
  opcoes: TipoOpcaoRank[]
}

export interface DashboardData {
  total: number
  ranking_por_tipo: TipoRank[]
  pacientes: Paginated<Pacient>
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
