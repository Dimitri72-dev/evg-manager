import { describe, expect, it } from 'vitest'
import { osmLink, parseCoordinates, toCoordinatesInput } from './map'

describe('parseCoordinates', () => {
  it.each([
    ['45.8992, 6.1294', { latitude: 45.8992, longitude: 6.1294 }],
    [' -33.86;151.2 ', { latitude: -33.86, longitude: 151.2 }],
    ['45 6', { latitude: 45, longitude: 6 }],
    ['', null],
    ['Annecy', undefined],
    ['45.8992', undefined],
    ['91, 6', undefined],
    ['45, 181', undefined],
  ])('"%s"', (input, expected) => {
    expect(parseCoordinates(input)).toEqual(expected)
  })

  it('relit ce qui est affiche', () => {
    const place = { latitude: 45.899247, longitude: -6.1 }
    expect(parseCoordinates(toCoordinatesInput(place))).toEqual(place)
    expect(toCoordinatesInput({ latitude: null, longitude: null })).toBe('')
    expect(osmLink(place)).toContain('mlat=45.899247&mlon=-6.1#map=17/45.899247/-6.1')
  })
})
