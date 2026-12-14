// @vitest-environment jsdom
import { createApp } from 'vue'
import { afterEach, expect, it, vi } from 'vitest'
import App from './App.vue'

let app
let element

function mountApp() {
  element = document.createElement('div')
  document.body.appendChild(element)
  app = createApp(App)
  app.mount(element)
  return element
}

afterEach(() => {
  app?.unmount()
  element?.remove()
  vi.unstubAllGlobals()
  vi.unstubAllEnvs()
})

it('shows loading before displaying a successful health response', async () => {
  vi.stubEnv('VITE_API_BASE_URL', '')
  let resolveFetch
  const fetchMock = vi.fn(() => new Promise((resolve) => { resolveFetch = resolve }))
  vi.stubGlobal('fetch', fetchMock)
  const view = mountApp()

  expect(view.querySelector('[role="status"]').textContent).toContain('Checking')
  expect(fetchMock).toHaveBeenCalledWith('http://localhost:8000/api/v1/health')

  resolveFetch({ ok: true, json: async () => ({ status: 'healthy' }) })
  await vi.waitFor(() => expect(view.querySelector('[role="status"]').textContent).toContain('succeeded'))
  expect(view.querySelector('pre').textContent).toContain('"status": "healthy"')
})

it('uses a configured base URL without duplicating trailing slashes', async () => {
  vi.stubEnv('VITE_API_BASE_URL', 'https://api.example.test/v1///')
  const fetchMock = vi.fn().mockResolvedValue({ ok: true, json: async () => ({}) })
  vi.stubGlobal('fetch', fetchMock)
  mountApp()
  expect(fetchMock).toHaveBeenCalledWith('https://api.example.test/v1/health')
})

it('shows an error for an unsuccessful HTTP response', async () => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: false, status: 503 }))
  const view = mountApp()
  await vi.waitFor(() => expect(view.querySelector('[role="alert"]')?.textContent).toContain('HTTP 503'))
})

it('shows an error when the request fails', async () => {
  vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('Network unavailable')))
  const view = mountApp()
  await vi.waitFor(() => expect(view.querySelector('[role="alert"]')?.textContent).toContain('Network unavailable'))
})

it('shows an error when the response is not valid JSON', async () => {
  vi.stubGlobal('fetch', vi.fn().mockResolvedValue({
    ok: true,
    json: async () => { throw new Error('Invalid JSON') },
  }))
  const view = mountApp()
  await vi.waitFor(() => expect(view.querySelector('[role="alert"]')?.textContent).toContain('Invalid JSON'))
})
