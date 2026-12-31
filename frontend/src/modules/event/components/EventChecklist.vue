<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { Dashboard } from '../api'

const props = defineProps<{ checklist: Dashboard['checklist'] }>()

const { t } = useI18n()
const doneCount = computed(() => props.checklist.filter(({ done }) => done).length)
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header class="flex items-baseline justify-between gap-3">
      <h2 class="text-xl font-bold">{{ t('dashboard.checklist.title') }}</h2>
      <p class="text-slate-600">
        {{ t('dashboard.checklist.progress', { done: doneCount, total: checklist.length }) }}
      </p>
    </header>
    <ul class="grid gap-3">
      <li v-for="{ key, done } in checklist" :key="key" class="flex items-center gap-3">
        <span
          aria-hidden="true"
          class="grid size-7 shrink-0 place-items-center rounded-full border-2 text-sm font-bold"
          :class="done ? 'border-emerald-700 bg-emerald-700 text-white' : 'border-slate-400'"
        >
          {{ done ? '✓' : '' }}
        </span>
        <span :class="{ 'text-slate-600': done }">
          <span class="sr-only">{{ done ? t('dashboard.checklist.done') : t('dashboard.checklist.todo') }}</span>
          {{ t(`dashboard.checklist.${key}`) }}
        </span>
      </li>
    </ul>
  </section>
</template>
