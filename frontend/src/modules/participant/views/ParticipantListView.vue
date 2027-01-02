<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { usePagedList } from '@/composables/usePagedList'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { participantApi } from '../api'
import AddParticipantForm from '../components/AddParticipantForm.vue'
import InviteByEmail from '../components/InviteByEmail.vue'
import JoinLinks from '../components/JoinLinks.vue'
import JoinRequests from '../components/JoinRequests.vue'
import ReminderSettings from '../components/ReminderSettings.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data: event } = useAsync(() => eventApi.get(props.eventId))
const {
  items: participants,
  state,
  load,
  refresh,
  hasMore,
  loadMore,
  pending,
  failure,
} = usePagedList((page) => participantApi.list(props.eventId, page))
</script>

<template>
  <AppLayout :title="t('participant.title')">
    <p v-if="event" class="text-lg break-words">{{ event.name }}</p>
    <JoinRequests v-if="event?.can.manage_participants" :event-id="eventId" @approved="refresh" />
    <AsyncState :state="state" @retry="load">
      <ul class="grid gap-3">
        <li v-for="participant in participants" :key="participant.id">
          <component
            :is="event?.can.manage_participants ? RouterLink : 'div'"
            :to="event?.can.manage_participants ? { name: 'participant', params: { eventId, id: participant.id } } : undefined"
            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-white p-4 shadow-sm"
          >
            <span class="min-w-0 font-bold break-words text-violet-900">
              {{ participant.display_name }}
              <span v-if="participant.is_honoree" class="font-normal text-slate-700">
                · {{ t('participant.honoree') }}
              </span>
              <span v-if="participant.is_organizer" class="font-normal text-slate-700">
                · {{ t('participant.organizer') }}
              </span>
            </span>
            <span class="rounded-full bg-violet-100 px-3 py-1 text-sm text-violet-900">
              {{ t(`participant.status.${participant.status}`) }}
            </span>
          </component>
        </li>
      </ul>
      <FormMessage kind="error" :message="failure" />
      <AppButton v-if="hasMore" variant="secondary" :pending="pending" @click="loadMore">
        {{ t('common.more') }}
      </AppButton>
      <template v-if="event?.can.manage_participants">
        <AddParticipantForm :event-id="eventId" @added="refresh" />
        <InviteByEmail :event-id="eventId" :participants="participants" @refresh="refresh" />
        <ReminderSettings :event="event" />
        <JoinLinks :event-id="eventId" :event-name="event.name" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
