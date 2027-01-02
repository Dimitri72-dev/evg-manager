<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '../api'
import EventChecklist from '../components/EventChecklist.vue'
import EventCountdown from '../components/EventCountdown.vue'
import EventFacts from '../components/EventFacts.vue'
import FinanceFacts from '../components/FinanceFacts.vue'
import LeaveEvent from '../components/LeaveEvent.vue'
import LinksCard from '../components/LinksCard.vue'
import ParticipantSummary from '../components/ParticipantSummary.vue'
import TaskFacts from '../components/TaskFacts.vue'

const props = defineProps<{ id: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, dashboard] = await Promise.all([eventApi.get(props.id), eventApi.dashboard(props.id)])
  return { event, dashboard }
})
const event = computed(() => data.value?.event)
</script>

<template>
  <AppLayout :title="event?.name">
    <AsyncState :state="state" @retry="load">
      <template v-if="data && event">
        <EventFacts :event="event" class="text-lg" />
        <EventCountdown :countdown="data.dashboard.countdown" />
        <ParticipantSummary :event-id="event.id" :participants="data.dashboard.participants" :join-requests="data.dashboard.join_requests" />
        <LinksCard
          v-if="!event.starts_at"
          :event-id="event.id"
          :title="t('availability.title')"
          :intro="t('availability.intro')"
          :links="[{ name: 'availability', label: t('availability.link') }]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('task.title')"
          :intro="t('task.intro')"
          :links="[{ name: 'tasks', label: t('task.link') }]"
        >
          <TaskFacts :event-id="event.id" :tasks="data.dashboard.tasks" />
        </LinksCard>
        <LinksCard
          :event-id="event.id"
          :title="t('program.title')"
          :intro="t('program.intro')"
          :links="[
            { name: 'planning', label: t('program.planning') },
            { name: 'activities', label: t('program.activities') },
            { name: 'map', label: t('map.link') },
          ]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('accommodation.title')"
          :intro="t('accommodation.intro')"
          :links="[{ name: 'accommodations', label: t('accommodation.link') }]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('transport.title')"
          :intro="t('transport.intro')"
          :links="[{ name: 'trips', label: t('transport.link') }]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('contact.title')"
          :intro="t('contact.intro')"
          :links="[{ name: 'contacts', label: t('contact.link') }]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('gallery.title')"
          :intro="t('gallery.intro')"
          :links="[{ name: 'gallery', label: t('gallery.link') }]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('poll.title')"
          :intro="t('poll.intro')"
          :links="[{ name: 'polls', label: t('poll.link') }]"
        />
        <LinksCard
          :event-id="event.id"
          :title="t('finance.title')"
          :intro="t('finance.intro')"
          :links="[
            { name: 'budget', label: t('finance.budget') },
            { name: 'contributions', label: t('finance.contributions') },
            { name: 'expenses', label: t('finance.expenses') },
            { name: 'accounts', label: t('finance.accounts') },
          ]"
        >
          <FinanceFacts :finances="data.dashboard.finances" :currency="event.currency" />
        </LinksCard>
        <section v-if="event.can.manage_members" class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
          <header>
            <h2 class="text-xl font-bold">{{ t('member.title') }}</h2>
            <p class="text-slate-600">{{ t('member.intro') }}</p>
          </header>
          <RouterLink
            :to="{ name: 'members', params: { id: event.id } }"
            class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
          >
            {{ t('member.link') }}
          </RouterLink>
        </section>
        <EventChecklist :checklist="data.dashboard.checklist" />
        <section v-if="event.description" class="grid gap-2 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('event.description') }}</h2>
          <p class="break-words whitespace-pre-line">{{ event.description }}</p>
        </section>
        <section v-if="event.practical_info" class="grid gap-2 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('event.practicalInfo') }}</h2>
          <p class="break-words whitespace-pre-line">{{ event.practical_info }}</p>
        </section>
        <RouterLink
          v-if="event.can.update"
          :to="{ name: 'event-edit', params: { id: event.id } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('event.edit.title') }}
        </RouterLink>
        <LeaveEvent v-if="event.role === 'co_organizer'" :event-id="event.id" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'events' }" class="font-semibold text-violet-800 underline">
      {{ t('event.list.back') }}
    </RouterLink>
  </AppLayout>
</template>
