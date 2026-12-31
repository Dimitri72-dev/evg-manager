import { expect } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

test('organiser un covoiturage sans jamais attribuer deux fois la derniere place', async ({ page }) => {
  test.setTimeout(90_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`

  await page.goto(eventUrl)
  await page.getByRole('link', { name: 'Voir les trajets' }).click()
  await page.getByRole('link', { name: 'Ajouter un trajet' }).click()
  await page.getByLabel('Nom du trajet').fill("Voiture d'Alice")
  await page.getByLabel('Conducteur').selectOption('Alice')
  await page.getByLabel('Places pour les passagers').fill('1')
  await page.getByLabel('Point de rendez-vous').fill('Devant la gare')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('0 sur 1')).toBeVisible()

  // Trois participants confirment, puis demandent la meme place au meme moment.
  const guests = []
  for (const name of ['Zoé', 'Yann', 'Xavier']) {
    const guest = await openGuest(page, eventUrl, name)
    await expect(guest.getByText('Confirme ta venue pour réserver une place.')).toBeVisible()
    await guest.getByRole('button', { name: 'Je viens !' }).click()
    await expect(guest.getByRole('button', { name: 'Prendre une place' })).toBeVisible()
    guests.push(guest)
  }
  const { data } = await callApi<{ data: { trips: { id: string }[] } }>(page, 'GET', `/events/${event.id}/trips`)
  const seat = `/guest/trips/${data.trips[0]!.id}/seat`
  for (let round = 0; round < 5; round++) {
    const results = await Promise.allSettled(guests.map((guest) => callApi(guest, 'PUT', seat)))
    expect(results.filter(({ status }) => status === 'fulfilled')).toHaveLength(1)
    await Promise.all(guests.map((guest) => callApi(guest, 'DELETE', seat)))
  }

  // Le premier prend la place ; le suivant, dont la page est ancienne, est prevenu.
  const [first, second] = guests
  await first!.getByRole('button', { name: 'Prendre une place' }).click()
  await expect(first!.getByText('Tu as une place dans ce véhicule.')).toBeVisible()
  await second!.getByRole('button', { name: 'Prendre une place' }).click()
  await expect(second!.getByText("Il n'y a plus de place dans ce véhicule.")).toBeVisible()
  await expect(second!.getByText('Complet')).toBeVisible()

  await page.goto(`${eventUrl}/transport`)
  await expect(page.getByText('1 sur 1')).toBeVisible()
  await page.getByRole('link', { name: /Gérer/ }).click()
  await page.getByRole('button', { name: 'Retirer Zoé' }).click()
  await expect(page.getByText('Aucun passager.')).toBeVisible()
})
