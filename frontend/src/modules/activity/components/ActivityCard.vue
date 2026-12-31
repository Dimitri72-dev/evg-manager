<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { formatCents } from '@/utils/money'
import type { Activity } from '../api'

const props = defineProps<{ activity: Activity; currency: string }>()

const { t } = useI18n()
const facts = computed(() =>
  [
    props.activity.duration_minutes && t('activity.minutes', { count: props.activity.duration_minutes }),
    props.activity.price_per_person_cents !== null &&
      t('activity.perPerson', { price: formatCents(props.activity.price_per_person_cents, props.currency) }),
    props.activity.price_total_cents !== null &&
      t('activity.total', { price: formatCents(props.activity.price_total_cents, props.currency) }),
    props.activity.address,
  ].filter(Boolean),
)
</script>

<template>
  <div class="grid min-w-0 gap-1">
    <p class="font-bold break-words text-violet-900" :class="{ 'line-through': activity.booking_status === 'cancelled' }">
      {{ activity.name }}
    </p>
    <p v-if="facts.length" class="break-words text-slate-700">{{ facts.join(' · ') }}</p>
    <p class="text-sm text-slate-600">
      {{ t(`activity.booking.${activity.booking_status}`) }} · {{ t(`visibility.${activity.visibility}`) }}
    </p>
  </div>
</template>
