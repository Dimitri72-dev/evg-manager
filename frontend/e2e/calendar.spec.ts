import { readFile } from 'node:fs/promises'
import { expect, type Page } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

const DAY = `${new Date().getFullYear() + 1}-06-12`

/** Telecharge un fichier par son lien et renvoie son nom et son contenu. */
async function download(page: Page, link: string): Promise<{ name: string; content: string }> {
  const [file] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: link }).click()])
  return { name: file.suggestedFilename(), content: await readFile(await file.path(), 'utf8') }
}

test('deplacer une etape dans le calendrier, puis telecharger le planning sans devoiler la surprise', async ({ page }) => {
  test.setTimeout(60_000)
  const blocked: string[] = []
  page.on('console', (message) => /Content Security Policy/.test(message.text()) && blocked.push(message.text()))
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`
  for (const step of [
    { title: 'Karting surprise', starts_at: `${DAY}T10:00`, ends_at: `${DAY}T11:00`, visibility: 'participants' },
    { title: 'Apéro', starts_at: `${DAY}T14:00`, visibility: 'everyone' },
  ]) {
    await callApi(page, 'POST', `/events/${event.id}/planning`, step)
  }

  await page.goto(`${eventUrl}/planning`)
  await page.getByRole('button', { name: 'Calendrier' }).click()
  const karting = page.getByText('Karting surprise')
  await karting.scrollIntoViewIfNeeded()
  const box = (await karting.boundingBox())!
  await page.mouse.move(box.x + 10, box.y + 5)
  await page.mouse.down()
  await page.mouse.move(box.x + 10, box.y + 40, { steps: 5 })
  await page.mouse.move(box.x + 10, box.y + 65, { steps: 5 })
  await page.mouse.up()
  await expect(page.getByText(/« Karting surprise » est maintenant prévu/)).toBeVisible()

  // Le deplacement est enregistre, la duree conservee, et le calendrier retrouve apres modification.
  await page.getByText('Karting surprise', { exact: true }).click()
  const start = await page.getByLabel('Début').inputValue()
  expect(start > `${DAY}T10:00` && start < `${DAY}T14:00`).toBe(true)
  await page.getByLabel('Début').fill(`${DAY}T09:00`)
  await page.getByLabel('Fin', { exact: true }).fill(`${DAY}T10:30`)
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('button', { name: 'Calendrier' })).toHaveAttribute('aria-pressed', 'true')
  await page.getByRole('button', { name: 'Liste' }).click()
  await expect(page.getByText('09:00 – 10:30')).toBeVisible()

  const ics = await download(page, 'Ajouter à mon agenda')
  expect(ics.name).toBe('evg-de-bob-participants.ics')
  expect(ics.content).toContain('SUMMARY:Karting surprise')
  await page.getByLabel('Pour qui ?').selectOption('everyone')
  expect((await download(page, 'Ajouter à mon agenda')).content).not.toContain('Karting')
  expect((await download(page, 'Télécharger en PDF')).content).toMatch(/^%PDF-/)

  const bob = await openGuest(page, eventUrl, 'Bob', true)
  const own = await download(bob, 'Ajouter à mon agenda')
  expect(own.name).toBe('evg-de-bob.ics')
  expect(own.content).toContain('SUMMARY:Apéro')
  expect(own.content).not.toContain('Karting')
  expect(blocked).toEqual([])
})
