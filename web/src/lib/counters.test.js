import { describe, expect, it } from 'vitest'
import { counterStatus, holderId, holderName, isHeldBy, unitLabel } from './counters'

describe('counterStatus', () => {
  it('maps known statuses to Indonesian labels', () => {
    expect(counterStatus({ status: 'open' }).label).toBe('Buka')
    expect(counterStatus({ status: 'paused' }).label).toBe('Dijeda')
    expect(counterStatus({ status: 'closed' }).label).toBe('Tutup')
  })

  it('treats an unknown or missing status as closed', () => {
    expect(counterStatus({ status: 'broken' }).label).toBe('Tutup')
    expect(counterStatus(null).label).toBe('Tutup')
  })
})

describe('holder', () => {
  it('reads the holder from current_staff or current_staff_id', () => {
    expect(holderId({ current_staff: { id: '7', name: 'Dewi' } })).toBe(7)
    expect(holderId({ current_staff_id: 3 })).toBe(3)
    expect(holderName({ current_staff: { id: 7, name: 'Dewi' } })).toBe('Dewi')
  })

  it('returns null when nobody holds the counter', () => {
    expect(holderId({ current_staff: null })).toBeNull()
    expect(holderName({})).toBeNull()
  })
})

describe('isHeldBy', () => {
  it('compares ids even when one side is a string', () => {
    const counter = { current_staff: { id: '7' } }
    expect(isHeldBy(counter, { id: 7 })).toBe(true)
    expect(isHeldBy(counter, { id: 8 })).toBe(false)
  })

  it('is false when there is no user', () => {
    expect(isHeldBy({ current_staff: { id: 7 } }, null)).toBe(false)
  })
})

describe('unitLabel', () => {
  it('lowercases the unit label and defaults to loket', () => {
    expect(unitLabel({ unit_label: 'Kursi' })).toBe('kursi')
    expect(unitLabel({ unit_label: null })).toBe('loket')
    expect(unitLabel(null)).toBe('loket')
  })
})