<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'

defineProps<{ title?: string }>()

const { t } = useI18n()
</script>

<template>
  <div class="min-h-dvh bg-violet-50 text-slate-900">
    <header class="bg-night text-white">
      <nav class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-x-4 px-4 py-2">
        <RouterLink to="/evenements" class="py-2 text-xl font-extrabold text-party">{{ t('app.name') }}</RouterLink>
        <RouterLink to="/compte" class="py-2 font-semibold">{{ t('user.account.title') }}</RouterLink>
      </nav>
    </header>
    <main class="mx-auto grid max-w-3xl gap-6 px-4 py-6">
      <h1 v-if="title" class="text-3xl font-extrabold break-words">{{ title }}</h1>
      <slot />
    </main>
  </div>
</template>
