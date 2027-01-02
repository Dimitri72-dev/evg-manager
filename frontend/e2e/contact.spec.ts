import { expect } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

test('partager un contact, et le retrouver par le sommaire', async ({ page }) => {
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', {
    name: 'EVG de Bob',
    practical_info: 'Prévoir un maillot.',
  })
  const eventUrl = `/evenements/${event.id}`
  await page.goto(eventUrl)
  await page.getByRole('link', { name: 'Voir les contacts' }).click()
  await page.getByRole('link', { name: 'Ajouter un contact' }).click()
  await page.getByLabel('Nom').fill('Paul')
  await page.getByLabel('Rôle').fill('Témoin')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Indiquez un téléphone ou une adresse email.')).toBeVisible()
  await page.getByLabel('Téléphone').fill('06 12 34 56 78')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('link', { name: 'Modifier Paul' })).toBeVisible()

  const zoe = await openGuest(page, eventUrl, 'Zoe')
  const summary = zoe.getByRole('navigation', { name: 'Sommaire' })
  await summary.getByRole('button', { name: 'Contacts' }).click()
  await expect(zoe.getByRole('heading', { name: 'Contacts utiles' })).toBeInViewport()
  await expect(zoe.getByRole('link', { name: /Appeler Paul/ })).toHaveAttribute('href', 'tel:0612345678')
  // Le sommaire ne change pas l'adresse : la page se recharge sans perdre l'acces.
  await zoe.reload()
  await expect(zoe.getByRole('heading', { name: 'Contacts utiles' })).toBeVisible()

  const bob = await openGuest(page, eventUrl, 'Bob', true)
  await expect(bob.getByText('Paul')).toHaveCount(0)
})
