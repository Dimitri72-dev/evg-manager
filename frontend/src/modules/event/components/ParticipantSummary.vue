<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { Dashboard } from '../api'

defineProps<{ eventId: string; participants: Dashboard['participants']; joinRequests: number }>()

const { t } = useI18n()
const statuses = ['confirmed', 'pending', 'invited', 'declined'] as const
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header>
      <h2 class="text-xl font-bold">{{ t('dashboard.participants.title') }}</h2>
      <p class="text-slate-600">{{ t('dashboard.participants.total', participants.total) }}</p>
    </header>
    <p v-if="joinRequests" class="font-bold text-amber-900">{{ t('join.pending', joinRequests) }}</p>
    <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
      <div v-for="status in statuses" :key="status" class="flex flex-col-reverse rounded-2xl bg-violet-50 p-3">
        <dt class="text-slate-700">{{ t(`dashboard.participants.${status}`) }}</dt>
        <dd class="text-3xl font-extrabold text-violet-900">{{ participants[status] }}</dd>
      </div>
    </dl>
    <RouterLink
      :to="{ name: 'participants', params: { eventId } }"
      class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
    >
      {{ t('dashboard.participants.manage') }}
    </RouterLink>
  </section>
</template>
