<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import { usePagedList } from '@/composables/usePagedList'
import AppLayout from '@/layouts/AppLayout.vue'
import { useSessionStore } from '@/stores/session'
import { eventApi } from '../api'
import EventFacts from '../components/EventFacts.vue'
import ReceivedInvitations from '../components/ReceivedInvitations.vue'

const { t } = useI18n()
const session = useSessionStore()
const { items: events, state, load, hasMore, loadMore, pending, failure } = usePagedList(eventApi.list)
</script>

<template>
  <AppLayout :title="t('event.list.title')">
    <p class="text-lg">{{ t('home.hello', { name: session.user?.name }) }}</p>
    <ReceivedInvitations />
    <AsyncState :state="state" @retry="load">
      <p v-if="events.length === 0" class="rounded-3xl bg-white p-6 text-lg shadow-sm">{{ t('event.list.empty') }}</p>
      <ul v-else class="grid gap-4">
        <li v-for="event in events" :key="event.id">
          <RouterLink
            :to="{ name: 'event', params: { id: event.id } }"
            class="grid gap-2 rounded-3xl bg-white p-5 shadow-sm hover:shadow-md"
          >
            <h2 class="text-xl font-bold break-words text-violet-900">{{ event.name }}</h2>
            <EventFacts :event="event" />
          </RouterLink>
        </li>
      </ul>
      <FormMessage kind="error" :message="failure" />
      <AppButton v-if="hasMore" variant="secondary" :pending="pending" @click="loadMore">
        {{ t('common.more') }}
      </AppButton>
    </AsyncState>
    <RouterLink
      :to="{ name: 'event-create' }"
      class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
    >
      {{ t('event.list.create') }}
    </RouterLink>
  </AppLayout>
</template>
