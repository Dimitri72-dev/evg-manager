import { fileURLToPath, URL } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

// En developpement, Vite relaie l'API : le navigateur ne voit qu'une seule origine.
const apiTarget = process.env.API_PROXY_TARGET ?? 'http://127.0.0.1:8081'

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    port: 5173,
    strictPort: true,
    proxy: {
      '/api': apiTarget,
      '/sanctum': apiTarget,
    },
  },
  test: {
    environment: 'jsdom',
    include: ['src/**/*.test.ts'],
    // Deux processus suffisent a cette suite et menagent la memoire du poste.
    maxWorkers: 2,
    restoreMocks: true,
    unstubGlobals: true,
  },
})
