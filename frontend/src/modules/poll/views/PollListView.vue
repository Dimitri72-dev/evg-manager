<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { pollApi } from '../api'
import PollCard from '../components/PollCard.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, polls] = await Promise.all([eventApi.get(props.eventId), pollApi.list(props.eventId)])
  return { event, polls }
})

/** Vote, puis recharge les resultats sans masquer la page. */
async function cast(id: string, optionIds: string[]): Promise<void> {
  await pollApi.vote(props.eventId, id, optionIds)
  const polls = await pollApi.list(props.eventId)
  if (data.value) {
    data.value = { ...data.value, polls }
  }
}
</script>

<template>
  <AppLayout :title="t('poll.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <RouterLink
          v-if="data.event.can.manage_program"
          :to="{ name: 'poll-new', params: { eventId } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('poll.new') }}
        </RouterLink>
        <p v-if="!data.polls.length" class="text-slate-600">{{ t('poll.empty') }}</p>
        <PollCard
          v-for="poll in data.polls"
          :key="poll.id"
          :poll="poll"
          :voters="poll.voters"
          :timezone="data.event.timezone"
          :cast="(optionIds) => cast(poll.id, optionIds)"
        >
          <p class="text-sm text-slate-600">{{ t('visibility.label') }} : {{ t(`visibility.${poll.visibility}`) }}</p>
          <RouterLink
            v-if="data.event.can.manage_program"
            :to="{ name: 'poll', params: { eventId, id: poll.id } }"
            class="font-semibold text-violet-800 underline"
          >
            {{ t('poll.manage') }}
          </RouterLink>
        </PollCard>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
