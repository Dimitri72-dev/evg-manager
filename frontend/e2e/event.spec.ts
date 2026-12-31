import { expect } from '@playwright/test'
import { signUp, test } from './support'

// Un navigateur a l'heure de New York ne doit pas decaler les horaires de l'evenement.
test.use({ timezoneId: 'America/New_York' })

// Toujours a venir, quelle que soit la date d'execution.
const YEAR = new Date().getFullYear() + 1

test('creer, modifier et supprimer un evenement, invisible des autres', async ({ page, browser }) => {
  await signUp(page, 'Alice')
  await page.getByRole('link', { name: 'Créer un événement' }).click()
  await page.getByRole('button', { name: "Créer l'événement" }).click()
  await expect(page.getByText('Ce champ est obligatoire.')).toBeVisible()

  await page.getByLabel("Nom de l'événement").fill('EVG de Bob')
  await page.getByLabel('Fuseau horaire').selectOption('Europe/Paris')
  await page.getByLabel('Début').fill(`${YEAR}-06-12T09:00`)
  await page.getByLabel('Fin').fill(`${YEAR}-06-12T08:00`)
  await page.getByRole('button', { name: "Créer l'événement" }).click()
  await expect(page.getByText('La fin doit être après le début.')).toBeVisible()
  await page.getByLabel('Fin').fill(`${YEAR}-06-13T18:00`)
  await page.getByRole('button', { name: "Créer l'événement" }).click()
  await expect(page.getByRole('heading', { name: 'EVG de Bob' })).toBeVisible()
  await expect(page.getByText(new RegExp(`12 juin ${YEAR}.*09:00.*13 juin ${YEAR}.*18:00`))).toBeVisible()
  await expect(page.getByText(/Plus que \d+ jours/)).toBeVisible()
  await expect(page.getByText('1 participant', { exact: true })).toBeVisible()
  await expect(page.getByText('1 sur 5')).toBeVisible()
  const url = page.url()

  await page.getByRole('link', { name: "Modifier l'événement" }).click()
  await expect(page.getByLabel('Début')).toHaveValue(`${YEAR}-06-12T09:00`)
  await page.getByLabel('Lieu').fill('Annecy')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Annecy')).toBeVisible()
  await expect(page.getByText(new RegExp(`12 juin ${YEAR}.*09:00`))).toBeVisible()
  await expect(page.getByText('2 sur 5')).toBeVisible()

  const other = await (await browser.newContext()).newPage()
  await signUp(other, 'Mallory')
  await expect(other.getByText('Aucun événement')).toBeVisible()
  await other.goto(url)
  await expect(other.getByRole('alert')).toContainText('Introuvable')

  await page.getByRole('link', { name: "Modifier l'événement" }).click()
  await page.getByRole('button', { name: 'Supprimer cet événement…' }).click()
  await page.getByLabel(/Pour confirmer/).fill('EVG de Bob')
  await page.getByRole('button', { name: 'Supprimer définitivement' }).click()
  await expect(page.getByText('Aucun événement')).toBeVisible()
})
