import { describe, expect, it } from 'vitest'
import { findConflicts, formatDeparture, formatSlot, groupByDay, type Timed } from './schedule'

const PARIS = 'Europe/Paris'
const step = (starts_at: string, ends_at: string | null = null, travel_minutes: number | null = null): Timed => ({
  starts_at,
  ends_at,
  travel_minutes,
})

describe('planning', () => {
  it('range une etape dans le jour du lieu, y compris apres minuit', () => {
    const days = groupByDay(
      // 23h00 samedi, puis 00h30 dimanche a Paris, encore samedi en UTC.
      [step('2027-06-12T21:00:00Z'), step('2027-06-12T22:30:00Z'), step('2027-06-13T08:00:00Z')],
      PARIS,
    )

    expect(days.map(({ title, items }) => [title, items.length])).toEqual([
      ['samedi 12 juin', 1],
      ['dimanche 13 juin', 2],
    ])
  })

  it('precise le jour de fin seulement s\'il differe', () => {
    expect(formatSlot(step('2027-06-12T07:00:00Z'), PARIS)).toBe('09:00')
    expect(formatSlot(step('2027-06-12T07:00:00Z', '2027-06-12T08:00:00Z'), PARIS)).toBe('09:00 – 10:00')
    expect(formatSlot(step('2027-06-12T21:00:00Z', '2027-06-13T00:00:00Z'), PARIS)).toBe('23:00 – dim. 02:00')
  })

  it('deduit le trajet de l\'heure de depart', () => {
    expect(formatDeparture(step('2027-06-12T08:00:00Z', null, 45), PARIS)).toBe('09:15')
  })

  it('signale les chevauchements, trajet compris', () => {
    const long = step('2027-06-12T07:00:00Z', '2027-06-12T12:00:00Z')
    const inside = step('2027-06-12T08:00:00Z', '2027-06-12T09:00:00Z')
    const afterInside = step('2027-06-12T10:00:00Z')
    const tooClose = step('2027-06-12T12:15:00Z', null, 30)
    const fine = step('2027-06-12T13:00:00Z', null, 30)

    expect([...findConflicts([long, inside, afterInside, tooClose, fine])]).toEqual([inside, afterInside, tooClose])
  })
})
