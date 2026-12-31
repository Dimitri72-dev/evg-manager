import { expect } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

test("ajouter un logement, remplir une chambre et donner l'acces a qui vient", async ({ page }) => {
  test.setTimeout(60_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`
  const guest = await openGuest(page, eventUrl, 'Zoé')

  await page.goto(eventUrl)
  await page.getByRole('link', { name: "Voir l'hébergement" }).click()
  await page.getByRole('link', { name: 'Ajouter un logement' }).click()
  await page.getByLabel('Nom', { exact: true }).fill('Gîte du lac')
  await page.getByLabel('Nombre de couchages').fill('4')
  await page.getByLabel("Informations d'accès").fill('Code 1234')
  await page.getByLabel('Coordonnées du propriétaire').fill('Mme Martin')
  await page.getByRole('button', { name: 'Enregistrer' }).click()

  // Trop de monde pour un seul lit : l'API refuse, puis la chambre est agrandie.
  await page.getByRole('link', { name: 'Ajouter une chambre' }).click()
  await page.getByLabel('Nom de la chambre').fill('Chambre bleue')
  await page.getByLabel('Couchages').fill('1')
  await page.getByLabel('Zoé').check()
  await page.getByRole('checkbox', { name: 'Alice' }).check()
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText("Cette chambre n'a qu'un couchage.")).toBeVisible()
  await page.getByLabel('Couchages').fill('2')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('2 sur 2')).toBeVisible()

  // Zoe voit sa chambre tout de suite, et le code seulement apres avoir confirme.
  await guest.reload()
  await expect(guest.getByText('Ta chambre : Chambre bleue')).toBeVisible()
  await expect(guest.getByText('Code 1234')).toHaveCount(0)
  await guest.getByRole('button', { name: 'Je viens !' }).click()
  await expect(guest.getByText('Code 1234')).toBeVisible()
  await expect(guest.getByText('Mme Martin')).toHaveCount(0)
})
