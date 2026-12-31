import { expect, test } from '@playwright/test'

test('la page d\'accueil affiche l\'etat de l\'API', async ({ page }) => {
  await page.goto('/')

  await expect(page.getByRole('heading', { name: 'EVG Manager' })).toBeVisible()
  await expect(page.getByRole('status')).toHaveText('Le serveur est prêt.')
})
