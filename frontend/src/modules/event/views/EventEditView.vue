<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi, type EventInput } from '../api'
import DeleteEventForm from '../components/DeleteEventForm.vue'
import EventForm from '../components/EventForm.vue'

const props = defineProps<{ id: string }>()

const { t } = useI18n()
const router = useRouter()
const { data: event, state, load } = useAsync(() => eventApi.get(props.id))

/** Enregistre les modifications puis revient a la fiche. */
async function save(input: EventInput): Promise<void> {
  await eventApi.update(props.id, input)
  await router.push({ name: 'event', params: { id: props.id } })
}
</script>

<template>
  <AppLayout :title="t('event.edit.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="event">
        <EventForm :event="event" :submit-label="t('user.account.save')" :save="save" />
        <DeleteEventForm v-if="event.can.delete" :event="event" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id } }" class="font-semibold text-violet-800 underline">
      {{ t('event.edit.back') }}
    </RouterLink>
  </AppLayout>
</template>
