import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import WalkInForm from './WalkInForm.vue'
import { api } from '../../lib/api'

vi.mock('../../lib/api', () => ({
  api: { post: vi.fn() },
  errorMessage: (e) => e?.message ?? 'Terjadi kesalahan.',
  fieldErrors: (e) => e?.response?.data?.errors ?? {},
}))

const location = {
  id: 2,
  counters: [
    {
      id: 4,
      services: [
        { id: 10, name: 'Potong Rambut', prefix: 'A' },
        { id: 11, name: 'Cukur Jenggot', prefix: 'B' },
      ],
    },
    { id: 6, services: [{ id: 10, name: 'Potong Rambut', prefix: 'A' }] },
  ],
}

function mountForm() {
  return mount(WalkInForm, {
    props: { location },
    global: { stubs: { RouterLink: true } },
  })
}

describe('WalkInForm', () => {
  beforeEach(() => {
    api.post.mockReset()
  })

  it('lists each service once, sorted by name', () => {
    const wrapper = mountForm()
    const options = wrapper.findAll('#walkin-service option').map((option) => option.text())

    expect(options).toEqual(['B · Cukur Jenggot', 'A · Potong Rambut'])
  })

  it('sends a priority walk-in ticket and shows its code', async () => {
    api.post.mockResolvedValue({
      data: {
        data: {
          code: 'A007',
          guest_name: 'Pak Budi',
          service: { name: 'Potong Rambut' },
          public_token: 'token-123',
        },
      },
    })
    const wrapper = mountForm()

    await wrapper.find('#walkin-service').setValue(10)
    await wrapper.find('#walkin-name').setValue('Pak Budi')
    await wrapper.find('input[type="checkbox"]').setValue(true)
    await wrapper.find('#walkin-reason').setValue('pregnant')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/staff/locations/2/tickets', {
      service_id: 10,
      guest_name: 'Pak Budi',
      guest_phone: null,
      is_priority: true,
      priority_reason: 'pregnant',
    })
    expect(wrapper.text()).toContain('A007')
    expect(wrapper.emitted('created')[0][0].code).toBe('A007')
    expect(wrapper.find('#walkin-name').element.value).toBe('')
  })

  it('shows validation errors under the fields', async () => {
    api.post.mockRejectedValue({
      response: { status: 422, data: { errors: { guest_name: ['Nama wajib diisi.'] } } },
    })
    const wrapper = mountForm()

    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(wrapper.text()).toContain('Nama wajib diisi.')
  })
})