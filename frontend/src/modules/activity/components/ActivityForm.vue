<script setup lang="ts">
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import LocationField from '@/components/LocationField.vue'
import SelectField from '@/components/SelectField.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import VisibilityField from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import { parseCoordinates, toCoordinatesInput } from '@/utils/map'
import { parseEuros, toEurosInput } from '@/utils/money'
import { BOOKING_STATUSES, type Activity, type ActivityInput } from '../api'

const props = defineProps<{ activity?: Activity; save: (input: ActivityInput) => Promise<void> }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const activity = props.activity
const text = (value: string | number | null | undefined): string => String(value ?? '')
const fields = reactive({
  name: text(activity?.name),
  description: text(activity?.description),
  duration_minutes: text(activity?.duration_minutes),
  address: text(activity?.address),
  price_per_person: toEurosInput(activity?.price_per_person_cents ?? null),
  price_total: toEurosInput(activity?.price_total_cents ?? null),
  min_participants: text(activity?.min_participants),
  max_participants: text(activity?.max_participants),
  location: toCoordinatesInput(activity),
  website: text(activity?.website),
  contact: text(activity?.contact),
  booking_notes: text(activity?.booking_notes),
  booking_status: activity?.booking_status ?? ('idea' as const),
  visibility: activity?.visibility ?? ('participants' as const),
})
const statuses = BOOKING_STATUSES.map((value) => ({ value, label: t(`activity.booking.${value}`) }))

/** Envoie la fiche ; un champ vide est transmis comme null. */
async function send(): Promise<void> {
  const perPerson = parseEuros(fields.price_per_person)
  const total = parseEuros(fields.price_total)
  const location = parseCoordinates(fields.location)
  if (perPerson === undefined || total === undefined || location === undefined) {
    const message = t('activity.invalidAmount')
    errors.value = {
      ...(perPerson === undefined && { price_per_person_cents: message }),
      ...(total === undefined && { price_total_cents: message }),
      ...(location === undefined && { latitude: t('map.invalid') }),
    }
    return
  }
  await submit(() =>
    props.save({
      name: fields.name,
      description: fields.description || null,
      duration_minutes: fields.duration_minutes || null,
      address: fields.address || null,
      price_per_person_cents: perPerson,
      price_total_cents: total,
      min_participants: fields.min_participants || null,
      max_participants: fields.max_participants || null,
      latitude: location?.latitude ?? null,
      longitude: location?.longitude ?? null,
      website: fields.website || null,
      contact: fields.contact || null,
      booking_notes: fields.booking_notes || null,
      booking_status: fields.booking_status,
      visibility: fields.visibility,
    }),
  )
}
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField v-model="fields.name" :label="t('activity.name')" required maxlength="120" :error="errors.name" />
    <SelectField
      v-model="fields.booking_status"
      :label="t('activity.booking.label')"
      :options="statuses"
      :hint="fields.booking_status === 'cancelled' ? t('activity.cancelledHint') : undefined"
      :error="errors.booking_status"
    />
    <VisibilityField v-model="fields.visibility" :error="errors.visibility" />
    <TextArea
      v-model="fields.description"
      :label="t('activity.description')"
      :hint="t('activity.descriptionHint')"
      :error="errors.description"
    />
    <TextField v-model="fields.address" :label="t('activity.address')" :error="errors.address" />
    <LocationField v-model="fields.location" :error="errors.latitude || errors.longitude" />
    <TextField
      v-model="fields.website"
      :label="t('activity.website')"
      :hint="t('activity.websiteHint')"
      inputmode="url"
      :error="errors.website"
    />
    <div class="grid gap-4 sm:grid-cols-2">
      <TextField
        v-model="fields.duration_minutes"
        :label="t('activity.duration')"
        inputmode="numeric"
        class="sm:col-span-2"
        :error="errors.duration_minutes"
      />
      <TextField
        v-model="fields.price_per_person"
        :label="t('activity.pricePerPerson')"
        inputmode="decimal"
        :error="errors.price_per_person_cents"
      />
      <TextField
        v-model="fields.price_total"
        :label="t('activity.priceTotal')"
        inputmode="decimal"
        :error="errors.price_total_cents"
      />
      <TextField
        v-model="fields.min_participants"
        :label="t('activity.min')"
        inputmode="numeric"
        :error="errors.min_participants"
      />
      <TextField
        v-model="fields.max_participants"
        :label="t('activity.max')"
        inputmode="numeric"
        :error="errors.max_participants"
      />
    </div>
    <fieldset class="grid gap-4 rounded-2xl bg-violet-50 p-4">
      <legend class="sr-only">{{ t('activity.organizersOnly') }}</legend>
      <p aria-hidden="true" class="font-bold">{{ t('activity.organizersOnly') }}</p>
      <TextField v-model="fields.contact" :label="t('activity.contact')" autocomplete="off" :error="errors.contact" />
      <TextArea v-model="fields.booking_notes" :label="t('activity.bookingNotes')" :error="errors.booking_notes" />
    </fieldset>
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
