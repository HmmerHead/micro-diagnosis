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

it('highlights and fills the patient currently being edited', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async () => ({
      ok: true,
      status: 200,
      json: async () => firstPage,
    })),
  )
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[0]
    .trigger('click')

  const item = wrapper.get('.panel-item-card')
  expect(item.classes()).toContain('panel-item-card-active')
  expect(item.attributes('aria-current')).toBe('true')
  expect(item.get('.pacient-editing-label').text()).toBe('Em edição')
  expect(
    item.get<HTMLButtonElement>('.panel-item-actions button').element
      .ariaPressed,
  ).toBe('true')
  expect(wrapper.get('.pacient-manager-editor h3').text()).toBe(
    'Editar paciente',
  )
  expect(wrapper.get<HTMLInputElement>('#pacient-name').element.value).toBe(
    'Ana',
  )
  expect(wrapper.get<HTMLInputElement>('#pacient-age').element.value).toBe('30')
  expect(wrapper.get<HTMLSelectElement>('#pacient-tipo').element.value).toBe(
    'um',
  )

  await wrapper
    .get('.pacient-manager-editor .panel-actions button:last-child')
    .trigger('click')

  expect(wrapper.get('.panel-item-card').classes()).not.toContain(
    'panel-item-card-active',
  )
  expect(wrapper.get('.pacient-manager-editor h3').text()).toBe('Novo paciente')
  wrapper.unmount()
})

it('only deletes a patient after explicit confirmation', async () => {
  const fetchMock = vi.fn(async (_url: string, options?: RequestInit) => {
    if (options?.method === 'DELETE') {
      return { ok: true, status: 204 }
    }
    return {
      ok: true,
      status: 200,
      json: async () => firstPage,
    }
  })
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[1]
    .trigger('click')

  const confirmation = wrapper.get('[role="alertdialog"]')
  expect(confirmation.text()).toContain('Excluir Ana?')
  expect(fetchMock).toHaveBeenCalledTimes(1)

  await confirmation.findAll('button')[0].trigger('click')
  await flushPromises()
  expect(wrapper.find('[role="alertdialog"]').exists()).toBe(false)
  expect(fetchMock).toHaveBeenCalledTimes(1)

  await wrapper
    .get('[aria-label="Lista de pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await wrapper
    .get('[role="alertdialog"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  expect(fetchMock).toHaveBeenCalledTimes(3)
  expect(fetchMock.mock.calls[1][0]).toBe('/api/v1/pacients/1')
  expect(fetchMock.mock.calls[1][1]).toMatchObject({ method: 'DELETE' })
  expect(wrapper.find('[role="alertdialog"]').exists()).toBe(false)
  wrapper.unmount()
})

it('preserves and clears patient filters while changing pages', async () => {
  const fetchMock = vi.fn(async (url: string) => ({
    ok: true,
    status: 200,
    json: async () => ({
      ...firstPage,
      current_page: url.includes('page=2') ? 2 : 1,
    }),
  }))
  vi.stubGlobal('fetch', fetchMock)
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  const filterForm = wrapper.get('form[aria-label="Filtrar pacientes"]')
  await filterForm.get('input').setValue('Ana')
  await filterForm.findAll('input[type="checkbox"]')[1].setValue(true)
  await filterForm.findAll('input[type="checkbox"]')[3].setValue(true)
  await filterForm.trigger('submit')
  await flushPromises()

  const filteredUrl = new URL(fetchMock.mock.calls[1][0], 'http://localhost')
  expect(filteredUrl.searchParams.get('name')).toBe('Ana')
  expect(filteredUrl.searchParams.getAll('tipo[]')).toEqual(['dois', 'quatro'])
  expect(filteredUrl.searchParams.has('page')).toBe(false)

  await wrapper
    .get('[aria-label="Paginação de pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  const nextPageUrl = new URL(fetchMock.mock.calls[2][0], 'http://localhost')
  expect(nextPageUrl.searchParams.get('name')).toBe('Ana')
  expect(nextPageUrl.searchParams.getAll('tipo[]')).toEqual(['dois', 'quatro'])
  expect(nextPageUrl.searchParams.get('page')).toBe('2')

  await wrapper
    .get('form[aria-label="Filtrar pacientes"]')
    .findAll('button')[1]
    .trigger('click')
  await flushPromises()

  expect(fetchMock.mock.calls[3][0]).toBe('/api/v1/pacients')
  expect(
    wrapper.get<HTMLInputElement>('form[aria-label="Filtrar pacientes"] input')
      .element.value,
  ).toBe('')
  expect(
    wrapper
      .findAll<HTMLInputElement>(
        'form[aria-label="Filtrar pacientes"] input[type="checkbox"]',
      )
      .some((checkbox) => checkbox.element.checked),
  ).toBe(false)
  wrapper.unmount()
})

it('can hide and show the filter and patient list together', async () => {
  vi.stubGlobal(
    'fetch',
    vi.fn(async () => ({
      ok: true,
      status: 200,
      json: async () => firstPage,
    })),
  )
  const wrapper = mount(PacientManager, { props: { token: 'csrf' } })
  await flushPromises()

  const toggle = wrapper.get('.collapsible-list-toggle')
  expect(toggle.attributes('aria-expanded')).toBe('true')
  expect(
    wrapper.get('.collapsible-list-content').attributes('style') ?? '',
  ).not.toContain('display: none')

  await toggle.trigger('click')

  expect(toggle.attributes('aria-expanded')).toBe('false')
  expect(
    wrapper.get('.collapsible-list-content').attributes('style'),
  ).toContain('display: none')

  await toggle.trigger('click')
  expect(
    wrapper.get('.collapsible-list-content').attributes('style') ?? '',
  ).not.toContain('display: none')
  wrapper.unmount()
})
