import { mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import App from '../App.vue'

afterEach(() => {
  vi.unstubAllGlobals()
})

it('shows accessible email and password fields and explains why login is unavailable', () => {
  const wrapper = mount(App)
  const email = wrapper.get<HTMLInputElement>('#email')
  const password = wrapper.get<HTMLInputElement>('#password')
  const button = wrapper.get<HTMLButtonElement>('form button')

  expect(wrapper.get('label[for="email"]').text()).toBe('E-mail')
  expect(email.attributes('type')).toBe('email')
  expect(email.attributes('autocomplete')).toBe('username')
  expect(wrapper.get('label[for="password"]').text()).toBe('Senha')
  expect(password.attributes('type')).toBe('password')
  expect(password.attributes('autocomplete')).toBe('current-password')
  expect(button.element.disabled).toBe(true)
  expect(
    wrapper.get(`#${button.attributes('aria-describedby')}`).text(),
  ).toContain('ainda não está disponível')
  wrapper.unmount()
})

it('does not send requests or navigate when the form is submitted', async () => {
  const fetchMock = vi.fn()
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(App)

  await wrapper.get('#email').setValue('pessoa@exemplo.com')
  await wrapper.get('#password').setValue('senha')
  await wrapper.get('form button').trigger('click')
  const submit = new Event('submit', { bubbles: true, cancelable: true })
  expect(wrapper.get('form').element.dispatchEvent(submit)).toBe(false)
  expect(fetchMock).not.toHaveBeenCalled()
  wrapper.unmount()
})
