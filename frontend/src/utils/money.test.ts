import { describe, expect, it } from 'vitest'
import { formatCents, parseEuros, toEurosInput } from './money'

describe('parseEuros', () => {
  it.each([
    ['', null],
    ['25', 2500],
    ['25,5', 2550],
    ['25.05', 2505],
    ['1 250,99 €', 125099],
    ['0,29', 29],
    ['abc', undefined],
    ['-5', undefined],
    ['1,234', undefined],
  ])('"%s" donne %s', (input, expected) => {
    expect(parseEuros(input)).toBe(expected)
  })
})

it('presente un montant et le relit sans perte', () => {
  expect(toEurosInput(2505)).toBe('25,05')
  expect(toEurosInput(2500)).toBe('25')
  expect(toEurosInput(null)).toBe('')
  expect(parseEuros(toEurosInput(125099))).toBe(125099)
  expect(formatCents(2550, 'EUR')).toMatch(/^25,50\s€$/)
})
