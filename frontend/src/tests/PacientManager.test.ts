import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import PacientManager from '../components/pacient/PacientManager.vue'

const tipos = [
  {
    code: 'tipo_a',
    label: 'Flora',
    opcoes: [
      { code: '1', label: '1' },
      { code: '2', label: '2' },
      { code: '3', label: '3' },
    ],
  },
  {
    code: 'tipo_b',
    label: 'Candidiase',
    opcoes: [
      { code: 'sim', label: 'Sim' },
      { code: 'nao', label: 'Não' },
    ],
  },
  {
    code: 'tipo_c',
    label: 'Célula',
    opcoes: [
      { code: 'superficial', label: 'Superficial' },
      { code: 'intermediaria', label: 'Intermediária' },
      { code: 'profunda', label: 'Profunda' },
    ],
  },
]

const revision = {
  id: 1,
  revision: 1,
  evaluated_at: '2026-01-10',
  observation: 'Primeira avaliação.',
  correction_reason: null,
  is_correction: false,
  created_at: '2026-01-10T10:00:00Z',
  tipos: [
    {
      tipo: { code: 'tipo_a', label: 'Flora' },
      opcao: { code: '1', label: '1' },
    },
    {
      tipo: { code: 'tipo_b', label: 'Candidiase' },
      opcao: { code: 'sim', label: 'Sim' },
    },
    {
      tipo: { code: 'tipo_c', label: 'Célula' },
      opcao: { code: 'superficial', label: 'Superficial' },
    },
  ],
}

const pacient = {
  id: 1,
  name: 'Ana',
  age: 30,
  observation: 'Observação geral.',
  tipo_avaliacao_atual: {
    id: 10,
    created_at: '2026-01-10T10:00:00Z',
    revisao_atual: revision,
  },
}

const firstPage = {
  data: [pacient],
  current_page: 1,
  last_page: 2,
  per_page: 1,
  total: 2,
}

function response(body: unknown, status = 200) {
  return { ok: status < 400, status, json: async () => body }
}

afterEach(() => {
  vi.useRealTimers()
  vi.unstubAllGlobals()
  delete process.env.TZ
})

it('uses the local calendar date for new evaluations near the UTC boundary', async () => {
  process.env.TZ = 'America/Sao_Paulo'
  vi.useFakeTimers()
  vi.setSystemTime(new Date('2026-01-10T01:30:00Z'))
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) =>
      response(url === '/api/v1/pacient-tipos' ? tipos : firstPage),
    ),
  )

  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()
  await wrapper.get('.pacient-manager-create').trigger('click')

  expect(
    (wrapper.get('#pacient-evaluated-at').element as HTMLInputElement).value,
  ).toBe('2026-01-09')

  await wrapper
    .get('.pacient-manager-editor .panel-actions')
    .findAll('button')[1]
    .trigger('click')
  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[0]
    .trigger('click')
  await wrapper
    .get('.pacient-central-actions')
    .findAll('button')[1]
    .trigger('click')

  expect(
    (wrapper.get('#evaluation-date').element as HTMLInputElement).value,
  ).toBe('2026-01-09')
  wrapper.unmount()
})

it('keeps the patient list and filters visible without a collapse control', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) =>
      response(url === '/api/v1/pacient-tipos' ? tipos : firstPage),
    ),
  )
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  const section = wrapper.get('[aria-label="pacientes cadastrados"]')
  expect(
    section
      .get('.collapsible-list-content [aria-label="Lista de pacientes"]')
      .text(),
  ).toContain('Ana')
  expect(
    section
      .find('.collapsible-list-filter [aria-label="Filtrar pacientes"]')
      .exists(),
  ).toBe(true)
  expect(section.element.firstElementChild?.className).toBe(
    'collapsible-list-filter',
  )
  expect(section.find('[aria-expanded]').exists()).toBe(false)
  expect(wrapper.get('.pacient-manager-heading').text()).toContain(
    'Novo paciente',
  )
  wrapper.unmount()
})

