<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { formatCents } from '@/utils/money'
import { financeApi } from '../api'
import ContributorRow from '../components/ContributorRow.vue'
import DuesForm from '../components/DuesForm.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, contributions] = await Promise.all([
    eventApi.get(props.eventId),
    financeApi.contributions(props.eventId),
  ])
  return { event, contributions }
})
const hasTreasurer = computed(() => data.value?.contributions.participants.some((person) => person.is_treasurer))
const canEdit = computed(() => data.value?.event.can.manage_finances && !data.value.contributions.closed_at)
const money = (cents: number): string => formatCents(cents, data.value?.event.currency ?? 'EUR')

/** Reprend la situation calculee par l'API ; un echec laisse l'ancienne affichee. */
async function refresh(): Promise<void> {
  const contributions = await financeApi.contributions(props.eventId).catch(() => null)
  if (contributions && data.value) {
    data.value = { ...data.value, contributions }
  }
}
</script>

<template>
  <AppLayout :title="t('contribution.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p class="text-lg break-words">{{ data.event.name }}</p>
        <p v-if="data.contributions.due_cents" class="text-lg font-bold">
          {{
            t('contribution.progress', {
              paid: money(data.contributions.paid_cents),
              due: money(data.contributions.due_cents),
            })
          }}
        </p>
        <p v-if="data.contributions.closed_at" class="rounded-2xl bg-amber-100 p-4 text-amber-950">
          {{ t('contribution.closed') }}
        </p>
        <div v-else-if="!hasTreasurer" class="grid gap-2 rounded-2xl bg-amber-100 p-4 text-amber-950">
          <p>{{ t('contribution.noTreasurer') }}</p>
          <RouterLink :to="{ name: 'accounts', params: { eventId } }" class="font-bold underline">
            {{ t('contribution.chooseTreasurer') }}
          </RouterLink>
        </div>
        <section class="grid gap-1 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('contribution.people') }}</h2>
          <ul class="grid divide-y divide-slate-200">
            <ContributorRow
              v-for="person in data.contributions.participants"
              :key="person.id"
              :event-id="eventId"
              :person="person"
              :currency="data.event.currency"
              :editable="Boolean(canEdit && hasTreasurer)"
              @recorded="refresh"
            />
          </ul>
          <p v-if="canEdit" class="text-sm text-slate-600">{{ t('contribution.cancelHint') }}</p>
        </section>
        <DuesForm
          v-if="canEdit"
          :event-id="eventId"
          :people="data.contributions.participants"
          @saved="refresh"
        />
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'accounts', params: { eventId } }">{{ t('finance.accounts') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
