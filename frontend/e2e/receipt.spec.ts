import { readFile } from 'node:fs/promises'
import { expect } from '@playwright/test'
import { callApi, signUp, test } from './support'

const PDF = Buffer.from('%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF')

test('joindre un justificatif a une depense et voir le budget en graphique', async ({ page }) => {
  await signUp(page, 'Alice')
  const { data: event } = await callApi<{ data: { id: string } }>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const expenses = `/evenements/${event.id}/depenses`

  await page.goto(expenses)
  await page.getByRole('link', { name: 'Ajouter une dépense' }).click()
  await page.getByLabel('Libellé').fill('Courses')
  await page.getByLabel('Montant, en euros').fill('42')
  await page.getByLabel('Catégorie').selectOption('Courses')
  // Un refus garde la depense ; le nouvel essai ne la cree pas deux fois.
  const field = page.getByLabel('Justificatif')
  await field.setInputFiles({ name: 'recu.pdf', mimeType: 'application/pdf', buffer: Buffer.from('pas un PDF') })
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText(/ni un PDF/)).toBeVisible()
  await field.setInputFiles({ name: 'recu.pdf', mimeType: 'application/pdf', buffer: PDF })
  await page.getByRole('button', { name: 'Enregistrer' }).click()

  const link = page.getByRole('link', { name: 'Justificatif de « Courses »' })
  await expect(link).toHaveCount(1)
  const [file] = await Promise.all([page.waitForEvent('download'), link.click()])
  expect(await readFile(await file.path())).toEqual(PDF)

  await page.getByRole('link', { name: /Courses.*Payé/ }).click()
  await page.getByRole('button', { name: 'Retirer le justificatif' }).click()
  await page.getByRole('button', { name: 'Retirer définitivement' }).click()
  await expect(link).toHaveCount(0)

  await page.goto(`/evenements/${event.id}/budget`)
  await expect(page.getByRole('img', { name: /montants prévus et dépensés/ })).toBeVisible()
})
