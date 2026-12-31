import { expect } from '@playwright/test'
import { callApi, signUp, test } from './support'

type Created = { data: { id: string } }

test('prevoir un budget, collecter les cotisations et signaler un depassement', async ({ page, browser }) => {
  test.setTimeout(60_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<Created>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const people = `/events/${event.id}/participants`
  const { data: zoe } = await callApi<Created>(page, 'POST', people, { display_name: 'Zoe', status: 'confirmed' })
  const { url } = await callApi<{ url: string }>(page, 'POST', `${people}/${zoe.id}/access-tokens`, {})

  await page.goto(`/evenements/${event.id}`)
  await page.getByRole('link', { name: 'Voir le budget' }).click()
  await page.getByLabel('Hébergement, montant prévu').fill('200')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText(/Soit 100,00\s€ par personne, pour 2 confirmés/)).toBeVisible()

  // Sans tresorier, aucun versement n'est possible.
  await page.getByRole('link', { name: 'Voir les cotisations' }).click()
  await page.getByRole('link', { name: 'Désigner le trésorier' }).click()
  await page.getByLabel('Trésorier').selectOption('Alice')
  await expect(page.getByLabel('Trésorier')).not.toContainText('Non désigné')
  await page.goto(`/evenements/${event.id}/cotisations`)
  await page.getByLabel('Même montant pour tous').fill('100')
  await page.getByRole('button', { name: 'Appliquer aux confirmés' }).click()
  await page.getByRole('button', { name: 'Enregistrer', exact: true }).click()
  await expect(page.getByText(/Reste 100,00\s€ à verser/)).toBeVisible()

  const guest = await (await browser.newContext()).newPage()
  await guest.goto(url)
  await expect(guest.getByText(/Il te reste 100,00\s€ à verser à Alice/)).toBeVisible()

  await page.getByRole('button', { name: 'Enregistrer un versement de Zoe' }).click()
  await page.getByLabel('Montant versé par Zoe').fill('60')
  await page.getByRole('button', { name: 'Enregistrer', exact: true }).first().click()
  await expect(page.getByText(/Reste 40,00\s€ à verser/)).toBeVisible()
  await expect(page.getByText(/160,00\s€ reçus sur 200,00\s€ attendus/)).toBeVisible()

  await callApi(page, 'POST', `/events/${event.id}/expenses`, {
    label: 'Gîte',
    category: 'accommodation',
    amount_cents: 25000,
    spent_on: '2027-06-12',
    paid_by_id: zoe.id,
    split_mode: 'all',
  })
  await page.goto(`/evenements/${event.id}/budget`)
  await expect(page.getByText(/Budget dépassé de 50,00\s€/).first()).toBeVisible()
  await page.goto(`/evenements/${event.id}`)
  await expect(page.getByText(/250,00\s€ sur 200,00\s€/)).toBeVisible()
  await guest.goto('/i')
  await expect(guest.getByText(/Il te reste 40,00\s€ à verser à Alice/)).toBeVisible()
  // Une seule somme a payer : le solde n'apparait qu'a la cloture.
  await expect(guest.getByText(/Ta part des dépenses : 125,00\s€/)).toBeVisible()
  await expect(guest.getByText(/Tu dois|On te doit/)).toHaveCount(0)
})