it('shows loading feedback while keeping previous results visible during filtering', async () => {
  let resolveFilter!: (value: ReturnType<typeof response>) => void
  vi.stubGlobal(
    'fetch',
    vi.fn((url: string) => {
      if (url === '/api/v1/pacient-tipos')
        return Promise.resolve(response(tipos))
      if (url.includes('name=')) {
        return new Promise<ReturnType<typeof response>>((resolve) => {
          resolveFilter = resolve
        })
      }
      return Promise.resolve(response(firstPage))
    }),
  )
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  const filterForm = wrapper.get('form[aria-label="Filtrar pacientes"]')
  await filterForm.get('input').setValue('Bia')
  await filterForm.trigger('submit')

  expect(wrapper.get('[role="status"]').text()).toBe('Atualizando a lista…')
  expect(
    wrapper.get('.pacient-manager-results-content').attributes('aria-busy'),
  ).toBe('true')
  expect(wrapper.get('[aria-label="Lista de pacientes"]').text()).toContain(
    'Ana',
  )
  expect(
    filterForm.get('button[type="submit"]').attributes('disabled'),
  ).toBeDefined()

  resolveFilter(response({ ...firstPage, data: [{ ...pacient, name: 'Bia' }] }))
  await flushPromises()

  expect(wrapper.find('[role="status"]').exists()).toBe(false)
  expect(
    wrapper.get('.pacient-manager-results-content').attributes('aria-busy'),
  ).toBe('false')
  expect(wrapper.get('[aria-label="Lista de pacientes"]').text()).toContain(
    'Bia',
  )
  wrapper.unmount()
})

it('keeps the current list visible and retries a failed patient page', async () => {
  let attempts = 0
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) => {
      if (url === '/api/v1/pacient-tipos') return response(tipos)
      if (!url.endsWith('page=2')) return response(firstPage)
      attempts += 1
      return attempts === 1
        ? response({}, 500)
        : response({
            ...firstPage,
            data: [{ ...pacient, id: 2, name: 'Bia' }],
            current_page: 2,
          })
    }),
  )
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('[aria-label="Paginação de pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  expect(wrapper.get('[aria-label="Lista de pacientes"]').text()).toContain(
    'Ana',
  )
  expect(wrapper.get('[role="alert"]').text()).toContain(
    'Não foi possível concluir a operação.',
  )

  await wrapper.get('.pagination-feedback-error button').trigger('click')
  await flushPromises()

  expect(wrapper.get('[aria-label="Lista de pacientes"]').text()).toContain(
    'Bia',
  )
  expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  wrapper.unmount()
})

it('opens the patient center and edits the selected patient', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) =>
      response(url === '/api/v1/pacient-tipos' ? tipos : firstPage),
    ),
  )
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[0]
    .trigger('click')

  expect(wrapper.find('[aria-label="Lista de pacientes"]').exists()).toBe(false)
  expect(wrapper.get('#pacient-central-title').text()).toBe('Ana')
  expect(wrapper.text()).toContain('Flora: 1')
  expect(
    wrapper
      .get('.pacient-manager-heading button[aria-label="Voltar à lista"] svg')
      .attributes('aria-hidden'),
  ).toBe('true')
  expect(
    wrapper
      .get('.pacient-central-actions button[aria-label="Excluir paciente"] svg')
      .attributes('aria-hidden'),
  ).toBe('true')
  await wrapper
    .get('.pacient-manager-editor .panel-actions button')
    .trigger('click')
  expect(wrapper.get<HTMLInputElement>('#pacient-name').element.value).toBe(
    'Ana',
  )
  expect(wrapper.get<HTMLInputElement>('#pacient-age').element.value).toBe('30')
  expect(
    wrapper.get<HTMLTextAreaElement>('#pacient-observation').element.value,
  ).toBe('Observação geral.')
  expect(wrapper.find('.pacient-initial-evaluation').exists()).toBe(false)

  await wrapper
    .get(
      '.pacient-manager-editor > .panel-form .panel-actions button:last-child',
    )
    .trigger('click')

  expect(wrapper.get('#pacient-central-title').text()).toBe('Ana')
  wrapper.unmount()
})

