import { expect, test } from '@playwright/test'
import { newEmail, PASSWORD, readLink } from './support'

test('creer un compte, se deconnecter, se reconnecter puis le supprimer', async ({ page, request }) => {
  const email = newEmail()

  await page.goto('/')
  await page.getByRole('link', { name: 'Créer un compte' }).click()
  await page.getByLabel('Prénom ou surnom').fill('Alice')
  await page.getByLabel('Adresse email').fill(email)
  await page.getByRole('button', { name: 'Créer mon compte' }).click()
  await expect(page.getByRole('heading', { name: 'Consultez vos emails' })).toBeVisible()

  await page.goto(await readLink(request, email))
  await expect(page).toHaveURL('/mot-de-passe')
  const field = page.getByLabel('Mot de passe', { exact: true })
  await field.fill('court')
  await page.getByRole('button', { name: 'Enregistrer et me connecter' }).click()
  await expect(page.getByText('au moins 12 caractères')).toBeVisible()
  await field.fill(PASSWORD)
  await page.getByRole('button', { name: 'Enregistrer et me connecter' }).click()
  await expect(page.getByText('Bonjour Alice !')).toBeVisible()

  await page.getByRole('link', { name: 'Mon compte' }).click()
  await page.getByRole('button', { name: 'Se déconnecter' }).click()
  await expect(page.getByRole('link', { name: 'Se connecter' })).toBeVisible()

  await page.goto('/compte')
  await expect(page).toHaveURL('/connexion?redirect=/compte')
  await page.getByLabel('Adresse email').fill(email)
  await page.getByLabel('Mot de passe', { exact: true }).fill(PASSWORD)
  await page.getByRole('button', { name: 'Se connecter' }).click()
  await expect(page.getByRole('heading', { name: 'Mon compte', exact: true })).toBeVisible()

  await page.getByRole('button', { name: 'Supprimer mon compte…' }).click()
  await page.getByLabel('Mot de passe actuel').last().fill(PASSWORD)
  await page.getByRole('button', { name: 'Supprimer définitivement' }).click()
  await expect(page.getByRole('link', { name: 'Créer un compte' })).toBeVisible()
})
