import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import App from '../App.vue'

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

function pacient(id: number, name: string) {
  return {
    id,
    name,
    age: 30,
    observation: null,
    tipo_avaliacao_atual: {
      id: id + 10,
      created_at: '2026-01-10T10:00:00Z',
      revisao_atual: {
        id: id + 20,
        revision: 1,
        evaluated_at: '2026-01-10',
        observation: null,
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
      },
    },
  }
}

const dashboard = {
  total: 2,
  ranking_por_tipo: [
    {
      tipo: 'tipo_a',
      label: 'Flora',
      opcoes: [
        { opcao: '1', label: '1', total: 2, posicao: 1 },
        { opcao: '2', label: '2', total: 0, posicao: 2 },
        { opcao: '3', label: '3', total: 0, posicao: 3 },
      ],
    },
    {
      tipo: 'tipo_b',
      label: 'Candidiase',
      opcoes: [
        { opcao: 'sim', label: 'Sim', total: 2, posicao: 1 },
        { opcao: 'nao', label: 'Não', total: 0, posicao: 2 },
      ],
    },
    {
      tipo: 'tipo_c',
      label: 'Célula',
      opcoes: [
        { opcao: 'superficial', label: 'Superficial', total: 2, posicao: 1 },
        {
          opcao: 'intermediaria',
          label: 'Intermediária',
          total: 0,
          posicao: 2,
        },
        {
          opcao: 'profunda',
          label: 'Profunda',
          total: 0,
          posicao: 3,
        },
      ],
    },
  ],
  pacientes: {
    data: [pacient(1, 'Ana'), pacient(2, 'Bia')],
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 2,
  },
}

function respond(body: unknown, status = 200) {
  return { ok: status < 400, status, json: async () => body }
}

afterEach(() => {
  vi.unstubAllGlobals()
})

async function signIn(routes: Record<string, unknown>) {
  const fetchMock = vi.fn(async (url: string, init?: RequestInit) => {
    const key = `${init?.method ?? 'GET'} ${url}`
    if (key === 'GET /api/v1/auth/csrf') return respond({ token: 'csrf' })
    if (key === 'GET /api/v1/auth/user')
      return respond({
        name: 'Maria',
        email: 'm@example.com',
        csrf_token: 'csrf',
      })
    if (key === 'GET /api/v1/pacient-tipos') return respond(tipos)
    return respond(routes[key] ?? {})
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(App)
  await flushPromises()
  return { wrapper, fetchMock }
}

it('shows the doctor dashboard with grouped rankings and evaluated pacients', async () => {
  const { wrapper } = await signIn({ 'GET /api/v1/dashboard': dashboard })

  const ranking = wrapper.get('[aria-label="Ranking por tipo"]').findAll('li')
  expect(ranking).toHaveLength(8)
  expect(ranking[0].text()).toContain('1º')
  expect(ranking[0].text()).toContain('1')
  const pacients = wrapper
    .get('[aria-label="Pacientes por avaliação"]')
    .findAll('li')
  expect(pacients.map((item) => item.text())).toEqual([
    expect.stringContaining('Ana'),
    expect.stringContaining('Bia'),
  ])
  wrapper.unmount()
})

it('registers a pacient with an initial evaluation and opens its center', async () => {
  const created = pacient(3, 'Caio')
  const { wrapper, fetchMock } = await signIn({
    'GET /api/v1/dashboard': dashboard,
    'GET /api/v1/pacients': {
      data: [],
      current_page: 1,
      last_page: 1,
      per_page: 20,
      total: 0,
    },
    'POST /api/v1/pacients': created,
  })
  const nav = wrapper.get('.app-nav').findAll('button')
  await nav[1].trigger('click')
  await flushPromises()

  await wrapper
    .get('.pacient-manager-list > .panel-actions button')
    .trigger('click')
  await wrapper.get('#pacient-name').setValue('Caio')
  await wrapper.get('#pacient-age').setValue('8')
  await wrapper.get('#pacient-tipo-tipo_a').setValue('3')
  await wrapper.get('#pacient-tipo-tipo_b').setValue('nao')
  await wrapper.get('#pacient-tipo-tipo_c').setValue('intermediaria')
  await wrapper.get('.pacient-manager-editor > .panel-form').trigger('submit')
  await flushPromises()

  const post = fetchMock.mock.calls.find(
    ([, init]) => init?.method === 'POST' && init.body,
  )
  const init = post?.[1] as RequestInit
  expect(JSON.parse(String(init.body))).toMatchObject({
    name: 'Caio',
    age: 8,
    observation: null,
    avaliacao: {
      tipos: [
        { tipo: 'tipo_a', opcao: '3' },
        { tipo: 'tipo_b', opcao: 'nao' },
        { tipo: 'tipo_c', opcao: 'intermediaria' },
      ],
    },
  })
  expect((init.headers as Record<string, string>)['X-CSRF-TOKEN']).toBe('csrf')
  expect(wrapper.get('#pacient-central-title').text()).toBe('Caio')
  expect(wrapper.find('#pacient-name').exists()).toBe(false)
  wrapper.unmount()
})

it('loads another patient management page', async () => {
  const { wrapper, fetchMock } = await signIn({
    'GET /api/v1/dashboard': dashboard,
    'GET /api/v1/pacients': {
      data: [pacient(1, 'Ana')],
      current_page: 1,
      last_page: 2,
      per_page: 1,
      total: 2,
    },
    'GET /api/v1/pacients?page=2': {
      data: [pacient(2, 'Bia')],
      current_page: 2,
      last_page: 2,
      per_page: 1,
      total: 2,
    },
  })
  const nav = wrapper.get('.app-nav').findAll('button')
  await nav[1].trigger('click')
  await flushPromises()

  await wrapper
    .get('[aria-label="Paginação de pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  expect(
    fetchMock.mock.calls.some(([url]) => url === '/api/v1/pacients?page=2'),
  ).toBe(true)
  expect(wrapper.get('[aria-label="Lista de pacientes"]').text()).toContain(
    'Bia',
  )
  wrapper.unmount()
})
