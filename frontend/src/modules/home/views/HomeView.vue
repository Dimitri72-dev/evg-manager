<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import SourceLink from '@/components/SourceLink.vue'
import HealthStatus from '../components/HealthStatus.vue'

const { t } = useI18n()
</script>

<template>
  <main class="flex min-h-dvh flex-col items-center justify-center gap-6 bg-night px-6 text-center text-white">
    <h1 class="text-5xl font-extrabold tracking-tight text-party sm:text-6xl">
      {{ t('app.name') }}
    </h1>
    <p class="max-w-md text-lg text-balance text-violet-100">{{ t('app.tagline') }}</p>
    <nav class="flex flex-wrap justify-center gap-3">
      <RouterLink to="/inscription" class="rounded-full bg-party px-8 py-3 font-bold text-night">
        {{ t('user.register.title') }}
      </RouterLink>
      <RouterLink to="/connexion" class="rounded-full bg-white/10 px-8 py-3 font-bold hover:bg-white/20">
        {{ t('user.login.submit') }}
      </RouterLink>
    </nav>
    <HealthStatus />
    <SourceLink class="text-violet-100" />
  </main>
</template>
