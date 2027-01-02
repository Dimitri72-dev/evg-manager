import { expect } from '@playwright/test'
import { callApi, newEmail, openGuest, readLink, runReminders, signUp, test } from './support'

test("rappeler l'evenement, puis se desinscrire depuis l'email", async ({ page }) => {
  await signUp(page, 'Alice')
  // Les rappels ne partent qu'en journee : choisit un lieu ou il est environ midi.
  const offset = new Date().getUTCHours() - 12
  const timezone = offset === 0 ? 'UTC' : `Etc/GMT${offset > 0 ? '+' : ''}${offset}`
  const day = new Date(Date.now() + 2 * 86_400_000).toISOString().slice(0, 10)
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', {
    name: 'EVG de Bob',
    timezone,
    starts_at: `${day}T12:00`,
    ends_at: null,
  })
  const eventUrl = `/evenements/${event.id}`

  const zoe = await openGuest(page, eventUrl, 'Zoe')
  const email = newEmail()
  await zoe.getByLabel('Adresse email').fill(email)
  await zoe.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(zoe.getByText('Enregistré')).toBeVisible()
  await zoe.getByRole('button', { name: 'Je viens !' }).click()
  await expect(zoe.getByText("Génial, c'est noté !")).toBeVisible()

  await page.goto(`${eventUrl}/participants`)
  await page.getByLabel('Envoyer les rappels automatiques').check()
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Enregistré')).toBeVisible()
  runReminders()

  await zoe.goto(await readLink(page.request, email, '/desinscription'))
  await zoe.getByRole('button', { name: 'Me désinscrire' }).click()
  await expect(zoe.getByText("C'est fait")).toBeVisible()
  await zoe.goto('/i')
  await expect(zoe.getByLabel('Recevoir les rappels par email')).not.toBeChecked()
})
