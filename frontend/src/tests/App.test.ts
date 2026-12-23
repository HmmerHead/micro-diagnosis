import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import App from '../App.vue'

const emptyDashboard = {
  total: 0,
  ranking_por_tipo: [],
  pacientes: {
    data: [],
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
  },
}

afterEach(() => {
  vi.unstubAllGlobals()
})

it('logs in and logs out using the session CSRF token', async () => {
  const fetchMock = vi
    .fn()
    .mockResolvedValueOnce({
      ok: true,
      json: async () => ({ token: 'csrf-token' }),
    })
    .mockResolvedValueOnce({ ok: false, status: 401 })
    .mockResolvedValueOnce({
      ok: true,
      json: async () => ({
        name: 'Maria',
        email: 'maria@example.com',
        csrf_token: 'rotated-token',
      }),
    })
    .mockResolvedValueOnce({ ok: true, json: async () => emptyDashboard })
    .mockResolvedValueOnce({ ok: true })
    .mockResolvedValueOnce({
      ok: true,
      json: async () => ({ token: 'new-token' }),
    })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(App)
  await flushPromises()

  await wrapper.get('#email').setValue('maria@example.com')
  await wrapper.get('#password').setValue('senha')
  await wrapper.get('form').trigger('submit')
  await flushPromises()
  expect(wrapper.find('.login-intro').exists()).toBe(false)
  expect(wrapper.get('.login-session-logout').attributes('aria-label')).toBe(
    'Sair',
  )
  expect(wrapper.find('.app-header').exists()).toBe(false)
  expect(
    wrapper.get('.login-authenticated').findAll('.theme-selector'),
  ).toHaveLength(1)
  expect(fetchMock.mock.calls[2][1].headers['X-CSRF-TOKEN']).toBe('csrf-token')
  await wrapper.get('.login-session-logout').trigger('click')
  await flushPromises()
  expect(fetchMock.mock.calls[4][1].headers['X-CSRF-TOKEN']).toBe(
    'rotated-token',
  )
  expect(wrapper.find('form').exists()).toBe(true)
  expect(wrapper.find('.app-nav').exists()).toBe(false)
  expect(wrapper.find('.app-header').exists()).toBe(true)
  wrapper.unmount()
})

it('shows invalid credentials without exposing backend details', async () => {
  vi.stubGlobal(
    'fetch',
    vi
      .fn()
      .mockResolvedValueOnce({
        ok: true,
        json: async () => ({ token: 'csrf-token' }),
      })
      .mockResolvedValueOnce({ ok: false, status: 401 })
      .mockResolvedValueOnce({ ok: false, status: 422 }),
  )
  const wrapper = mount(App)
  await flushPromises()
  await wrapper.get('form').trigger('submit')
  await flushPromises()
  expect(wrapper.get('[role="alert"]').text()).toBe(
    'Não foi possível entrar. Verifique o e-mail e a senha ou entre em contato com o administrador.',
  )
  wrapper.unmount()
})

it('reports when the session cannot be initialized', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn().mockRejectedValue(new Error('Rede indisponível')),
  )
  const wrapper = mount(App)
  await flushPromises()
  expect(wrapper.get('[role="alert"]').text()).toContain('Rede indisponível')
  expect(wrapper.get<HTMLButtonElement>('form button').element.disabled).toBe(
    true,
  )
  wrapper.unmount()
})
