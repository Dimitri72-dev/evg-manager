<script lang="ts">
/** Public autorise a voir un contenu ; les organisateurs voient toujours tout. */
export type Visibility = 'organizers' | 'participants' | 'everyone'
</script>

<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import SelectField from './SelectField.vue'

defineProps<{ hint?: string; error?: string }>()
const model = defineModel<Visibility>({ required: true })

const { t } = useI18n()
const options = (['organizers', 'participants', 'everyone'] as const).map((value) => ({
  value,
  label: t(`visibility.${value}`),
}))
</script>

<template>
  <SelectField
    :model-value="model"
    :label="t('visibility.label')"
    :options="options"
    :hint="hint ?? t('visibility.hint')"
    :error="error"
    @update:model-value="model = $event as Visibility"
  />
</template>
