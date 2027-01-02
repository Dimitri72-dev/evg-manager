<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { contactApi } from '../api'
import ContactCard from '../components/ContactCard.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, contacts] = await Promise.all([eventApi.get(props.eventId), contactApi.list(props.eventId)])
  return { canEdit: event.can.update, contacts }
})
</script>

<template>
  <AppLayout :title="t('contact.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <RouterLink
          v-if="data.canEdit"
          :to="{ name: 'contact-create', params: { eventId } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('contact.add') }}
        </RouterLink>
        <p v-if="!data.contacts.length" class="text-slate-600">{{ t('contact.empty') }}</p>
        <ul class="grid gap-3">
          <li
            v-for="contact in data.contacts"
            :key="contact.id"
            class="flex items-start justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm"
          >
            <div class="min-w-0">
              <ContactCard :contact="contact" />
              <p class="text-sm text-slate-600">{{ t(`visibility.${contact.visibility}`) }}</p>
            </div>
            <RouterLink
              v-if="data.canEdit"
              :to="{ name: 'contact', params: { eventId, id: contact.id } }"
              class="inline-flex min-h-11 shrink-0 items-center font-semibold text-violet-800 underline"
              :aria-label="t('contact.editNamed', { name: contact.name })"
            >
              {{ t('contact.editLink') }}
            </RouterLink>
          </li>
        </ul>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
