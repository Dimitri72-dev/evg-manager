import { expect, type Page } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

const PIXEL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='

/** Remplace le serveur de cartes, pour ne pas solliciter celui d'OpenStreetMap, et compte les images demandees. */
async function stubTiles(page: Page): Promise<{ count: number }> {
  const requests = { count: 0 }
  await page.context().route('https://tile.openstreetmap.org/**', (route) => {
    requests.count++
    return route.fulfill({ contentType: 'image/png', body: Buffer.from(PIXEL, 'base64') })
  })
  return requests
}

test('poser un repere, puis voir la carte sans devoiler la surprise', async ({ page }) => {
  test.setTimeout(60_000)
  const blocked: string[] = []
  page.on('console', (message) => /Content Security Policy/.test(message.text()) && blocked.push(message.text()))
  const tiles = await stubTiles(page)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`
  const gite = { name: 'Gîte du lac', latitude: 45.86, longitude: 6.17, visibility: 'everyone' }
  await callApi(page, 'POST', `/events/${event.id}/accommodations`, gite)

  await page.goto(`${eventUrl}/planning/nouveau`)
  await page.getByLabel('Intitulé').fill('Karting surprise')
  await page.getByLabel('Début').fill(`${new Date().getFullYear() + 1}-06-12T10:00`)
  const field = page.getByLabel('Repère sur la carte').first()
  await field.fill('Annecy')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Indiquez une latitude')).toBeVisible()
  await field.fill('')

  // Rien ne part vers le serveur de cartes avant l'accord.
  await expect(page.getByText(/tile\.openstreetmap\.org, qui recevra/)).toBeVisible()
  expect(tiles.count).toBe(0)
  await page.getByRole('button', { name: 'Placer sur la carte' }).click()
  await page.getByRole('region', { name: 'Repère sur la carte' }).click({ position: { x: 120, y: 120 } })
  await expect(field).toHaveValue(/^\d+\.\d+, -?\d+\.\d+$/)
  expect(tiles.count).toBeGreaterThan(0)
  await expect(page.locator('.leaflet-tile-loaded').first()).toBeVisible()
  await page.getByRole('button', { name: 'Enregistrer' }).click()

  await page.getByRole('link', { name: 'Voir la carte' }).click()
  await expect(page.getByText('Karting surprise')).toBeVisible()
  await page.getByRole('button', { name: 'Afficher la carte' }).click()
  await page.getByRole('button', { name: 'Gîte du lac' }).click()
  await expect(page.locator('.leaflet-popup')).toContainText('Gîte du lac')

  const bob = await openGuest(page, eventUrl, 'Bob', true)
  await expect(bob.getByRole('link', { name: 'Ouvrir Gîte du lac dans OpenStreetMap' })).toHaveAttribute('href', /mlat=45\.86&mlon=6\.17/)
  await expect(bob.getByText('Karting')).toHaveCount(0)
  expect(blocked).toEqual([])
})
