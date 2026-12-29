import {
  apiRequest,
  type CreatePacientInput,
  type Pacient,
  type PacientInput,
  type PacientTipo,
  type Paginated,
} from './api'

export function fetchPacientTypes() {
  return apiRequest<PacientTipo[]>('/pacient-tipos')
}

export function fetchPacients(path: string) {
  return apiRequest<Paginated<Pacient>>(path)
}

export function fetchPacient(id: number) {
  return apiRequest<Pacient>(`/pacients/${id}`)
}

export function createPacient(token: string, input: CreatePacientInput) {
  return apiRequest<Pacient>('/pacients', {
    method: 'POST',
    token,
    body: input,
  })
}

export function updatePacient(id: number, token: string, input: PacientInput) {
  return apiRequest<Pacient>(`/pacients/${id}`, {
    method: 'PATCH',
    token,
    body: input,
  })
}

export function deletePacient(id: number, token: string) {
  return apiRequest<void>(`/pacients/${id}`, {
    method: 'DELETE',
    token,
  })
}
