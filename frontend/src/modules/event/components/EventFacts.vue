<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { formatPeriod } from '@/utils/dates'
import type { EvgEvent } from '../api'

defineProps<{ event: EvgEvent }>()

const { t } = useI18n()
</script>

<template>
  <div class="text-slate-700">
    <p>
      {{ event.starts_at ? formatPeriod(event.starts_at, event.ends_at, event.timezone) : t('event.noDate') }}
    </p>
    <p class="break-words">{{ event.location ?? t('event.noLocation') }}</p>
  </div>
</template>
