import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, expect, it, vi } from 'vitest'
import ThemeSelector from '../components/ThemeSelector.vue'

beforeEach(() => {
  window.localStorage.clear()
})

afterEach(() => {
  vi.restoreAllMocks()
  window.localStorage.clear()
  delete document.documentElement.dataset.theme
})

it('starts in light mode and remembers the chosen theme on remount', async () => {
  const wrapper = mount(ThemeSelector)
  expect(document.documentElement.dataset.theme).toBe('light')
  expect(wrapper.get('button').attributes('aria-pressed')).toBe('false')
  expect(wrapper.get('button').attributes('aria-label')).toBe(
    'Ativar tema escuro',
  )

  await wrapper.get('button').trigger('click')
  expect(document.documentElement.dataset.theme).toBe('dark')
  expect(wrapper.get('button').attributes('aria-pressed')).toBe('true')
  expect(wrapper.get('button').attributes('aria-label')).toBe(
    'Ativar tema claro',
  )
  expect(window.localStorage.getItem('micro-diagnosis-theme')).toBe('dark')
  wrapper.unmount()

  const remounted = mount(ThemeSelector)
  expect(document.documentElement.dataset.theme).toBe('dark')
  expect(remounted.get('button').attributes('aria-pressed')).toBe('true')
  await remounted.get('button').trigger('click')
  expect(document.documentElement.dataset.theme).toBe('light')
  expect(window.localStorage.getItem('micro-diagnosis-theme')).toBe('light')
  remounted.unmount()
})

it('uses light mode and warns when the saved theme is invalid', () => {
  window.localStorage.setItem('micro-diagnosis-theme', 'invalid')
  const wrapper = mount(ThemeSelector)

  expect(document.documentElement.dataset.theme).toBe('light')
  expect(wrapper.get('[role="status"]').text()).toContain('preferência de tema')
  wrapper.unmount()
})

it('warns when reading the preference fails', () => {
  vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
    throw new Error('Storage unavailable')
  })
  const wrapper = mount(ThemeSelector)

  expect(document.documentElement.dataset.theme).toBe('light')
  expect(wrapper.get('[role="status"]').text()).toContain('preferência de tema')
  wrapper.unmount()
})

it('keeps the selected theme for the session when saving fails', async () => {
  vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
    throw new Error('Storage unavailable')
  })
  const wrapper = mount(ThemeSelector)

  await wrapper.get('button').trigger('click')
  expect(document.documentElement.dataset.theme).toBe('dark')
  expect(wrapper.get('button').attributes('aria-pressed')).toBe('true')
  expect(wrapper.get('[role="status"]').text()).toContain('preferência de tema')
  wrapper.unmount()
})
