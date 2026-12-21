import { describe, expect, it } from 'vitest'
import { PRIORITY_REASON_LABELS, RESERVATION_STATUS_LABELS } from './labels'

describe('labels', () => {
  it('has a label for every priority reason the API accepts', () => {
    // Harus sama dengan Ticket::PRIORITY_REASONS di backend.
    expect(Object.keys(PRIORITY_REASON_LABELS)).toEqual(['elderly', 'disability', 'pregnant', 'other'])
  })

  it('has a label for every reservation status', () => {
    expect(Object.keys(RESERVATION_STATUS_LABELS)).toEqual([
      'booked',
      'checked_in',
      'completed',
      'cancelled',
      'no_show',
    ])
  })
})