<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { accommodationApi } from '../api'
import AccommodationCard from '../components/AccommodationCard.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, lodgings] = await Promise.all([eventApi.get(props.eventId), accommodationApi.list(props.eventId)])
  return { event, ...lodgings }
})
</script>

<template>
  <AppLayout :title="t('accommodation.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p v-if="!data.accommodations.length" class="text-slate-600">{{ t('accommodation.empty') }}</p>
        <AccommodationCard
          v-for="accommodation in data.accommodations"
          :key="accommodation.id"
          :event-id="eventId"
          :accommodation="accommodation"
          :participants="data.participants"
          :timezone="data.event.timezone"
          :can-manage="data.event.can.manage_logistics"
        />
        <RouterLink
          v-if="data.event.can.manage_logistics"
          :to="{ name: 'accommodation-new', params: { eventId } }"
          class="rounded-full border-2 border-violet-800 px-6 py-3 text-center font-bold text-violet-900"
        >
          {{ t('accommodation.add') }}
        </RouterLink>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
