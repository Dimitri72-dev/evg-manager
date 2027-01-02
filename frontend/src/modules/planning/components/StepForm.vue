<script setup lang="ts">
import { computed, reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import LocationField from '@/components/LocationField.vue'
import SelectField from '@/components/SelectField.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import VisibilityField, { type Visibility } from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import type { Activity } from '@/modules/activity/api'
import { toLocalInput } from '@/utils/dates'
import { parseCoordinates, toCoordinatesInput } from '@/utils/map'
import type { Step, StepInput } from '../api'

const props = defineProps<{
  step?: Step
  activities: Activity[]
  activityId?: string
  timezone: string
  /** Debut propose pour une nouvelle etape. */
  defaultStart: string | null
  save: (input: StepInput) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const { step } = props
const linked = props.activities.find(({ id }) => id === (step ? step.activity_id : props.activityId))
const fields = reactive({
  activity_id: linked?.id ?? '',
  title: step?.title ?? '',
  starts_at: toLocalInput(step?.starts_at ?? props.defaultStart, props.timezone),
  ends_at: toLocalInput(step?.ends_at ?? null, props.timezone),
  travel_minutes: String(step?.travel_minutes ?? ''),
  address: step?.address ?? '',
  location: toCoordinatesInput(step),
  notes: step?.notes ?? '',
  visibility: (step?.visibility ?? linked?.visibility ?? 'participants') as Visibility,
})
const activity = computed(() => props.activities.find(({ id }) => id === fields.activity_id))
const options = computed(() => [
  { value: '', label: t('planning.noActivity') },
  ...props.activities.map(({ id, name }) => ({ value: id, label: name })),
])

// Une nouvelle etape reprend la visibilite de l'activite choisie.
watch(activity, (chosen) => {
  if (!step && chosen) {
    fields.visibility = chosen.visibility
  }
})

const RANK: Record<Visibility, number> = { organizers: 0, participants: 1, everyone: 2 }
const isRestricted = computed(
  () => activity.value !== undefined && RANK[activity.value.visibility] < RANK[fields.visibility],
)

/** Envoie l'etape ; un champ vide est transmis comme null. */
async function send(): Promise<void> {
  const location = parseCoordinates(fields.location)
  if (location === undefined) {
    errors.value = { latitude: t('map.invalid') }
    return
  }
  await submit(() =>
    props.save({
      activity_id: fields.activity_id || null,
      title: fields.title || null,
      starts_at: fields.starts_at,
      ends_at: fields.ends_at || null,
      travel_minutes: fields.travel_minutes || null,
      address: fields.address || null,
      latitude: location?.latitude ?? null,
      longitude: location?.longitude ?? null,
      notes: fields.notes || null,
      visibility: fields.visibility,
    }),
  )
}
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <SelectField
      v-model="fields.activity_id"
      :label="t('planning.activity')"
      :options="options"
      :error="errors.activity_id"
    />
    <TextField
      v-model="fields.title"
      :label="t('planning.stepTitle')"
      :hint="t('planning.stepTitleHint')"
      maxlength="120"
      :error="errors.title"
    />
    <div class="grid gap-4 sm:grid-cols-2">
      <TextField
        v-model="fields.starts_at"
        :label="t('planning.start')"
        type="datetime-local"
        required
        :error="errors.starts_at"
      />
      <TextField v-model="fields.ends_at" :label="t('planning.end')" type="datetime-local" :error="errors.ends_at" />
    </div>
    <TextField
      v-model="fields.travel_minutes"
      :label="t('planning.travelMinutes')"
      inputmode="numeric"
      :error="errors.travel_minutes"
    />
    <TextField
      v-model="fields.address"
      :label="t('planning.address')"
      :hint="t('planning.addressHint')"
      :error="errors.address"
    />
    <LocationField v-model="fields.location" :hint="t('map.stepHint')" :error="errors.latitude || errors.longitude" />
    <TextArea
      v-model="fields.notes"
      :label="t('planning.notes')"
      :hint="t('planning.notesHint')"
      :error="errors.notes"
    />
    <VisibilityField
      v-model="fields.visibility"
      :hint="isRestricted ? t('planning.restricted') : undefined"
      :error="errors.visibility"
    />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
