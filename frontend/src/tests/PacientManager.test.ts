import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, expect, it, vi } from 'vitest'
import PacientManager from '../components/PacientManager.vue'

const firstPage = {
  data: [{ id: 1, name: 'Ana', age: 30, observation: null, tipo: 'um' }],
  current_page: 1,
  last_page: 2,
  per_page: 1,
  total: 2,
}

afterEach(() => {
  vi.unstubAllGlobals()
})

it('keeps the current list visible and retries a failed patient page', async () => {
  let attempts = 0
  vi.stubGlobal(
    'fetch',
    vi.fn(async (url: string) => {
      if (!url.endsWith('page=2')) {
        return {
          ok: true,
          status: 200,
          json: async () => firstPage,
        }
      }
      attempts += 1
      return attempts === 1
        ? { ok: false, status: 500 }
        : {
            ok: true,
            status: 200,
            json: async () => ({
              ...firstPage,
              data: [
                {
                  id: 2,
                  name: 'Bia',
                  age: 41,
                  observation: null,
                  tipo: 'dois',
                },
              ],
              current_page: 2,
            }),
          }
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
