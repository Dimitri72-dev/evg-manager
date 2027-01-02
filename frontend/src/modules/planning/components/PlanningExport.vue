<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import SelectField from '@/components/SelectField.vue'
import type { Visibility } from '@/components/VisibilityField.vue'
import { planningApi } from '../api'
import ExportLinks from './ExportLinks.vue'

defineProps<{ eventId: string }>()

const { t } = useI18n()
const audience = ref<Visibility>('participants')
const options = (['participants', 'everyone', 'organizers'] as const).map((value) => ({
  value,
  label: t(`planning.export.audience.${value}`),
}))
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('planning.export.title') }}</h2>
    <SelectField v-model="audience" :label="t('planning.export.for')" :options="options" />
    <p class="text-slate-700">{{ t(`planning.export.hint.${audience}`) }}</p>
    <ExportLinks :url-of="(format) => planningApi.exportUrl(eventId, audience, format)" />
    <p class="text-sm text-slate-600">{{ t('planning.export.snapshot') }}</p>
  </section>
</template>
