<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import SourceLink from '@/components/SourceLink.vue'

const { t } = useI18n()
</script>

<template>
  <div class="min-h-dvh bg-violet-50 text-slate-900">
    <header class="bg-night px-4 py-3 text-center text-xl font-extrabold text-party">{{ t('app.name') }}</header>
    <main class="mx-auto grid max-w-lg gap-5 px-4 py-6"><slot /></main>
    <SourceLink />
    <slot name="nav" />
  </div>
</template>
