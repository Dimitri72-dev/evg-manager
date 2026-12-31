<script setup lang="ts">
import { useI18n } from 'vue-i18n'

defineProps<{ eventId: string }>()

const { t } = useI18n()
const links = ['planning', 'activities'] as const
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header>
      <h2 class="text-xl font-bold">{{ t('program.title') }}</h2>
      <p class="text-slate-600">{{ t('program.intro') }}</p>
    </header>
    <RouterLink
      v-for="link in links"
      :key="link"
      :to="{ name: link, params: { eventId } }"
      class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
    >
      {{ t(`program.${link}`) }}
    </RouterLink>
  </section>
</template>
