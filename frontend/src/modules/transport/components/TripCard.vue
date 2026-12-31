<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { Traveller, Trip } from '../api'
import TripPlaces from './TripPlaces.vue'

const props = defineProps<{
  eventId: string
  trip: Trip
  participants: Traveller[]
  timezone: string
  canManage: boolean
}>()

const { t } = useI18n()

/** Nom d'une personne ; signale si elle ne vient plus. */
function nameOf(id: string): string {
  const person = props.participants.find((participant) => participant.id === id)
  if (!person) {
    return ''
  }
  return person.status === 'declined' ? `${person.display_name} (${t('transport.declined')})` : person.display_name
}
const driver = computed(() => (props.trip.driver_id ? nameOf(props.trip.driver_id) : t('transport.noDriver')))
const passengers = computed(
  () => props.trip.passenger_ids.map(nameOf).filter(Boolean).join(', ') || t('transport.passengers.none'),
)
</script>

<template>
  <article class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold break-words">{{ trip.label }}</h2>
    <div class="grid gap-1">
      <TripPlaces :trip="trip" :timezone="timezone" />
      <p class="break-words">{{ t('transport.drivenBy', { name: driver }) }}</p>
      <p class="text-sm text-slate-600">{{ t('visibility.label') }} : {{ t(`visibility.${trip.visibility}`) }}</p>
    </div>
    <div class="grid gap-1 rounded-2xl bg-violet-50 p-3">
      <div class="flex justify-between gap-3">
        <h3 class="font-bold">{{ t('transport.passengers.title') }}</h3>
        <p class="shrink-0 text-sm">
          {{ t('transport.taken', { count: trip.passenger_ids.length, seats: trip.seats }) }}
        </p>
      </div>
      <p class="break-words text-slate-700">{{ passengers }}</p>
    </div>
    <RouterLink
      v-if="canManage"
      :to="{ name: 'trip', params: { eventId, id: trip.id } }"
      class="font-semibold break-words text-violet-800 underline"
    >
      {{ t('transport.manage', { name: trip.label }) }}
    </RouterLink>
  </article>
</template>
