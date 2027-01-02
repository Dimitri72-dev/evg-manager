<script setup lang="ts">
import { defineAsyncComponent } from 'vue'
import { useI18n } from 'vue-i18n'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { formatCents } from '@/utils/money'
import { financeApi } from '../api'
import BudgetForm from '../components/BudgetForm.vue'

// Charge a part : Chart.js ne sert qu'ici.
const BudgetChart = defineAsyncComponent(() => import('../components/BudgetChart.vue'))

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, budget] = await Promise.all([eventApi.get(props.eventId), financeApi.budget(props.eventId)])
  return { event, budget }
})

/** Reprend les totaux calcules par l'API ; un echec laisse les anciens affiches. */
async function refresh(): Promise<void> {
  const budget = await financeApi.budget(props.eventId).catch(() => null)
  if (budget && data.value) {
    data.value = { ...data.value, budget }
  }
}
</script>

<template>
  <AppLayout :title="t('budget.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p class="text-lg break-words">{{ data.event.name }}</p>
        <section class="grid gap-1 rounded-3xl bg-white p-5 shadow-sm">
          <p>{{ t('finance.planned') }}</p>
          <p class="text-3xl font-extrabold text-violet-900">
            {{ formatCents(data.budget.planned_cents, data.event.currency) }}
          </p>
          <template v-if="data.budget.planned_cents">
            <p v-if="data.budget.per_person_cents !== null">
              {{
                t(
                  'budget.perPerson',
                  { amount: formatCents(data.budget.per_person_cents, data.event.currency) },
                  data.budget.payers,
                )
              }}
            </p>
            <p v-else>{{ t('budget.nobody') }}</p>
          </template>
          <p>{{ t('budget.spent', { amount: formatCents(data.budget.spent_cents, data.event.currency) }) }}</p>
          <p
            v-if="data.budget.planned_cents"
            class="font-bold"
            :class="data.budget.spent_cents > data.budget.planned_cents ? 'text-rose-700' : 'text-emerald-800'"
          >
            {{
              t(data.budget.spent_cents > data.budget.planned_cents ? 'budget.over' : 'budget.remaining', {
                amount: formatCents(
                  Math.abs(data.budget.planned_cents - data.budget.spent_cents),
                  data.event.currency,
                ),
              })
            }}
          </p>
        </section>
        <BudgetChart
          v-if="data.budget.planned_cents || data.budget.spent_cents"
          :budget="data.budget"
          :currency="data.event.currency"
        />
        <BudgetForm
          :event-id="eventId"
          :budget="data.budget"
          :currency="data.event.currency"
          :editable="data.event.can.manage_finances"
          @saved="refresh"
        />
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'contributions', params: { eventId } }">{{ t('finance.contributions') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
