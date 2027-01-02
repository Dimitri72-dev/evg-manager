import { readFile } from 'node:fs/promises'
import { expect, type Page } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

/** Clique sur un lien de telechargement et renvoie le fichier. */
async function download(page: Page, name: string): Promise<Buffer> {
  const [file] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name }).click()])
  return readFile(await file.path())
}

test('telecharger ses donnees et prolonger leur conservation', async ({ page }) => {
  test.setTimeout(60_000)
  const email = await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`

  const zoe = await openGuest(page, eventUrl, 'Zoe')
  expect((await download(zoe, 'Télécharger mes données')).toString()).toContain('"display_name": "Zoe"')
  await zoe.getByRole('link', { name: 'Confidentialité' }).click()
  await expect(zoe.getByRole('heading', { name: 'Quels sont vos droits ?' })).toBeVisible()

  await page.goto(`${eventUrl}/modifier`)
  // Signature d'une archive ZIP.
  expect((await download(page, 'Télécharger toutes les données')).subarray(0, 2).toString()).toBe('PK')
  await page.getByRole('button', { name: 'Conserver plus longtemps' }).click()
  await expect(page.getByText('la suppression est repoussée')).toBeVisible()

  await page.goto('/compte')
  expect((await download(page, 'Télécharger mes données')).toString()).toContain(email)
})
