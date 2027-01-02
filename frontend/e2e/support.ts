import { execFileSync } from 'node:child_process'
import { randomInt, randomUUID } from 'node:crypto'
import { test as base, expect, type APIRequestContext, type Page } from '@playwright/test'

const MAILPIT = `http://127.0.0.1:${process.env.MAILPIT_PORT ?? 8025}/api/v1`
const APP_URL = process.env.E2E_BASE_URL ?? 'http://localhost:5173'

/** Chaque test est un visiteur distinct : ensemble, ils depasseraient la limite de debit d'une seule adresse. */
export const test = base.extend({
  extraHTTPHeaders: async ({}, use) => {
    // Plage reservee aux essais (RFC 2544).
    await use({ 'X-Forwarded-For': `198.18.${randomInt(256)}.${randomInt(1, 255)}` })
  },
})

/** Attend l'email adresse a ce destinataire et renvoie son lien vers cette page de l'application. */
export async function readLink(request: APIRequestContext, email: string, path = '/mot-de-passe'): Promise<string> {
  let link = ''
  await expect(async () => {
    const search = await request.get(`${MAILPIT}/search`, { params: { query: `to:${email}` } })
    const { messages } = (await search.json()) as { messages: { ID: string }[] }
    expect(messages).toHaveLength(1)
    const message = await request.get(`${MAILPIT}/message/${messages[0]!.ID}`)
    const { Text } = (await message.json()) as { Text: string }
    link = new RegExp(`${APP_URL}${path}#[^\\s)\\]]+`).exec(Text)?.[0] ?? ''
    expect(link).not.toBe('')
  }).toPass({ timeout: 20_000 })
  return link
}

/** Mot de passe commun aux comptes de test. */
export const PASSWORD = 'une phrase de passe e2e'

/** Adresse unique, pour des tests independants les uns des autres. */
export const newEmail = (): string => `e2e-${randomUUID()}@example.com`

/** Appelle l'API avec la session de la page, pour preparer un test. */
export async function callApi<T>(page: Page, method: string, path: string, body?: unknown): Promise<T> {
  return page.evaluate(
    async ([verb, url, input]) => {
      const token = decodeURIComponent(/XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1] ?? '')
      const headers = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token }
      const response = await fetch(`/api/v1${url}`, { method: verb, headers, body: JSON.stringify(input) })
      if (!response.ok) {
        throw new Error(`${verb} ${url} : ${response.status}`)
      }
      return response.json()
    },
    [method, path, body] as const,
  ) as Promise<T>
}

/** Cree un compte et ouvre sa session, sans passer par le formulaire d'inscription. Renvoie son email. */
export async function signUp(page: Page, name: string): Promise<string> {
  const email = newEmail()
  await page.goto('/')
  const status = await page.evaluate(
    async (body) => {
      await fetch('/sanctum/csrf-cookie')
      const token = decodeURIComponent(/XSRF-TOKEN=([^;]*)/.exec(document.cookie)?.[1] ?? '')
      const headers = { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token }
      return (await fetch('/api/v1/auth/register', { method: 'POST', headers, body: JSON.stringify(body) })).status
    },
    { name, email },
  )
  expect(status).toBe(202)

  await page.goto(await readLink(page.request, email))
  await page.getByLabel('Mot de passe', { exact: true }).fill(PASSWORD)
  await page.getByRole('button', { name: 'Enregistrer et me connecter' }).click()
  await expect(page.getByRole('heading', { name: 'Mes événements' })).toBeVisible()
  return email
}

/** Lance une commande de l'application, comme le ferait l'hebergeur. */
function artisan(...args: string[]): void {
  const compose = process.env.E2E_BASE_URL ? ['compose'] : ['compose', '-f', 'docker-compose.dev.yml']
  execFileSync('docker', [...compose, 'exec', '-T', 'app', 'php', 'artisan', ...args], { cwd: '..' })
}

/** Accorde le role d'administrateur. */
export const grantAdmin = (email: string): void => artisan('evg:admin', email)

/** Envoie les rappels dus, sans attendre le planificateur. */
export const runReminders = (): void => artisan('evg:reminders')

/** Ajoute un participant, cree son lien et ouvre son espace dans un autre navigateur. */
export async function openGuest(page: Page, eventUrl: string, name: string, isHonoree = false): Promise<Page> {
  await page.goto(`${eventUrl}/participants`)
  await page.getByLabel('Prénom ou surnom').fill(name)
  await page.getByRole('button', { name: 'Ajouter' }).click()
  await page.getByRole('link', { name: new RegExp(name) }).click()
  // La liste a aussi un bouton "Creer un lien", pour le groupe : attend la fiche.
  await expect(page.getByRole('heading', { name, exact: true })).toBeVisible()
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
