<script setup lang="ts">
import { useI18n } from 'vue-i18n'

// AGPL, article 13 : tout utilisateur en ligne doit pouvoir obtenir le code de la version utilisee.
const url = import.meta.env.VITE_SOURCE_URL || 'https://github.com/Dimitri72-dev/evg-manager'

const { t } = useI18n()
</script>

<template>
  <footer class="flex flex-wrap justify-center gap-x-5 px-4 py-3 text-center text-sm">
    <RouterLink to="/confidentialite" class="inline-block py-2 underline">{{ t('privacy.title') }}</RouterLink>
    <a :href="url" target="_blank" rel="noopener noreferrer" class="inline-block py-2 underline">
      {{ t('app.source') }}
    </a>
  </footer>
</template>
