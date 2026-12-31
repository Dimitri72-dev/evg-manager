import { expect } from '@playwright/test'
import { test } from './support'

test.skip(!process.env.E2E_BASE_URL, 'Reserve aux images de production')

test('servir le frontend avec ses en-tetes de securite', async ({ page, request }) => {
  const errors: string[] = []
  page.on('console', (message) => message.type() === 'error' && errors.push(message.text()))

  // Une adresse profonde, ouverte directement, est servie par l'application.
  const response = await page.goto('/connexion')
  const headers = response!.headers()
  expect(headers['content-security-policy']).toContain("default-src 'none'")
  expect(headers['x-content-type-options']).toBe('nosniff')
  expect(headers['cache-control']).toBe('no-cache')
  await expect(page.getByRole('heading', { name: 'Content de vous revoir' })).toBeVisible()
  await expect(page.getByRole('link', { name: /code source/ })).toHaveAttribute('href', /^https:/)
  expect(errors.filter((text) => /Content Security Policy/.test(text))).toEqual([])

  const api = await request.get('/api/v1/health')
  expect(api.headers()['content-security-policy']).toBeTruthy()
  expect(api.headers()['x-powered-by']).toBeUndefined()
  expect((await request.get('/assets/absent.js')).status()).toBe(404)
  expect((await request.get('/.env')).headers()['content-type']).toContain('text/html')
})

test('les cookies de session sont proteges', async ({ page, context }) => {
  await page.goto('/')
  await page.evaluate(() => fetch('/sanctum/csrf-cookie').then(() => undefined))
  const session = (await context.cookies()).find(({ name }) => name.endsWith('-session'))
  expect(session).toMatchObject({ httpOnly: true, secure: true, sameSite: 'Lax' })
})
