import { expect, type Page } from '@playwright/test'
import { callApi, openGuest, signUp, test } from './support'

/** Cree une photo dans le navigateur. */
async function picture(page: Page): Promise<Buffer> {
  const data = await page.evaluate(() => {
    const canvas = document.createElement('canvas')
    canvas.width = 2600
    canvas.height = 1300
    const context = canvas.getContext('2d')!
    context.fillStyle = 'orange'
    context.fillRect(0, 0, 2600, 1300)
    return canvas.toDataURL('image/jpeg').split(',')[1]!
  })
  return Buffer.from(data, 'base64')
}

test('partager des photos sans les montrer au futur marie', async ({ page }) => {
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', {
    name: 'EVG de Bob',
    starts_at: new Date(Date.now() - 86_400_000).toISOString().slice(0, 16),
    ends_at: null,
  })
  const eventUrl = `/evenements/${event.id}`

  const zoe = await openGuest(page, eventUrl, 'Zoe')
  await expect(zoe.getByLabel('Ajouter des photos')).toHaveCount(0)
  await zoe.getByRole('button', { name: 'Je viens !' }).click()
  await zoe.getByLabel('Ajouter des photos').setInputFiles([
    { name: 'photo.jpg', mimeType: 'image/jpeg', buffer: await picture(zoe) },
    { name: 'iphone.heic', mimeType: 'image/heic', buffer: Buffer.from('\0\0\0\x18ftypheic\0\0\0\0mif1heic') },
  ])
  await expect(zoe.getByText('Photo ajoutée.')).toBeVisible()
  await expect(zoe.getByText(/iphone\.heic.*convertie en JPEG/)).toBeVisible()
  const image = zoe.getByRole('img', { name: 'Photo 1 sur 1' })
  await expect.poll(() => image.evaluate((element: HTMLImageElement) => element.naturalWidth)).toBe(480)

  const bob = await openGuest(page, eventUrl, 'Bob', true)
  await expect(bob.getByRole('heading', { name: 'Photos' })).toBeVisible()
  await expect(bob.getByRole('img', { name: /^Photo/ })).toHaveCount(0)

  await page.goto(`${eventUrl}/photos`)
  await page.getByRole('button', { name: 'Photo 1 sur 1' }).click()
  const dialog = page.getByRole('dialog')
  await expect(dialog.getByText('Ajoutée par Zoe')).toBeVisible()
  await dialog.getByRole('button', { name: 'Montrer au futur marié' }).click()
  await expect(dialog.getByText('Visible de tous')).toBeVisible()
  await bob.reload()
  await expect(bob.getByRole('img', { name: 'Photo 1 sur 1' })).toBeVisible()

  await dialog.getByRole('button', { name: 'Supprimer cette photo' }).click()
  await dialog.getByRole('button', { name: 'Supprimer définitivement' }).click()
  await expect(page.getByText("Aucune photo pour l'instant.")).toBeVisible()
})
