<script setup lang="ts">
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import LocationField from '@/components/LocationField.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import VisibilityField from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import { toLocalInput } from '@/utils/dates'
import { parseCoordinates, toCoordinatesInput } from '@/utils/map'
import { parseEuros, toEurosInput } from '@/utils/money'
import type { Accommodation, AccommodationInput } from '../api'

const props = defineProps<{
  accommodation?: Accommodation
  timezone: string
  save: (input: AccommodationInput) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const { accommodation } = props
const fields = reactive({
  name: accommodation?.name ?? '',
  address: accommodation?.address ?? '',
  location: toCoordinatesInput(accommodation),
  description: accommodation?.description ?? '',
  check_in_at: toLocalInput(accommodation?.check_in_at ?? null, props.timezone),
  check_out_at: toLocalInput(accommodation?.check_out_at ?? null, props.timezone),
  capacity: String(accommodation?.capacity ?? ''),
  access_info: accommodation?.access_info ?? '',
  price: toEurosInput(accommodation?.price_cents ?? null),
  owner_contact: accommodation?.owner_contact ?? '',
  booking_notes: accommodation?.booking_notes ?? '',
  visibility: accommodation?.visibility ?? ('participants' as const),
})

/** Envoie la fiche ; un champ vide est transmis comme null. */
async function send(): Promise<void> {
  const price = parseEuros(fields.price)
  const location = parseCoordinates(fields.location)
  if (price === undefined || location === undefined) {
    errors.value = {
      ...(price === undefined && { price_cents: t('accommodation.invalidAmount') }),
      ...(location === undefined && { latitude: t('map.invalid') }),
    }
    return
  }
  await submit(() =>
    props.save({
      name: fields.name,
      address: fields.address || null,
      latitude: location?.latitude ?? null,
      longitude: location?.longitude ?? null,
      description: fields.description || null,
      check_in_at: fields.check_in_at || null,
      check_out_at: fields.check_out_at || null,
      capacity: fields.capacity || null,
      access_info: fields.access_info || null,
      price_cents: price,
      owner_contact: fields.owner_contact || null,
      booking_notes: fields.booking_notes || null,
      visibility: fields.visibility,
    }),
  )
}
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField v-model="fields.name" :label="t('accommodation.name')" required maxlength="120" :error="errors.name" />
    <VisibilityField v-model="fields.visibility" :error="errors.visibility" />
    <TextField v-model="fields.address" :label="t('accommodation.address')" :error="errors.address" />
    <LocationField v-model="fields.location" :error="errors.latitude || errors.longitude" />
    <TextField
      v-model="fields.check_in_at"
      :label="t('accommodation.checkIn')"
      type="datetime-local"
      :hint="t('accommodation.dateHint')"
      :error="errors.check_in_at"
    />
    <TextField
      v-model="fields.check_out_at"
      :label="t('accommodation.checkOut')"
      type="datetime-local"
      :error="errors.check_out_at"
    />
    <TextField
      v-model="fields.capacity"
      :label="t('accommodation.capacity')"
      :hint="t('accommodation.capacityHint')"
      inputmode="numeric"
      :error="errors.capacity"
    />
    <TextArea v-model="fields.description" :label="t('accommodation.description')" :error="errors.description" />
    <TextArea
      v-model="fields.access_info"
      :label="t('accommodation.access')"
      :hint="t('accommodation.accessHint')"
      :error="errors.access_info"
    />
    <fieldset class="grid gap-4 rounded-2xl bg-violet-50 p-4">
      <legend class="sr-only">{{ t('accommodation.organizersOnly') }}</legend>
      <p aria-hidden="true" class="font-bold">{{ t('accommodation.organizersOnly') }}</p>
      <TextField
        v-model="fields.price"
        :label="t('accommodation.price')"
        inputmode="decimal"
        :error="errors.price_cents"
      />
      <TextField
        v-model="fields.owner_contact"
        :label="t('accommodation.owner')"
        autocomplete="off"
        :error="errors.owner_contact"
      />
      <TextArea v-model="fields.booking_notes" :label="t('accommodation.booking')" :error="errors.booking_notes" />
    </fieldset>
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
