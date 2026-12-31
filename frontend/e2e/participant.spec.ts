import { expect, test, type Page } from '@playwright/test'
import { signUp } from './support'

/** Ouvre la fiche d'un participant depuis la liste. */
async function openParticipant(page: Page, name: string): Promise<void> {
  await page.getByRole('link', { name: new RegExp(name) }).click()
  await expect(page.getByRole('heading', { name, exact: true })).toBeVisible()
}

/** Cree un lien prive et renvoie son adresse. */
async function createLink(page: Page): Promise<string> {
  await page.getByRole('button', { name: 'Créer un lien' }).click()
  return page.getByLabel('Adresse du lien').inputValue()
}

test('inviter par lien prive, repondre sans compte, revoquer, et menager le futur marie', async ({ page, browser }) => {
  await signUp(page, 'Alice')
  await page.getByRole('link', { name: 'Créer un événement' }).click()
  await page.getByLabel("Nom de l'événement").fill('EVG de Bob')
  await page.getByLabel('Lieu').fill('Annecy')
  await page.getByRole('button', { name: "Créer l'événement" }).click()
  await page.getByRole('link', { name: 'Voir les participants' }).click()
  for (const name of ['Zoe', 'Bob']) {
    await page.getByLabel('Prénom ou surnom').fill(name)
    await page.getByRole('button', { name: 'Ajouter' }).click()
    await expect(page.getByRole('link', { name: new RegExp(name) })).toContainText('Sans réponse')
  }
  const listUrl = page.url()

  // Zoe repond depuis son telephone, puis revient sans son lien.
  await openParticipant(page, 'Zoe')
  const link = await createLink(page)
  const zoe = await (await browser.newContext()).newPage()
  await zoe.goto(link)
  await expect(zoe).toHaveURL('/i')
  await expect(zoe.getByText('Annecy')).toBeVisible()
  await zoe.getByRole('button', { name: 'Je viens !' }).click()
  await expect(zoe.getByText("Génial, c'est noté !")).toBeVisible()
  await zoe.getByLabel('Remarques').fill('Allergie aux noix')
  await zoe.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(zoe.getByText("C'est enregistré.")).toBeVisible()
  await zoe.goto('/i')
  await expect(zoe.getByRole('button', { name: 'Je viens !' })).toHaveAttribute('aria-pressed', 'true')

  await page.goto(listUrl)
  await expect(page.getByRole('link', { name: /Zoe/ })).toContainText('Vient')
  await openParticipant(page, 'Zoe')
  await expect(page.getByText('Allergie aux noix')).toBeVisible()
  await page.getByRole('button', { name: 'Révoquer' }).click()
  await expect(page.getByText('Aucun lien actif.')).toBeVisible()
  await zoe.reload()
  await expect(zoe.getByRole('heading', { name: 'Lien non valable' })).toBeVisible()
  // Un nouveau lien ouvert dans le meme onglet est pris en compte.
  await zoe.goto(await createLink(page))
  await expect(zoe.getByRole('heading', { name: 'EVG de Bob' })).toBeVisible()

  // Le futur marie : accord explicite, et aucun detail.
  await page.goto(listUrl)
  await openParticipant(page, 'Bob')
  await page.getByLabel("C'est le futur marié").check()
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText("Attention, c'est le futur marié.")).toBeVisible()
  await page.getByRole('button', { name: 'Créer un lien' }).click()
  await expect(page.getByText('Confirmez que vous voulez donner un accès')).toBeVisible()
  await page.getByLabel('Je veux lui donner cet accès').check()
  const bob = await (await browser.newContext()).newPage()
  await bob.goto(await createLink(page))
  await expect(bob.getByRole('heading', { name: 'EVG de Bob' })).toBeVisible()
  await expect(bob.getByText('Annecy')).toHaveCount(0)
})
