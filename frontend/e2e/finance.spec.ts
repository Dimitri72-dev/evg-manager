import { expect, test, type Page } from '@playwright/test'
import { callApi, signUp } from './support'

type Created = { data: { id: string } }

/** Remplit les champs communs d'une depense, sans l'envoyer. */
async function fillExpense(page: Page, label: string, amount: string, payer: string): Promise<void> {
  await page.getByRole('link', { name: 'Ajouter une dépense' }).click()
  await page.getByLabel('Libellé').fill(label)
  await page.getByLabel('Montant, en euros').fill(amount)
  await page.getByLabel('Payée par').selectOption(payer)
}

test('partager les depenses de dix participants, clore et tout rembourser', async ({ page, browser }) => {
  test.setTimeout(90_000)
  await signUp(page, 'Alice')
  const { data: event } = await callApi<Created>(page, 'POST', '/events', { name: 'EVG de Bob' })
  const ids: Record<string, string> = {}
  for (const name of ['Bilal', 'Chloé', 'Dan', 'Emma', 'Farid', 'Gaël', 'Hugo', 'Inès', 'Jules']) {
    const input = { display_name: name, status: 'confirmed' }
    ids[name] = (await callApi<Created>(page, 'POST', `/events/${event.id}/participants`, input)).data.id
  }

  // Trois payeurs et les trois modes de repartition.
  await page.goto(`/evenements/${event.id}/depenses`)
  await fillExpense(page, 'Gîte', '850', 'Alice')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByRole('link', { name: /Gîte/ })).toContainText('Partagée entre 10 personnes')

  await fillExpense(page, 'Courses', '90', 'Bilal')
  await page.getByLabel('Répartition').selectOption('Entre certains')
  for (const name of ['Bilal', 'Chloé', 'Dan']) {
    await page.getByRole('checkbox', { name }).check()
  }
  await page.getByRole('button', { name: 'Enregistrer' }).click()

  await fillExpense(page, 'Taxi', '40', 'Chloé')
  await page.getByLabel('Répartition').selectOption('Montants personnalisés')
  await page.getByLabel('Part de Emma').fill('25')
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText('Le total des parts doit être égal')).toBeVisible()
  await page.getByLabel('Part de Farid').fill('15')
  await expect(page.getByText('Le compte est bon.')).toBeVisible()
  await page.getByRole('button', { name: 'Enregistrer' }).click()
  await expect(page.getByText(/980,00\s€/)).toBeVisible()

  // Emma doit 85 + 25 ; elle ne sait a qui payer qu'apres la cloture.
  const { url } = await callApi<{ url: string }>(
    page,
    'POST',
    `/events/${event.id}/participants/${ids.Emma}/access-tokens`,
    {},
  )
  const emma = await (await browser.newContext()).newPage()
  await emma.goto(url)
  await expect(emma.getByText(/Tu dois 110,00\s€/)).toBeVisible()
  await expect(emma.getByText(/Rembourse/)).toHaveCount(0)

  await page.getByRole('link', { name: 'Voir les comptes' }).click()
  await expect(page.getByText("Clôturez d'abord les comptes")).toBeVisible()
  await page.getByRole('button', { name: 'Clôturer les comptes…' }).click()
  await page.getByRole('button', { name: 'Clôturer maintenant' }).click()
  await expect(page.getByText('Les dépenses et les parts sont figées.')).toBeVisible()
  await emma.goto('/i')
  await expect(emma.getByText(/Rembourse .*€ à/).first()).toBeVisible()

  const done = page.getByRole('button', { name: /^C'est fait/ })
  const count = await done.count()
  expect(count).toBeLessThanOrEqual(9)
  for (let left = count; left > 0; left--) {
    await done.first().click()
    await expect(done).toHaveCount(left - 1)
  }
  await expect(page.getByText('Tout le monde est à jour.')).toBeVisible()
  await emma.goto('/i')
  await expect(emma.getByText('Tu es à jour.')).toBeVisible()
})
