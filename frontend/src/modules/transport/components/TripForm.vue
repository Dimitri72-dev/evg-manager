<script setup lang="ts">
import { computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import LocationField from '@/components/LocationField.vue'
import SelectField from '@/components/SelectField.vue'
import TextField from '@/components/TextField.vue'
import VisibilityField from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import { toLocalInput } from '@/utils/dates'
import { parseCoordinates, toCoordinatesInput } from '@/utils/map'
import type { Traveller, Trip, TripInput } from '../api'

const props = defineProps<{
  trip?: Trip
  participants: Traveller[]
  timezone: string
  save: (input: TripInput) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const { trip } = props
const fields = reactive({
  label: trip?.label ?? '',
  driver_id: trip?.driver_id ?? '',
  seats: String(trip?.seats ?? 4),
  departs_at: toLocalInput(trip?.departs_at ?? null, props.timezone),
  location: toCoordinatesInput(trip),
  departure_address: trip?.departure_address ?? '',
  arrival_address: trip?.arrival_address ?? '',
  meeting_point: trip?.meeting_point ?? '',
  visibility: trip?.visibility ?? ('participants' as const),
})
const drivers = computed(() => [
  { value: '', label: t('transport.noDriver') },
  ...props.participants
    .filter(({ id, status }) => status !== 'declined' || id === trip?.driver_id)
    .map((person) => ({ value: person.id, label: person.display_name })),
])

/** Envoie la fiche ; un champ vide est transmis comme null. */
async function send(): Promise<void> {
  const { location: input, ...values } = fields
  const location = parseCoordinates(input)
  if (location === undefined) {
    errors.value = { latitude: t('map.invalid') }
    return
  }
  await submit(() =>
    props.save({
      ...values,
      driver_id: fields.driver_id || null,
      departs_at: fields.departs_at || null,
      departure_address: fields.departure_address || null,
      arrival_address: fields.arrival_address || null,
      meeting_point: fields.meeting_point || null,
      latitude: location?.latitude ?? null,
      longitude: location?.longitude ?? null,
    }),
  )
}
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField
      v-model="fields.label"
      :label="t('transport.label')"
      :hint="t('transport.labelHint')"
      required
      maxlength="120"
      :error="errors.label"
    />
    <SelectField
      v-model="fields.driver_id"
      :label="t('transport.driver')"
      :options="drivers"
      :error="errors.driver_id"
    />
    <TextField
      v-model="fields.seats"
      :label="t('transport.seats')"
      :hint="t('transport.seatsHint')"
      inputmode="numeric"
      :error="errors.seats"
    />
    <TextField
      v-model="fields.departs_at"
      :label="t('transport.departsAt')"
      type="datetime-local"
      :hint="t('transport.dateHint')"
      :error="errors.departs_at"
    />
    <TextField
      v-model="fields.meeting_point"
      :label="t('transport.meeting')"
      maxlength="500"
      :error="errors.meeting_point"
    />
    <LocationField v-model="fields.location" :label="t('map.meetingPin')" :error="errors.latitude || errors.longitude" />
    <TextField
      v-model="fields.departure_address"
      :label="t('transport.from')"
      maxlength="200"
      :error="errors.departure_address"
    />
    <TextField
      v-model="fields.arrival_address"
      :label="t('transport.to')"
      maxlength="200"
      :hint="t('transport.sharedHint')"
      :error="errors.arrival_address"
    />
    <VisibilityField v-model="fields.visibility" :error="errors.visibility" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
