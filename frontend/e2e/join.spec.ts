import { expect } from '@playwright/test'
import { callApi, newEmail, readLink, signUp, test } from './support'

test('demander a participer par le lien de groupe, puis recevoir son lien prive', async ({ page, browser }) => {
  test.setTimeout(60_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const eventUrl = `/evenements/${event.id}`
  await page.goto(`${eventUrl}/participants`)
  await page.getByRole('button', { name: 'Créer un lien de groupe' }).click()
  const url = await page.getByLabel('Adresse du lien').inputValue()

  const visitor = await (await browser.newContext()).newPage()
  await visitor.goto(url)
  await expect(visitor.getByRole('heading', { name: 'Rejoindre EVG de Bob' })).toBeVisible()
  expect(visitor.url()).not.toContain('#')
  const email = newEmail()
  await visitor.getByLabel('Ton prénom ou surnom').fill('Zoé')
  await visitor.getByLabel('Ton adresse email').fill(email)
  await visitor.getByRole('button', { name: 'Demander à participer' }).click()
  await expect(visitor.getByRole('heading', { name: 'Demande envoyée !' })).toBeVisible()
  // La demande seule ne donne acces a rien.
  await visitor.goto('/i')
  await expect(visitor.getByRole('heading', { name: 'Lien non valable' })).toBeVisible()

  await page.goto(eventUrl)
  await expect(page.getByText('1 demande à valider')).toBeVisible()
  await page.getByRole('link', { name: 'Voir les participants' }).click()
  await page.getByRole('button', { name: 'Accepter Zoé' }).click()
  await expect(page.getByText('Zoé va recevoir son lien privé par email.')).toBeVisible()

  await visitor.goto(await readLink(page.request, email, '/i'))
  await visitor.getByRole('button', { name: 'Je viens !' }).click()
  await expect(visitor.getByText("Génial, c'est noté !")).toBeVisible()

  // Une fois revoque, le lien de groupe ne sert plus.
  await page.getByRole('button', { name: 'Révoquer' }).click()
  await expect(page.getByText('Aucun lien de groupe actif.')).toBeVisible()
  await visitor.goto(url)
  await expect(visitor.getByRole('heading', { name: 'Lien non valable' })).toBeVisible()
})
