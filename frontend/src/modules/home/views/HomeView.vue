<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useSessionStore } from '@/stores/session'
import HealthStatus from '../components/HealthStatus.vue'

const { t } = useI18n()
const session = useSessionStore()
</script>

<template>
  <main class="flex min-h-dvh flex-col items-center justify-center gap-6 bg-night px-6 text-center text-white">
    <h1 class="text-5xl font-extrabold tracking-tight text-party sm:text-6xl">
      {{ t('app.name') }}
    </h1>
    <p class="max-w-md text-lg text-balance text-violet-100">{{ t('app.tagline') }}</p>
    <nav v-if="session.user" class="grid gap-4">
      <p class="text-xl font-bold">{{ t('home.hello', { name: session.user.name }) }}</p>
      <RouterLink to="/compte" class="rounded-full bg-party px-8 py-3 font-bold text-night">
        {{ t('user.account.title') }}
      </RouterLink>
    </nav>
    <nav v-else class="flex flex-wrap justify-center gap-3">
      <RouterLink to="/inscription" class="rounded-full bg-party px-8 py-3 font-bold text-night">
        {{ t('user.register.title') }}
      </RouterLink>
      <RouterLink to="/connexion" class="rounded-full bg-white/10 px-8 py-3 font-bold hover:bg-white/20">
        {{ t('user.login.submit') }}
      </RouterLink>
    </nav>
    <HealthStatus />
  </main>
</template>
