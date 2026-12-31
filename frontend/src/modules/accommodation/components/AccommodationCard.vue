<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { formatPeriod } from '@/utils/dates'
import type { Accommodation, Room, Sleeper } from '../api'

const props = defineProps<{
  eventId: string
  accommodation: Accommodation
  participants: Sleeper[]
  timezone: string
  canManage: boolean
}>()

const { t } = useI18n()

const names = computed(() => new Map(props.participants.map((person) => [person.id, person])))
const housed = computed(() => new Set(props.accommodation.rooms.flatMap((room) => room.participant_ids)))
const withoutBed = computed(() =>
  props.participants
    .filter(({ id, status }) => status === 'confirmed' && !housed.value.has(id))
    .map((person) => person.display_name),
)

/** Noms des occupants ; signale ceux qui ne viennent plus. */
const occupants = (room: Room): string =>
  room.participant_ids
    .flatMap((id) => names.value.get(id) ?? [])
    .map((person) =>
      person.status === 'declined' ? `${person.display_name} (${t('accommodation.room.declined')})` : person.display_name,
    )
    .join(', ') || t('accommodation.room.free')
</script>

<template>
  <article class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <header class="grid gap-1">
      <h2 class="text-xl font-bold break-words">{{ accommodation.name }}</h2>
      <p v-if="accommodation.address" class="break-words">{{ accommodation.address }}</p>
      <p v-if="accommodation.check_in_at" class="text-slate-600">
        {{ formatPeriod(accommodation.check_in_at, accommodation.check_out_at, timezone) }}
      </p>
      <p v-if="accommodation.capacity" class="text-slate-600">
        {{ t('accommodation.beds', accommodation.capacity) }}
      </p>
      <p class="text-sm text-slate-600">
        {{ t('visibility.label') }} : {{ t(`visibility.${accommodation.visibility}`) }}
      </p>
    </header>
    <ul v-if="accommodation.rooms.length" class="grid gap-2">
      <li v-for="room in accommodation.rooms" :key="room.id" class="grid gap-1 rounded-2xl bg-violet-50 p-3">
        <div class="flex justify-between gap-3">
          <h3 class="min-w-0 font-bold break-words">{{ room.name }}</h3>
          <p class="shrink-0 text-sm">
            {{ t('accommodation.room.taken', { count: room.participant_ids.length, beds: room.beds }) }}
          </p>
        </div>
        <p class="break-words text-slate-700">{{ occupants(room) }}</p>
        <RouterLink
          v-if="canManage"
          :to="{ name: 'room', params: { eventId, accommodationId: accommodation.id, id: room.id } }"
          class="flex min-h-11 items-center font-semibold text-violet-800 underline"
        >
          {{ t('accommodation.room.editNamed', { name: room.name }) }}
        </RouterLink>
      </li>
    </ul>
    <p v-if="accommodation.rooms.length" class="break-words" :class="{ 'text-amber-900': withoutBed.length }">
      {{
        withoutBed.length
          ? t('accommodation.withoutBed', { names: withoutBed.join(', ') })
          : t('accommodation.everyoneHoused')
      }}
    </p>
    <template v-if="canManage">
      <RouterLink
        :to="{ name: 'room-new', params: { eventId, accommodationId: accommodation.id } }"
        class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
      >
        {{ t('accommodation.room.add') }}
      </RouterLink>
      <RouterLink
        :to="{ name: 'accommodation', params: { eventId, id: accommodation.id } }"
        class="font-semibold text-violet-800 underline"
      >
        {{ t('accommodation.edit') }}
      </RouterLink>
    </template>
  </article>
</template>
