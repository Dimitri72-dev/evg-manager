import { expect } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

const YEAR = new Date().getFullYear() + 1

test('proposer des dates, recueillir les disponibilites et retenir la meilleure', async ({ page }) => {
  test.setTimeout(60_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`

  await page.goto(eventUrl)
  await page.getByRole('link', { name: 'Voir les disponibilités' }).click()
  for (const day of ['05', '12']) {
    await page.getByLabel('Premier jour').fill(`${YEAR}-06-${day}`)
    await page.getByRole('button', { name: 'Proposer' }).click()
    await expect(page.getByRole('article').filter({ hasText: `${Number(day)} juin` })).toBeVisible()
  }

  const guest = await openGuest(page, eventUrl, 'Zoé')
  await guest.getByRole('group', { name: / 5 juin/ }).getByRole('button', { name: 'Non' }).click()
  await expect(guest.getByText("C'est noté.")).toBeVisible()
  const second = guest.getByRole('group', { name: / 12 juin/ })
  await second.getByRole('button', { name: 'Oui' }).click()
  await expect(second.getByRole('button', { name: 'Oui' })).toHaveAttribute('aria-pressed', 'true')

  await page.goto(`${eventUrl}/disponibilites`)
  const best = page.getByRole('article').filter({ hasText: 'Meilleure date' })
  await expect(best).toContainText('12 juin')
  await expect(best).toContainText('Zoé')
  await best.getByRole('link', { name: 'Retenir cette date' }).click()
  await expect(page.getByLabel('Début')).toHaveValue(`${YEAR}-06-12T09:00`)
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('heading', { name: 'EVG de Bob' })).toBeVisible()

  await guest.reload()
  await expect(guest.getByText(/12 juin/)).toBeVisible()
  await expect(guest.getByText('Quand es-tu libre ?')).toHaveCount(0)
})