it('only deletes a patient after explicit confirmation', async () => {
  const fetchMock = vi.fn(async (url: string, options?: RequestInit) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (options?.method === 'DELETE') return { ok: true, status: 204 }
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  const deleteButton = wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[1]
  expect(deleteButton.attributes('aria-label')).toBe('Excluir paciente')
  expect(deleteButton.get('svg').attributes('aria-hidden')).toBe('true')
  expect(deleteButton.text()).toBe('')
  await deleteButton.trigger('click')

  const confirmation = wrapper.get('[role="alertdialog"]')
  expect(confirmation.text()).toContain('Excluir Ana?')
  expect(
    fetchMock.mock.calls.filter(([, init]) => init?.method === 'DELETE'),
  ).toHaveLength(0)

  await confirmation.findAll('button')[0].trigger('click')
  await flushPromises()
  expect(wrapper.find('[role="alertdialog"]').exists()).toBe(false)

  await deleteButton.trigger('click')
  await wrapper
    .get('[role="alertdialog"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  const deletion = fetchMock.mock.calls.find(
    ([, init]) => init?.method === 'DELETE',
  )
  expect(deletion?.[0]).toBe('/api/v1/pacients/1')
  expect(wrapper.find('[role="alertdialog"]').exists()).toBe(false)
  wrapper.unmount()
})

it('preserves and clears dynamic patient filters while changing pages', async () => {
  const fetchMock = vi.fn(async (url: string) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    return response({
      ...firstPage,
      current_page: url.includes('page=2') ? 2 : 1,
    })
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  const filterForm = wrapper.get('form[aria-label="Filtrar pacientes"]')
  await filterForm.get('input').setValue('Ana')
  await filterForm.findAll('input[type="checkbox"]')[1].setValue(true)
  await filterForm.findAll('input[type="checkbox"]')[2].setValue(true)
  await filterForm.trigger('submit')
  await flushPromises()

  const filteredCall = fetchMock.mock.calls.find(([url]) =>
    String(url).includes('tipos%5Btipo_a%5D'),
  )
  const filteredUrl = new URL(String(filteredCall?.[0]), 'http://localhost')
  expect(filteredUrl.searchParams.get('name')).toBe('Ana')
  expect(filteredUrl.searchParams.getAll('tipos[tipo_a][]')).toEqual(['2', '3'])

  await wrapper
    .get('[aria-label="Paginação de pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  const nextPageCall = fetchMock.mock.calls.find(([url]) =>
    String(url).includes('page=2'),
  )
  const nextPageUrl = new URL(String(nextPageCall?.[0]), 'http://localhost')
  expect(nextPageUrl.searchParams.getAll('tipos[tipo_a][]')).toEqual(['2', '3'])

  await wrapper.get('[aria-label="Lista de pacientes"] button').trigger('click')
  await wrapper.get('button[aria-label="Voltar à lista"]').trigger('click')
  expect(
    wrapper.get<HTMLInputElement>('form[aria-label="Filtrar pacientes"] input')
      .element.value,
  ).toBe('Ana')
  expect(wrapper.get('[aria-label="Paginação de pacientes"]').text()).toContain(
    '2',
  )

  await wrapper
    .get('form[aria-label="Filtrar pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  const clearCall = fetchMock.mock.calls.at(-1)
  expect(clearCall?.[0]).toBe('/api/v1/pacients')
  wrapper.unmount()
})

it('renders a dynamic initial evaluation in the patient form', async () => {
  const fetchMock = vi.fn(async (url: string) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    return response({ ...firstPage, data: [], last_page: 1, total: 0 })
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  expect(wrapper.find('#pacient-name').exists()).toBe(false)
  await wrapper
    .get('.pacient-manager-heading .pacient-manager-create')
    .trigger('click')
  await wrapper.get('#pacient-name').setValue('Caio')
  await wrapper.get('#pacient-age').setValue('8')
  expect(
    wrapper.get<HTMLSelectElement>('#pacient-tipo-tipo_a').element.value,
  ).toBe('')
  expect(
    wrapper.get<HTMLSelectElement>('#pacient-tipo-tipo_b').element.value,
  ).toBe('')
  expect(
    wrapper.get<HTMLSelectElement>('#pacient-tipo-tipo_c').element.value,
  ).toBe('')
  await wrapper.get('#pacient-tipo-tipo_a').setValue('3')
  await wrapper.get('#pacient-tipo-tipo_b').setValue('nao')
  await wrapper.get('#pacient-tipo-tipo_c').setValue('intermediaria')
  expect(
    wrapper.get<HTMLSelectElement>('#pacient-tipo-tipo_a').element.value,
  ).toBe('3')
  expect(
    wrapper.get<HTMLSelectElement>('#pacient-tipo-tipo_b').element.value,
  ).toBe('nao')
  expect(
    wrapper.get<HTMLSelectElement>('#pacient-tipo-tipo_c').element.value,
  ).toBe('intermediaria')
  expect(fetchMock).toHaveBeenCalled()
  wrapper.unmount()
})

it('requires an explicit result for every initial evaluation category', async () => {
  const fetchMock = vi.fn(async (url: string, _options?: RequestInit) =>
    response(url === '/api/v1/pacient-tipos' ? tipos : firstPage),
  )
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('.pacient-manager-heading .pacient-manager-create')
    .trigger('click')
  await wrapper.get('#pacient-name').setValue('Caio')
  await wrapper.get('#pacient-age').setValue('8')
  await wrapper.get('.panel-form').trigger('submit')
  await flushPromises()

  expect(wrapper.get('[role="alert"]').text()).toBe(
    'Selecione uma opção em todas as categorias.',
  )
  expect(
    fetchMock.mock.calls.filter(([, options]) => options?.method === 'POST'),
  ).toHaveLength(0)
  wrapper.unmount()
})

it('registers a correction for the same evaluation', async () => {
  const historyPage = {
    data: [pacient.tipo_avaliacao_atual],
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 1,
  }
  const fetchMock = vi.fn(async (url: string, options?: RequestInit) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (url.endsWith('/tipo-avaliacoes') && options?.method !== 'POST')
      return response(historyPage)
    if (url === '/api/v1/pacients/1') return response(pacient)
    if (options?.method === 'POST')
      return response(pacient.tipo_avaliacao_atual)
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[0]
    .trigger('click')
  await wrapper
    .findAll('.pacient-manager-editor .panel-actions button')[2]
    .trigger('click')
  await flushPromises()
  await wrapper
    .get('[aria-label="Histórico de avaliações"]')
    .get('button')
    .trigger('click')
  await wrapper.get('#evaluation-tipo-tipo_a').setValue('2')
  await wrapper
    .get('#correction-reason')
    .setValue('Tipo informado incorretamente')
  await wrapper.get('.pacient-evaluation-panel form').trigger('submit')
  await flushPromises()

  const correction = fetchMock.mock.calls.find(([url]) =>
    String(url).endsWith('/tipo-avaliacoes/10/correcoes'),
  )
  const payload = JSON.parse(String(correction?.[1]?.body))
  expect(payload.correction_reason).toBe('Tipo informado incorretamente')
  expect(payload.expected_revision).toBe(1)
  expect(payload.tipos[0]).toEqual({ tipo: 'tipo_a', opcao: '2' })
  expect(wrapper.find('[aria-label="Histórico de avaliações"]').exists()).toBe(
    true,
  )
  expect(wrapper.find('#correction-reason').exists()).toBe(false)
  wrapper.unmount()
})

it('saves general data and returns to the updated patient center', async () => {
  const updated = { ...pacient, name: 'Ana Maria' }
  const fetchMock = vi.fn(async (url: string, options?: RequestInit) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (options?.method === 'PATCH') return response(updated)
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()
  await wrapper.get('[aria-label="Lista de pacientes"] button').trigger('click')
  await wrapper
    .get('.pacient-manager-editor .panel-actions button')
    .trigger('click')
  await wrapper.get('#pacient-name').setValue('Ana Maria')
  await wrapper.get('.pacient-manager-editor form').trigger('submit')
  await flushPromises()

  const patch = fetchMock.mock.calls.find(
    ([, options]) => options?.method === 'PATCH',
  )
  expect(patch?.[0]).toBe('/api/v1/pacients/1')
  expect(JSON.parse(String(patch?.[1]?.body))).toEqual({
    name: 'Ana Maria',
    age: 30,
    observation: 'Observação geral.',
  })
  expect(wrapper.get('#pacient-central-title').text()).toBe('Ana Maria')
  wrapper.unmount()
})

it('confirms deletion from the patient center and returns to the list', async () => {
  const fetchMock = vi.fn(async (url: string, options?: RequestInit) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (options?.method === 'DELETE') return { ok: true, status: 204 }
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()
  await wrapper.get('[aria-label="Lista de pacientes"] button').trigger('click')
  await wrapper.get('button[aria-label="Excluir paciente"]').trigger('click')
  expect(
    fetchMock.mock.calls.some(([, options]) => options?.method === 'DELETE'),
  ).toBe(false)
  await wrapper
    .get('[role="alertdialog"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()
  expect(
    fetchMock.mock.calls.filter(([, options]) => options?.method === 'DELETE'),
  ).toHaveLength(1)
  expect(wrapper.find('[aria-label="Lista de pacientes"]').exists()).toBe(true)
  wrapper.unmount()
})

it('saves a new evaluation once and retries a failed patient refresh without resubmitting', async () => {
  let detailAttempts = 0
  const updated = {
    ...pacient,
    tipo_avaliacao_atual: {
      ...pacient.tipo_avaliacao_atual,
      revisao_atual: { ...revision, observation: 'Nova avaliação.' },
    },
  }
  const fetchMock = vi.fn(async (url: string, options?: RequestInit) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (url === '/api/v1/pacients/1') {
      detailAttempts += 1
      return detailAttempts === 1 ? response({}, 500) : response(updated)
    }
    if (options?.method === 'POST')
      return response(updated.tipo_avaliacao_atual)
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()
  await wrapper.get('[aria-label="Lista de pacientes"] button').trigger('click')
  await wrapper
    .findAll('.pacient-manager-editor .panel-actions button')[1]
    .trigger('click')
  expect(wrapper.get('.pacient-evaluation-panel h3').text()).toBe(
    'Nova avaliação de Ana',
  )
  expect(wrapper.find('[aria-label="Histórico de avaliações"]').exists()).toBe(
    false,
  )
  expect(
    wrapper.get<HTMLSelectElement>('#evaluation-tipo-tipo_a').element.value,
  ).toBe('1')
  await wrapper.get('#evaluation-observation').setValue('Nova avaliação.')
  await wrapper.get('.pacient-evaluation-panel form').trigger('submit')
  await flushPromises()

  expect(wrapper.get('[role="alert"]').text()).toContain('Avaliação salva')
  expect(wrapper.find('.pacient-evaluation-panel form').exists()).toBe(false)
  await wrapper.get('[role="alert"] button').trigger('click')
  await flushPromises()
  expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  expect(wrapper.text()).toContain('Nova avaliação.')
  expect(
    fetchMock.mock.calls.filter(([, options]) => options?.method === 'POST'),
  ).toHaveLength(1)
  wrapper.unmount()
})

it('shows immutable revisions for one evaluation', async () => {
  const avaliacao = pacient.tipo_avaliacao_atual
  const fetchMock = vi.fn(async (url: string) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (url.endsWith('/tipo-avaliacoes'))
      return response({
        data: [avaliacao],
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 1,
      })
    if (url.endsWith('/tipo-avaliacoes/10'))
      return response({
        ...avaliacao,
        revisoes: [
          {
            ...revision,
            id: 2,
            revision: 2,
            correction_reason: 'Correção da opção',
          },
          revision,
        ],
      })
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[0]
    .trigger('click')
  await wrapper
    .findAll('.pacient-manager-editor .panel-actions button')[2]
    .trigger('click')
  await flushPromises()
  expect(
    wrapper
      .find('.pacient-manager-heading button[aria-label="Voltar ao paciente"]')
      .exists(),
  ).toBe(true)
  expect(
    wrapper.get('#pacient-evaluations-title').element.nextElementSibling
      ?.textContent,
  ).toContain('Nova avaliação')
  expect(wrapper.get('#evaluation-correction-help').text()).toContain(
    'preservando as versões anteriores',
  )
  expect(wrapper.get('#evaluation-versions-help').text()).toContain(
    'sem alterar a avaliação',
  )
  const versionsButton = wrapper
    .get('[aria-label="Histórico de avaliações"]')
    .findAll('button')[1]
  expect(versionsButton.attributes('aria-describedby')).toBe(
    'evaluation-versions-help',
  )
  expect(
    wrapper
      .get('[aria-label="Histórico de avaliações"]')
      .get('button')
      .attributes('aria-describedby'),
  ).toBe('evaluation-correction-help')
  expect(versionsButton.attributes('aria-expanded')).toBe('false')
  await wrapper
    .get('[aria-label="Histórico de avaliações"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  expect(wrapper.get('[aria-label="Versões da avaliação"]').text()).toContain(
    'Versão 2',
  )
  expect(wrapper.get('[aria-label="Versões da avaliação"]').text()).toContain(
    'Motivo da correção: Correção da opção',
  )
  expect(versionsButton.attributes('aria-expanded')).toBe('true')
  expect(wrapper.get('[aria-label="Versões da avaliação"]').text()).toContain(
    'Data da avaliação: 2026-01-10',
  )
  expect(wrapper.get('[aria-label="Versões da avaliação"]').text()).toContain(
    'Observação: Primeira avaliação.',
  )
  expect(wrapper.get('[aria-label="Versões da avaliação"]').text()).toContain(
    'Flora: 1',
  )
  await versionsButton.trigger('click')
  expect(versionsButton.attributes('aria-expanded')).toBe('false')
  await wrapper.get('button[aria-label="Voltar ao paciente"]').trigger('click')
  expect(wrapper.get('#pacient-central-title').text()).toBe('Ana')
  wrapper.unmount()
})

it('keeps the history visible and retries a failed versions request', async () => {
  let detailAttempts = 0
  const fetchMock = vi.fn(async (url: string) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (url.endsWith('/tipo-avaliacoes'))
      return response({
        data: [pacient.tipo_avaliacao_atual],
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 1,
      })
    if (url.endsWith('/tipo-avaliacoes/10')) {
      detailAttempts += 1
      return detailAttempts === 1
        ? response({}, 500)
        : response({ ...pacient.tipo_avaliacao_atual, revisoes: [revision] })
    }
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()
  await wrapper.get('[aria-label="Lista de pacientes"] button').trigger('click')
  await wrapper
    .findAll('.pacient-manager-editor .panel-actions button')[2]
    .trigger('click')
  await flushPromises()
  await wrapper
    .get('[aria-label="Histórico de avaliações"]')
    .findAll('button')[1]
    .trigger('click')
  expect(wrapper.find('[aria-label="Histórico de avaliações"]').exists()).toBe(
    true,
  )
  await flushPromises()
  expect(wrapper.get('[role="alert"]').text()).toContain('Não foi possível')
  await wrapper.get('[role="alert"] button').trigger('click')
  await flushPromises()
  expect(detailAttempts).toBe(2)
  expect(wrapper.get('[aria-label="Versões da avaliação"]').text()).toContain(
    'Versão 1',
  )
  wrapper.unmount()
})

it('retries the requested history page after a pagination failure', async () => {
  let attempts = 0
  const history = {
    data: [pacient.tipo_avaliacao_atual],
    current_page: 1,
    last_page: 2,
    per_page: 1,
    total: 2,
  }
  const fetchMock = vi.fn(async (url: string) => {
    if (url === '/api/v1/pacient-tipos') return response(tipos)
    if (url.endsWith('/tipo-avaliacoes?page=2')) {
      attempts += 1
      return attempts === 1
        ? response({}, 500)
        : response({ ...history, current_page: 2 })
    }
    if (url.endsWith('/tipo-avaliacoes')) return response(history)
    return response(firstPage)
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()
  await wrapper.get('[aria-label="Lista de pacientes"] button').trigger('click')
  await wrapper
    .findAll('.pacient-manager-editor .panel-actions button')[2]
    .trigger('click')
  await flushPromises()
  await wrapper
    .get('[aria-label="Paginação de avaliações"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()
  expect(wrapper.get('[role="alert"]').text()).toContain('Não foi possível')
  await wrapper.get('[role="alert"] button').trigger('click')
  await flushPromises()
  expect(attempts).toBe(2)
  expect(
    wrapper.get('[aria-label="Paginação de avaliações"]').text(),
  ).toContain('2')
  expect(wrapper.find('[role="alert"]').exists()).toBe(false)
  wrapper.unmount()
})
