<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { formatCalendarDay } from '@/utils/dates'
import type { Task } from '../api'

defineProps<{ dueOn: string; urgency: Task['urgency'] }>()

const { t } = useI18n()
</script>

<template>
  <span class="text-sm" :class="urgency === 'overdue' ? 'font-semibold text-rose-700' : 'text-slate-600'">
    {{ t(`task.${urgency ?? 'due'}`, { date: formatCalendarDay(dueOn) }) }}
  </span>
</template>
