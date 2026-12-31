import { expect, test } from '@playwright/test'
import { grantAdmin, PASSWORD, signUp } from './support'

test('un administrateur desactive un compte, aussitot deconnecte, puis le reactive', async ({ page, browser }) => {
  const member = await (await browser.newContext()).newPage()
  const memberEmail = await signUp(member, 'Mallory')
  const adminEmail = await signUp(page, 'Admin')

  await page.goto('/administration')
  await expect(page).toHaveURL('/evenements')
  grantAdmin(adminEmail)
  await page.reload()
  await page.getByRole('link', { name: 'Administration' }).click()
  await page.getByLabel('Rechercher par nom ou email').fill(memberEmail)
  await page.getByRole('button', { name: 'Rechercher' }).click()
  await expect(page.getByRole('article')).toHaveCount(1)
  await page.getByRole('button', { name: 'Désactiver' }).click()
  await page.getByRole('button', { name: 'Désactiver ce compte' }).click()
  await expect(page.getByText('Désactivé', { exact: true })).toBeVisible()

  await member.getByRole('link', { name: 'Créer un événement' }).click()
  await member.getByLabel("Nom de l'événement").fill('Trop tard')
  await member.getByRole('button', { name: "Créer l'événement" }).click()
  await expect(member).toHaveURL(/\/connexion/)
  const login = async () => {
    await member.getByLabel('Adresse email').fill(memberEmail)
    await member.getByLabel('Mot de passe', { exact: true }).fill(PASSWORD)
    await member.getByRole('button', { name: 'Se connecter' }).click()
  }
  await login()
  await expect(member.getByText('Adresse email ou mot de passe incorrect.')).toBeVisible()

  await page.getByRole('button', { name: 'Réactiver' }).click()
  await expect(page.getByRole('button', { name: 'Désactiver' })).toBeVisible()
  await login()
  await expect(member.getByRole('heading', { name: 'Nouvel événement' })).toBeVisible()
})
