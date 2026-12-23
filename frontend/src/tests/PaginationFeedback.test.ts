import { mount } from '@vue/test-utils'
import { expect, it } from 'vitest'
import PaginationFeedback from '../components/PaginationFeedback.vue'

it('distinguishes initial and background loading states', () => {
  const initial = mount(PaginationFeedback, {
    props: { loading: true, error: '', initial: true },
  })
  const refreshing = mount(PaginationFeedback, {
    props: { loading: true, error: '' },
  })

  expect(initial.get('[role="status"]').text()).toBe('Carregando pacientes…')
  expect(refreshing.get('[role="status"]').text()).toBe('Atualizando a lista…')
})

it('shows an accessible error and emits retry', async () => {
  const wrapper = mount(PaginationFeedback, {
    props: { loading: false, error: 'Falha ao buscar a página.' },
  })

  expect(wrapper.get('[role="alert"]').text()).toBe('Falha ao buscar a página.')
  await wrapper.get('button').trigger('click')
  expect(wrapper.emitted('retry')).toHaveLength(1)
})
