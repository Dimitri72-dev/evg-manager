<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { formatDeparture, formatSlot, type Timed } from '../schedule'

defineProps<{ step: Timed; timezone: string }>()

const { t } = useI18n()
</script>

<template>
  <p>
    <span class="text-lg font-extrabold">{{ formatSlot(step, timezone) }}</span>
    <span v-if="step.travel_minutes" class="block text-sm text-slate-600">
      {{ t('planning.travel', { count: step.travel_minutes, time: formatDeparture(step, timezone) }) }}
    </span>
  </p>
</template>
