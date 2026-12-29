import type {
  PacientTipo,
  PacientTipoAvaliacaoInput,
  PacientTipoAvaliacaoRevision,
} from './api'

export function today() {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export function selectionsFromRevision(
  types: PacientTipo[],
  revision: PacientTipoAvaliacaoRevision | null | undefined,
) {
  if (revision) {
    return Object.fromEntries(
      revision.tipos.map((selection) => [
        selection.tipo.code,
        selection.opcao.code,
      ]),
    )
  }

  return Object.fromEntries(types.map((tipo) => [tipo.code, '']))
}

export function evaluationPayload(
  types: PacientTipo[],
  evaluatedAt: string,
  observation: string,
  selections: Record<string, string>,
): PacientTipoAvaliacaoInput {
  return {
    evaluated_at: evaluatedAt,
    observation: observation.trim() === '' ? null : observation.trim(),
    tipos: types.map((tipo) => ({
      tipo: tipo.code,
      opcao: selections[tipo.code],
    })),
  }
}
