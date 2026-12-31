<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { formatCalendarWeekday } from '@/utils/dates'

defineProps<{ startsOn: string; endsOn: string }>()

const { t } = useI18n()
</script>

<template>
  <span>{{
    startsOn === endsOn
      ? formatCalendarWeekday(startsOn)
      : t('availability.range', { start: formatCalendarWeekday(startsOn), end: formatCalendarWeekday(endsOn) })
  }}</span>
</template>
