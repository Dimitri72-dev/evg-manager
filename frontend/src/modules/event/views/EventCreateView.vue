<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi, type EventInput } from '../api'
import EventForm from '../components/EventForm.vue'

const { t } = useI18n()
const router = useRouter()

/** Cree l'evenement puis ouvre sa fiche. */
async function create(input: EventInput): Promise<void> {
  const event = await eventApi.create(input)
  await router.replace({ name: 'event', params: { id: event.id } })
}
</script>

<template>
  <AppLayout :title="t('event.create.title')">
    <EventForm :submit-label="t('event.create.submit')" :save="create" />
  </AppLayout>
</template>
