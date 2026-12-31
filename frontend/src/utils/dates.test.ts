import { describe, expect, it } from 'vitest'
import { formatPeriod, toLocalInput } from './dates'

describe('toLocalInput', () => {
  it.each([
    ['2027-06-12T07:00:00Z', 'Europe/Paris', '2027-06-12T09:00'],
    ['2027-01-16T08:00:00Z', 'Europe/Paris', '2027-01-16T09:00'],
    ['2027-06-11T22:00:00Z', 'Europe/Paris', '2027-06-12T00:00'],
    [null, 'Europe/Paris', ''],
  ])('%s a %s donne %s', (iso, zone, expected) => {
    expect(toLocalInput(iso, zone)).toBe(expected)
  })
})

describe('formatPeriod', () => {
  it('affiche les heures du lieu', () => {
    expect(formatPeriod('2027-06-12T07:00:00Z', null, 'Europe/Paris')).toMatch(/12 juin 2027.*09:00/)
  })

  it('ne repete pas le jour quand la fin est le meme jour', () => {
    const text = formatPeriod('2027-06-12T07:00:00Z', '2027-06-12T21:00:00Z', 'Europe/Paris')

    expect(text).toMatch(/09:00.*23:00/)
    expect(text.match(/juin/g)).toHaveLength(1)
  })
})
