import { expect } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

test('voter, changer d\'avis, garder un vote anonyme secret puis clore', async ({ page }) => {
  test.setTimeout(60_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`

  // Un sondage nominatif, puis un sondage anonyme.
  for (const [question, anonymous] of [
    ['Quel restaurant ?', false],
    ['Quel gage pour Bob ?', true],
  ] as const) {
    await page.goto(`${eventUrl}/sondages`)
    await page.getByRole('link', { name: 'Créer un sondage' }).click()
    await page.getByLabel('Question').fill(question)
    await page.getByLabel('Réponses proposées').fill('Le premier\nLe second')
    await page.getByLabel('Vote anonyme').setChecked(anonymous)
    await page.getByRole('button', { name: 'Enregistrer' }).click()
    await expect(page.getByRole('heading', { name: question })).toBeVisible()
  }

  const guest = await openGuest(page, eventUrl, 'Zoé')
  const open = guest.getByRole('article').filter({ hasText: 'Quel restaurant ?' })
  await open.getByLabel('Le premier').check()
  await open.getByRole('button', { name: 'Voter' }).click()
  await expect(open.getByText('Vote enregistré.')).toBeVisible()
  await open.getByLabel('Le second').check()
  await open.getByRole('button', { name: 'Modifier mon vote' }).click()
  await expect(open.locator('fieldset > div').nth(1)).toContainText('1 voix')

  const secret = guest.getByRole('article').filter({ hasText: 'Quel gage pour Bob ?' })
  await secret.getByLabel('Le premier').check()
  await secret.getByRole('button', { name: 'Voter' }).click()
  await expect(secret.getByText('Vote déjà enregistré.')).toBeVisible()
  await expect(secret.getByLabel('Le premier')).not.toBeChecked()

  // L'organisatrice voit qui a vote au premier, et seulement le nombre de votants au second.
  await page.goto(`${eventUrl}/sondages`)
  await expect(page.getByRole('article').filter({ hasText: 'Quel restaurant ?' })).toContainText('Zoé')
  const managed = page.getByRole('article').filter({ hasText: 'Quel gage pour Bob ?' })
  await expect(managed).toContainText('1 votant')
  await expect(managed).not.toContainText('Zoé')
  await managed.getByRole('link', { name: 'Gérer ce sondage' }).click()
  await page.getByRole('button', { name: 'Clore le sondage…' }).click()
  await page.getByRole('button', { name: 'Clore maintenant' }).click()
  await expect(managed).toContainText('Moins de 3 votants')

  await guest.reload()
  await expect(secret).toContainText('Clos')
  await expect(secret.getByRole('button', { name: 'Voter' })).toHaveCount(0)
})
