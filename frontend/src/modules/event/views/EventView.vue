<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '../api'
import EventFacts from '../components/EventFacts.vue'

const props = defineProps<{ id: string }>()

const { t } = useI18n()
const { data: event, state, load } = useAsync(() => eventApi.get(props.id))
</script>

<template>
  <AppLayout :title="event?.name">
    <AsyncState :state="state" @retry="load">
      <template v-if="event">
        <EventFacts :event="event" class="text-lg" />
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
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'events' }" class="font-semibold text-violet-800 underline">
      {{ t('event.list.back') }}
    </RouterLink>
  </AppLayout>
</template>
