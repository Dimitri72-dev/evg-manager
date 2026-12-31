import { expect } from '@playwright/test'
import { newEmail, readLink, signUp, test } from './support'

test('inviter par email et repondre depuis le message recu', async ({ page, browser }) => {
  await signUp(page, 'Alice')
  await page.getByRole('link', { name: 'Créer un événement' }).click()
  await page.getByLabel("Nom de l'événement").fill('EVG de Bob')
  await page.getByRole('button', { name: "Créer l'événement" }).click()
  await page.getByRole('link', { name: 'Voir les participants' }).click()
  await expect(page.getByText('Ajoutez une adresse email à un participant')).toBeVisible()

  const email = newEmail()
  await page.getByLabel('Prénom ou surnom').fill('Zoe')
  await page.getByLabel('Adresse email').fill(email)
  await page.getByRole('button', { name: 'Ajouter' }).click()
  await expect(page.getByRole('checkbox', { name: /Zoe/ })).toBeChecked()
  await page.getByRole('button', { name: "Envoyer l'invitation" }).click()
  await expect(page.getByText(/Envoyée le/)).toBeVisible({ timeout: 20_000 })
  await expect(page.getByRole('checkbox', { name: /Zoe/ })).not.toBeChecked()

  const zoe = await (await browser.newContext()).newPage()
  await zoe.goto(await readLink(page.request, email, '/i'))
  await zoe.getByRole('button', { name: 'Je viens !' }).click()
  await expect(zoe.getByText("Génial, c'est noté !")).toBeVisible()
})
