import { describe, expect, it } from 'vitest'
import { daysUntil, formatDate, fullName, parseDate, todayIso } from '../src/lib/format.js'
import { profilePayload } from '../src/lib/learner.js'

describe('format helpers', () => {
  it('reads ISO dates as calendar dates', () => {
    const d = parseDate('2026-03-09')
    expect([d.getFullYear(), d.getMonth(), d.getDate()]).toEqual([2026, 2, 9])
    expect(parseDate('09/03/2026')).toBeNull()
    expect(parseDate('')).toBeNull()
  })

  it('formats dates and shows a dash when there is none', () => {
    expect(formatDate('2026-03-09')).toMatch(/Mar/)
    expect(formatDate(null)).toBe('-')
  })

  it('counts days to a date', () => {
    const now = new Date(2026, 11, 17, 15, 30)
    expect(todayIso(now)).toBe('2026-12-17')
    expect(daysUntil('2026-12-17', now)).toBe(0)
    expect(daysUntil('2026-12-27', now)).toBe(10)
    expect(daysUntil('2026-12-10', now)).toBe(-7)
  })

  it('builds full names', () => {
    expect(fullName({ first_name: 'Jun', last_name: 'Dela Peña' })).toBe('Jun Dela Peña')
  })

  it('sends blank dates as null', () => {
    const payload = profilePayload({ first_name: 'A', last_name: 'B', iep_start: '', review_date: '2027-01-10' })
    expect(payload.iep_start).toBeNull()
    expect(payload.review_date).toBe('2027-01-10')
    expect(payload.first_name).toBe('A')
  })
})
