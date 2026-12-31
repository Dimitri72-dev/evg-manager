import { expect, test, type Page } from '@playwright/test'
import { signUp } from './support'

const YEAR = new Date().getFullYear() + 1

/** Ajoute un participant, cree son lien et ouvre son espace dans un autre navigateur. */
async function openGuest(page: Page, eventUrl: string, name: string, isHonoree = false): Promise<Page> {
  await page.goto(`${eventUrl}/participants`)
  await page.getByLabel('Prénom ou surnom').fill(name)
  await page.getByRole('button', { name: 'Ajouter' }).click()
  await page.getByRole('link', { name: new RegExp(name) }).click()
  if (isHonoree) {
    await page.getByLabel("C'est le futur marié").check()
    await page.getByRole('button', { name: 'Enregistrer' }).click()
    await page.getByLabel('Je veux lui donner cet accès').check()
  }
  await page.getByRole('button', { name: 'Créer un lien' }).click()
  const guest = await (await page.context().browser()!.newContext()).newPage()
  await guest.goto(await page.getByLabel('Adresse du lien').inputValue())
  await expect(guest.getByRole('heading', { name: 'EVG de Bob' })).toBeVisible()
  return guest
}

test('construire le programme et cacher la surprise au futur marie', async ({ page }) => {
  test.setTimeout(60_000)
  await signUp(page, 'Alice')
  await page.getByRole('link', { name: 'Créer un événement' }).click()
  await page.getByLabel("Nom de l'événement").fill('EVG de Bob')
  await page.getByRole('button', { name: "Créer l'événement" }).click()
  await page.getByRole('link', { name: 'Voir les activités' }).click()
  const eventUrl = page.url().replace('/activites', '')

  // Une activite, avec un prix mal saisi puis corrige.
  await page.getByRole('link', { name: 'Ajouter une activité' }).click()
  await page.getByLabel('Nom', { exact: true }).fill('Karting surprise')
  await page.getByLabel('Prix par personne').fill('trente')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Indiquez un montant')).toBeVisible()
  await page.getByLabel('Prix par personne').fill('35,50')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText(/35,50\s€ par personne/)).toBeVisible()

  await page.getByRole('link', { name: 'Ajouter une activité' }).click()
  await page.getByLabel('Nom', { exact: true }).fill('Paintball')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await page.getByRole('button', { name: 'Monter Paintball' }).click()
  await expect(page.getByRole('listitem').first()).toContainText('Paintball')

  // Le karting au planning, puis une soiree visible de tous.
  await page.getByRole('link', { name: /Karting surprise/ }).click()
  await page.getByRole('link', { name: 'Ajouter au planning' }).click()
  await expect(page.getByLabel('Activité associée')).toContainText('Karting surprise')
  await page.getByLabel('Début').fill(`${YEAR}-06-12T10:00`)
  await page.getByLabel('Fin', { exact: true }).fill(`${YEAR}-06-12T12:00`)
  await page.getByLabel('Trajet avant').fill('45')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('45 min de trajet, départ à 09:15')).toBeVisible()

  await page.getByRole('link', { name: 'Ajouter une étape' }).click()
  await page.getByLabel('Intitulé').fill('Apéro')
  await page.getByLabel('Début').fill(`${YEAR}-06-12T11:30`)
  await page.getByLabel('Visible par').selectOption('everyone')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText("Chevauche l'étape précédente")).toBeVisible()

  const zoe = await openGuest(page, eventUrl, 'Zoe')
  await expect(zoe.getByText('Karting surprise')).toBeVisible()
  await expect(zoe.getByText('Apéro')).toBeVisible()

  const bob = await openGuest(page, eventUrl, 'Bob', true)
  await expect(bob.getByText('Apéro')).toBeVisible()
  await expect(bob.getByText('Karting')).toHaveCount(0)
})
