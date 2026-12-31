import { expect } from '@playwright/test'
import { callApi, signUp, test } from './support'

test('inviter un co-organisateur, limiter ses droits puis le retirer', async ({ page, browser }) => {
  test.setTimeout(60_000)
  const zoe = await (await browser.newContext()).newPage()
  const [, email] = await Promise.all([signUp(page, 'Alice'), signUp(zoe, 'Zoe')])
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })

  await page.goto(`/evenements/${event.id}`)
  await page.getByRole('link', { name: 'Gérer les organisateurs' }).click()
  await page.getByLabel('Son adresse email').fill(email)
  await page.getByLabel('Les activités, le planning et les sondages').check()
  await page.getByRole('button', { name: "Envoyer l'invitation" }).click()
  await expect(page.getByText(/Email envoyé/)).toBeVisible({ timeout: 20_000 })

  await zoe.goto('/evenements')
  await expect(zoe.getByText('Alice vous propose de co-organiser « EVG de Bob ».')).toBeVisible()
  await zoe.getByRole('button', { name: /^Accepter/ }).click()
  await expect(zoe.getByRole('heading', { name: 'EVG de Bob' })).toBeVisible()
  await expect(zoe.getByRole('link', { name: 'Gérer les organisateurs' })).toHaveCount(0)
  await expect(zoe.getByRole('link', { name: "Modifier l'événement" })).toHaveCount(0)
  await zoe.getByRole('link', { name: 'Voir les activités' }).click()
  await expect(zoe.getByRole('link', { name: 'Ajouter une activité' })).toBeVisible()
  await zoe.goto(`/evenements/${event.id}/depenses`)
  await expect(zoe.getByText("Aucune dépense pour l'instant.")).toBeVisible()
  await expect(zoe.getByRole('link', { name: 'Ajouter une dépense' })).toHaveCount(0)

  await page.reload()
  await page.getByRole('button', { name: 'Modifier les droits de Zoe' }).click()
  await page.getByRole('button', { name: 'Retirer Zoe…' }).click()
  await page.getByRole('button', { name: 'Retirer Zoe', exact: true }).click()
  await expect(page.getByText(email)).toHaveCount(0)
  await zoe.goto(`/evenements/${event.id}`)
  await expect(zoe.getByText('Introuvable.')).toBeVisible()
})
