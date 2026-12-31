import { expect } from '@playwright/test'
import { callApi, signUp, test } from './support'

test('ajouter une tache, la confier, voir le retard puis la terminer', async ({ page }) => {
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })

  await page.goto(`/evenements/${event.id}`)
  await page.getByRole('link', { name: 'Voir les tâches' }).click()
  await page.getByLabel('Nouvelle tâche').fill('Louer un van')
  await page.getByRole('button', { name: 'Ajouter' }).click()
  await page.getByRole('link', { name: 'Louer un van' }).click()
  await page.getByLabel('Responsable').selectOption('Alice (vous)')
  await page.getByLabel('Échéance').fill('2020-01-31')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('link', { name: /Louer un van/ })).toContainText('En retard, prévue le 31 janvier 2020')

  await page.goto(`/evenements/${event.id}`)
  await expect(page.getByText('1 tâche en retard')).toBeVisible()
  await page.getByRole('link', { name: 'Voir les tâches' }).click()
  await page.getByRole('checkbox', { name: 'Terminer : Louer un van' }).click()
  await expect(page.getByText('Tout est fait, bravo !')).toBeVisible()
  await page.goto(`/evenements/${event.id}`)
  await expect(page.getByText('1 tâche terminée sur 1')).toBeVisible()
  await expect(page.getByText(/en retard/)).toHaveCount(0)
})
