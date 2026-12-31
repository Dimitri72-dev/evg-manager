<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { tripApi } from '../api'
import TripCard from '../components/TripCard.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, trips] = await Promise.all([eventApi.get(props.eventId), tripApi.list(props.eventId)])
  return { event, ...trips }
})

/** Confirmes qui ne sont ni conducteurs ni passagers d'aucun trajet. */
const withoutSeat = computed(() => {
  const seated = new Set(data.value?.trips.flatMap((trip) => [trip.driver_id, ...trip.passenger_ids]))
  return (data.value?.participants ?? [])
    .filter(({ id, status }) => status === 'confirmed' && !seated.has(id))
    .map((person) => person.display_name)
    .join(', ')
})
</script>

<template>
  <AppLayout :title="t('transport.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <RouterLink
          v-if="data.event.can.manage_logistics"
          :to="{ name: 'trip-new', params: { eventId } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('transport.add') }}
        </RouterLink>
        <p v-if="!data.trips.length" class="text-slate-600">{{ t('transport.empty') }}</p>
        <p v-else-if="withoutSeat" class="break-words text-amber-900">
          {{ t('transport.withoutSeat', { names: withoutSeat }) }}
        </p>
        <TripCard
          v-for="trip in data.trips"
          :key="trip.id"
          :event-id="eventId"
          :trip="trip"
          :participants="data.participants"
          :timezone="data.event.timezone"
          :can-manage="data.event.can.manage_logistics"
        />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
