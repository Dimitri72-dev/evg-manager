<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { participantApi, type Participant } from '../api'
import AccessLinks from '../components/AccessLinks.vue'
import ParticipantForm from '../components/ParticipantForm.vue'
import RemoveParticipant from '../components/RemoveParticipant.vue'

const props = defineProps<{ eventId: string; id: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, participant] = await Promise.all([
    eventApi.get(props.eventId),
    participantApi.get(props.eventId, props.id),
  ])
  return { event, participant }
})

/** Reprend la fiche enregistree. */
function update(participant: Participant): void {
  if (data.value) {
    data.value = { ...data.value, participant }
  }
}
</script>

<template>
  <AppLayout :title="data?.participant.display_name">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <ParticipantForm :event-id="eventId" :participant="data.participant" @saved="update" />
        <template v-if="!data.participant.is_organizer">
          <!-- Designer le futur marie revoque ses liens : la cle recharge la liste. -->
          <AccessLinks
            :key="String(data.participant.is_honoree)"
            :event-id="eventId"
            :event-name="data.event.name"
            :participant="data.participant"
          />
          <RemoveParticipant :event-id="eventId" :participant-id="id" />
        </template>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'participants', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.backToList') }}
    </RouterLink>
  </AppLayout>
</template>
