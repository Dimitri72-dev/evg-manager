<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import HealthStatus from '../components/HealthStatus.vue'

const { t } = useI18n()
</script>

<template>
  <main
    class="flex min-h-dvh flex-col items-center justify-center gap-6 bg-night px-6 text-center text-white"
  >
    <h1 class="text-5xl font-extrabold tracking-tight text-party sm:text-6xl">
      {{ t('app.name') }}
    </h1>
    <p class="max-w-md text-lg text-balance text-violet-100">{{ t('app.tagline') }}</p>
    <HealthStatus />
  </main>
</template>
