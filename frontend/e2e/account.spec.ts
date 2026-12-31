import { randomUUID } from 'node:crypto'
import { expect, test, type APIRequestContext } from '@playwright/test'

const MAILPIT = 'http://127.0.0.1:8025/api/v1'

/** Attend l'email adresse a ce destinataire et renvoie le lien vers l'application. */
async function readLink(request: APIRequestContext, email: string): Promise<string> {
  let link = ''
  await expect(async () => {
    const search = await request.get(`${MAILPIT}/search`, { params: { query: `to:${email}` } })
    const { messages } = (await search.json()) as { messages: { ID: string }[] }
    expect(messages).toHaveLength(1)
    const message = await request.get(`${MAILPIT}/message/${messages[0]!.ID}`)
    const { Text } = (await message.json()) as { Text: string }
    link = /http:\/\/localhost:5173\/mot-de-passe#[^\s)\]]+/.exec(Text)?.[0] ?? ''
    expect(link).not.toBe('')
  }).toPass({ timeout: 20_000 })
  return link
}

test('creer un compte, se deconnecter, se reconnecter puis le supprimer', async ({ page, request }) => {
  const email = `e2e-${randomUUID()}@example.com`
  const password = 'une phrase de passe e2e'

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
  await field.fill(password)
  await page.getByRole('button', { name: 'Enregistrer et me connecter' }).click()
  await expect(page.getByText('Bonjour Alice !')).toBeVisible()

  await page.getByRole('link', { name: 'Mon compte' }).click()
  await page.getByRole('button', { name: 'Se déconnecter' }).click()
  await expect(page.getByRole('link', { name: 'Se connecter' })).toBeVisible()

  await page.goto('/compte')
  await expect(page).toHaveURL('/connexion?redirect=/compte')
  await page.getByLabel('Adresse email').fill(email)
  await page.getByLabel('Mot de passe', { exact: true }).fill(password)
  await page.getByRole('button', { name: 'Se connecter' }).click()
  await expect(page.getByRole('heading', { name: 'Mon compte', exact: true })).toBeVisible()

  await page.getByRole('button', { name: 'Supprimer mon compte…' }).click()
  await page.getByLabel('Mot de passe actuel').last().fill(password)
  await page.getByRole('button', { name: 'Supprimer définitivement' }).click()
  await expect(page.getByRole('link', { name: 'Créer un compte' })).toBeVisible()
})
