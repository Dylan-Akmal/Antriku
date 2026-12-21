import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import WaitingList from './WaitingList.vue'
import { api } from '../../lib/api'

vi.mock('../../lib/api', () => ({
  api: { get: vi.fn(), post: vi.fn() },
  errorMessage: (e) => e?.message ?? 'Terjadi kesalahan.',
}))

const tickets = [
  {
    id: 1,
    code: 'A001',
    service: { name: 'Potong Rambut' },
    guest_name: 'Pak Budi',
    is_priority: false,
    priority_reason: null,
    source: 'walk_in',
    taken_at: null,
  },
  {
    id: 2,
    code: 'A002',
    service: { name: 'Potong Rambut' },
    guest_name: 'Bu Siti',
    is_priority: true,
    priority_reason: 'elderly',
    source: 'web',
    taken_at: null,
  },
]

function findButton(wrapper, text) {
  return wrapper.findAll('button').find((button) => button.text() === text)
}

describe('WaitingList', () => {
  beforeEach(() => {
    api.get.mockReset()
    api.post.mockReset()
    api.get.mockResolvedValue({ data: { data: tickets } })
  })

  it('lists waiting tickets with walk-in and priority badges', async () => {
    const wrapper = mount(WaitingList, { props: { locationId: 2 } })
    await flushPromises()

    expect(api.get).toHaveBeenCalledWith('/staff/locations/2/waiting')
    expect(wrapper.text()).toContain('2 menunggu')
    expect(wrapper.text()).toContain('A001')
    expect(wrapper.text()).toContain('Walk-in')
    expect(wrapper.text()).toContain('Prioritas · Lansia')
  })

  it('shows an empty state when nobody is waiting', async () => {
    api.get.mockResolvedValue({ data: { data: [] } })
    const wrapper = mount(WaitingList, { props: { locationId: 2 } })
    await flushPromises()

    expect(wrapper.text()).toContain('Tidak ada antrean yang menunggu.')
  })

  it('marks a ticket as priority with the chosen reason', async () => {
    api.post.mockResolvedValue({ data: { message: 'A001 dijadikan antrean prioritas.' } })
    const wrapper = mount(WaitingList, { props: { locationId: 2 } })
    await flushPromises()

    await findButton(wrapper, 'Jadikan prioritas').trigger('click')
    await wrapper.find('select').setValue('pregnant')
    await findButton(wrapper, 'Simpan').trigger('click')
    await flushPromises()

    expect(api.post).toHaveBeenCalledWith('/staff/tickets/1/priority', { priority_reason: 'pregnant' })
    expect(wrapper.text()).toContain('A001 dijadikan antrean prioritas.')
  })

  it('reloads the list when the version prop changes', async () => {
    const wrapper = mount(WaitingList, { props: { locationId: 2, version: 0 } })
    await flushPromises()

    await wrapper.setProps({ version: 1 })
    await flushPromises()

    expect(api.get).toHaveBeenCalledTimes(2)
  })
})