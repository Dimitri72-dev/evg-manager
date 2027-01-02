<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { formatCalendarDay } from '@/utils/dates'
import { formatCents } from '@/utils/money'
import { financeApi } from '../api'
import ReceiptLink from '../components/ReceiptLink.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, expenses, accounts] = await Promise.all([
    eventApi.get(props.eventId),
    financeApi.expenses(props.eventId),
    financeApi.accounts(props.eventId),
  ])
  const names = new Map(accounts.participants.map(({ id, display_name: name }) => [id, name]))
  return { event, expenses, accounts, names }
})
const canEdit = computed(() => data.value?.event.can.manage_finances && !data.value.accounts.closed_at)
</script>

<template>
  <AppLayout :title="t('expense.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p class="text-lg break-words">{{ data.event.name }}</p>
        <p class="text-lg">
          {{ t('accounts.spent') }} :
          <strong>{{ formatCents(data.accounts.spent_cents, data.event.currency) }}</strong>
        </p>
        <RouterLink
          v-if="canEdit"
          :to="{ name: 'expense-create', params: { eventId } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('expense.add') }}
        </RouterLink>
        <p v-if="data.accounts.closed_at" class="rounded-2xl bg-amber-100 p-4 text-amber-950">
          {{ t('expense.closedHint') }}
        </p>
        <p v-if="!data.expenses.length" class="text-slate-600">{{ t('expense.empty') }}</p>
        <ul class="grid gap-3">
          <li v-for="expense in data.expenses" :key="expense.id">
            <component
              :is="canEdit ? RouterLink : 'div'"
              :to="canEdit ? { name: 'expense', params: { eventId, id: expense.id } } : undefined"
              class="flex items-start justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm"
            >
              <span class="grid min-w-0 gap-1">
                <span class="font-bold break-words text-violet-900">{{ expense.label }}</span>
                <span class="break-words text-slate-700">
                  {{ t('expense.paidByName', { name: data.names.get(expense.paid_by_id) ?? t('finance.unknown') }) }}
                </span>
                <span class="text-sm text-slate-600">
                  {{ formatCalendarDay(expense.spent_on) }} · {{ t(`expense.category.${expense.category}`) }}
                </span>
                <span class="text-sm text-slate-600">
                  {{ t('expense.split.count', expense.shares.length) }}
                </span>
              </span>
              <span class="shrink-0 font-extrabold">
                {{ formatCents(expense.amount_cents, data.event.currency) }}
              </span>
            </component>
            <ReceiptLink v-if="expense.receipt" :event-id="eventId" :expense="expense" class="px-4" />
          </li>
        </ul>
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'accounts', params: { eventId } }">{{ t('finance.accounts') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
