import { defineConfig, devices } from '@playwright/test'

// Adresse d'une application deja demarree (images de production) ; sinon, environnement de developpement.
const deployedUrl = process.env.E2E_BASE_URL

export default defineConfig({
  testDir: './e2e',
  forbidOnly: !!process.env.CI,
  reporter: 'list',
  use: {
    baseURL: deployedUrl ?? 'http://localhost:5173',
    // Permet d'utiliser un navigateur deja installe (ex. PLAYWRIGHT_CHANNEL=chrome).
    channel: process.env.PLAYWRIGHT_CHANNEL,
    trace: 'retain-on-failure',
  },
  projects: [{ name: 'mobile', use: { ...devices['Pixel 7'] } }],
  // Reutilise l'environnement Docker s'il tourne deja, sinon demarre les serveurs.
  webServer: deployedUrl ? undefined : [
    {
      command: 'php artisan serve --host=127.0.0.1 --port=8081',
      cwd: '../backend',
      url: 'http://127.0.0.1:8081/api/v1/health',
      reuseExistingServer: !process.env.CI,
    },
    {
      command: 'npm run dev',
      url: 'http://localhost:5173',
      reuseExistingServer: !process.env.CI,
    },
  ],
})
