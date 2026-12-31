<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { formatPeriod } from '@/utils/dates'
import type { GuestTrip } from '../api'

const props = defineProps<{
  trip: Pick<GuestTrip, 'departs_at' | 'departure_address' | 'arrival_address' | 'meeting_point'>
  timezone: string
}>()

const { t } = useI18n()

const places = computed(() =>
  [
    { label: t('transport.from'), address: props.trip.departure_address },
    { label: t('transport.to'), address: props.trip.arrival_address },
  ].flatMap(({ label, address }) => (address ? [{ label, address }] : [])),
)

/** Recherche sur OpenStreetMap : l'adresse n'est transmise qu'au clic. */
const mapUrl = (address: string): string =>
  `https://www.openstreetmap.org/search?query=${encodeURIComponent(address)}`
</script>

<template>
  <p v-if="trip.departs_at">{{ t('transport.departsAt') }} : {{ formatPeriod(trip.departs_at, null, timezone) }}</p>
  <p v-if="trip.meeting_point" class="break-words whitespace-pre-line">
    {{ t('transport.meeting') }} : {{ trip.meeting_point }}
  </p>
  <p v-for="place in places" :key="place.label" class="break-words">
    {{ place.label }} : {{ place.address }}
    <a
      :href="mapUrl(place.address)"
      target="_blank"
      rel="noopener noreferrer"
      class="font-semibold text-violet-800 underline"
      :aria-label="t('transport.mapFor', { address: place.address })"
    >{{ t('transport.map') }}</a>
  </p>
</template>
