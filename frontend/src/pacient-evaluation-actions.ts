import {
  apiRequest,
  type PacientTipoAvaliacao,
  type PacientTipoAvaliacaoInput,
  type Paginated,
} from './api'

export function fetchPacientEvaluations(pacientId: number, page = 1) {
  const path = `/pacients/${pacientId}/tipo-avaliacoes${
    page > 1 ? `?page=${page}` : ''
  }`
  return apiRequest<Paginated<PacientTipoAvaliacao>>(path)
}

export function fetchPacientEvaluation(
  pacientId: number,
  evaluationId: number,
) {
  return apiRequest<PacientTipoAvaliacao>(
    `/pacients/${pacientId}/tipo-avaliacoes/${evaluationId}`,
  )
}

export function createPacientEvaluation(
  pacientId: number,
  token: string,
  input: PacientTipoAvaliacaoInput,
) {
  return apiRequest<PacientTipoAvaliacao>(
    `/pacients/${pacientId}/tipo-avaliacoes`,
    {
      method: 'POST',
      token,
      body: input,
    },
  )
}

export function correctPacientEvaluation(
  pacientId: number,
  evaluationId: number,
  token: string,
  input: PacientTipoAvaliacaoInput & {
    correction_reason: string
    expected_revision?: number
  },
) {
  return apiRequest<PacientTipoAvaliacao>(
    `/pacients/${pacientId}/tipo-avaliacoes/${evaluationId}/correcoes`,
    {
      method: 'POST',
      token,
      body: input,
    },
  )
}
