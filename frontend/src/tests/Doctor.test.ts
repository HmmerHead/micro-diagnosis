import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import App from '../App.vue'

const dashboard = {
  total: 2,
  ranking_por_tipo: [
    { tipo: 'quatro', label: 'Quatro', total: 2, posicao: 1 },
    { tipo: 'um', label: 'Um', total: 0, posicao: 2 },
  ],
  pacientes: [
    { id: 1, name: 'Ana', age: 30, observation: null, tipo: 'quatro' },
    { id: 2, name: 'Bia', age: 41, observation: null, tipo: 'quatro' },
  ],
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
    return respond(routes[key] ?? {})
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(App)
  await flushPromises()
  return { wrapper, fetchMock }
}

it('shows the doctor dashboard with the tipo ranking and ordered pacients', async () => {
  const { wrapper } = await signIn({ 'GET /api/v1/dashboard': dashboard })

  const ranking = wrapper.get('[aria-label="Ranking por tipo"]').findAll('li')
  expect(ranking[0].text()).toContain('1º')
  expect(ranking[0].text()).toContain('Tipo Quatro')
  const pacients = wrapper
    .get('[aria-label="Pacientes por tipo"]')
    .findAll('li')
  expect(pacients.map((item) => item.text())).toEqual([
    expect.stringContaining('Ana'),
    expect.stringContaining('Bia'),
  ])
  wrapper.unmount()
})

it('registers a pacient with its tipo and refreshes the list', async () => {
  const created = {
    id: 3,
    name: 'Caio',
    age: 8,
    observation: null,
    tipo: 'tres',
  }
  const { wrapper, fetchMock } = await signIn({
    'GET /api/v1/dashboard': dashboard,
    'GET /api/v1/pacients': [],
    'POST /api/v1/pacients': created,
  })
  const nav = wrapper.get('.app-nav').findAll('button')
  await nav[1].trigger('click')
  await flushPromises()

  await wrapper.get('#pacient-name').setValue('Caio')
  await wrapper.get('#pacient-age').setValue('8')
  await wrapper.get('#pacient-tipo').setValue('tres')
  await wrapper.get('form.panel-form').trigger('submit')
  await flushPromises()

  const post = fetchMock.mock.calls.find(
    ([, init]) => init?.method === 'POST' && init.body,
  )
  const init = post?.[1] as RequestInit
  expect(JSON.parse(String(init.body))).toEqual({
    name: 'Caio',
    age: 8,
    observation: null,
    tipo: 'tres',
  })
  expect((init.headers as Record<string, string>)['X-CSRF-TOKEN']).toBe('csrf')
  wrapper.unmount()
})
