import { expect, it } from 'vitest'
import { safeRedirect } from './safeRedirect'

it.each([
  ['/compte?x=1', '/compte?x=1'],
  ['//pirate.example', '/'],
  ['/\\pirate.example', '/'],
  ['https://pirate.example', '/'],
  ['javascript:alert(1)', '/'],
  [undefined, '/'],
  [['/compte'], '/'],
])('safeRedirect(%j) renvoie %s', (target, expected) => {
  expect(safeRedirect(target)).toBe(expected)
})
