<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { formatCents } from '@/utils/money'
import type { AccountHolder } from '../api'

const props = defineProps<{ people: AccountHolder[]; currency: string }>()

const { t } = useI18n()
const money = (cents: number): string => formatCents(cents, props.currency)

/** Decrit un solde : les mots, et pas seulement la couleur, donnent le sens. */
function describe(balance: number): string {
  if (balance === 0) {
    return t('accounts.balances.even')
  }
  return t(`accounts.balances.${balance > 0 ? 'receives' : 'owes'}`, { amount: money(Math.abs(balance)) })
}
</script>

<template>
  <section class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('accounts.balances.title') }}</h2>
    <ul class="grid divide-y divide-slate-200">
      <li v-for="person in people" :key="person.id" class="grid gap-0.5 py-3">
        <p class="flex flex-wrap justify-between gap-x-3">
          <span class="min-w-0 font-bold break-words">{{ person.display_name }}</span>
          <span
            class="font-semibold"
            :class="{ 'text-emerald-800': person.balance_cents > 0, 'text-rose-700': person.balance_cents < 0 }"
          >
            {{ describe(person.balance_cents) }}
          </span>
        </p>
        <p class="text-sm text-slate-600">
          {{ t('accounts.balances.detail', { paid: money(person.paid_cents), share: money(person.share_cents) }) }}
        </p>
        <p v-if="person.sent_cents || person.received_cents" class="text-sm text-slate-600">
          {{
            t('accounts.balances.transfers', {
              sent: money(person.sent_cents),
              received: money(person.received_cents),
            })
          }}
        </p>
      </li>
    </ul>
  </section>
</template>
