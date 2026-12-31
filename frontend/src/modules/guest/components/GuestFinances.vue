<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { formatCents } from '@/utils/money'
import { guestApi } from '../api'

const { t } = useI18n()
const { data: finances, state } = useAsync(guestApi.finances)

const money = (cents: number): string => formatCents(cents, finances.value?.currency ?? 'EUR')
// Rien a montrer a qui n'est concerne par aucune ecriture.
const isConcerned = computed(() => {
  const own = finances.value
  return own !== null && Boolean(own.paid_cents || own.share_cents || own.sent_cents || own.received_cents)
})
const balance = computed(() => {
  const cents = finances.value?.balance_cents ?? 0
  return cents === 0
    ? t('guest.finances.even')
    : t(`guest.finances.${cents > 0 ? 'receives' : 'owes'}`, { amount: money(Math.abs(cents)) })
})
</script>

<template>
  <FormMessage v-if="state === 'failed'" kind="error" :message="t('guest.finances.failed')" />
  <section v-else-if="finances && isConcerned" class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('guest.finances.title') }}</h2>
    <p class="text-2xl font-extrabold text-violet-900">{{ balance }}</p>
    <p v-if="!finances.is_closed" class="text-slate-600">{{ t('guest.finances.provisional') }}</p>
    <ul v-if="finances.payments.length" class="grid gap-2">
      <li
        v-for="payment in finances.payments"
        :key="payment.direction + payment.name + payment.amount_cents"
        class="rounded-2xl bg-violet-50 p-3 font-semibold break-words"
      >
        {{ t(`guest.finances.${payment.direction}`, { name: payment.name, amount: money(payment.amount_cents) }) }}
      </li>
    </ul>
    <details v-if="finances.expenses.length">
      <summary class="min-h-11 cursor-pointer py-2 font-semibold text-violet-800">
        {{ t('guest.finances.shares') }}
      </summary>
      <ul class="grid gap-2">
        <li v-for="(expense, index) in finances.expenses" :key="index" class="flex justify-between gap-3">
          <span class="min-w-0 break-words">{{ expense.label }}</span>
          <span class="shrink-0">{{ money(expense.share_cents) }}</span>
        </li>
      </ul>
    </details>
  </section>
</template>
