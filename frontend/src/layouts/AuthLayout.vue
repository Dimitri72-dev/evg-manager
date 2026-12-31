<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import SourceLink from '@/components/SourceLink.vue'

defineProps<{ title: string; intro?: string }>()

const { t } = useI18n()
</script>

<template>
  <div class="flex min-h-dvh flex-col items-center gap-6 bg-night px-4 py-8 sm:justify-center">
    <RouterLink to="/" class="text-2xl font-extrabold text-party">{{ t('app.name') }}</RouterLink>
    <main class="grid w-full max-w-md gap-5 rounded-3xl bg-white p-6 text-slate-900 sm:p-8">
      <header class="grid gap-2">
        <h1 class="text-2xl font-extrabold">{{ title }}</h1>
        <p v-if="intro" class="text-slate-600">{{ intro }}</p>
      </header>
      <slot />
    </main>
    <SourceLink class="text-violet-100" />
  </div>
</template>
