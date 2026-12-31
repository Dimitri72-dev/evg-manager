<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { Dashboard } from '../api'

const props = defineProps<{ countdown: Dashboard['countdown'] }>()

const { t } = useI18n()
const text = computed(() =>
  props.countdown.state === 'upcoming'
    ? t('dashboard.countdown.days', props.countdown.days ?? 0)
    : t(`dashboard.countdown.${props.countdown.state}`),
)
</script>

<template>
  <p class="rounded-3xl bg-night px-5 py-6 text-center text-2xl font-extrabold text-balance text-party">{{ text }}</p>
</template>
