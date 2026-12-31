<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { formatCents } from '@/utils/money'
import type { Dashboard } from '../api'

const props = defineProps<{ finances: Dashboard['finances']; currency: string }>()

const { t } = useI18n()
const facts = computed(() => {
  const money = (cents: number): string => formatCents(cents, props.currency)
  const { planned_cents: planned, spent_cents: spent } = props.finances
  const { contributions_due_cents: due, contributions_paid_cents: paid } = props.finances
  const outOf = (amount: number, total: number): string =>
    total ? t('finance.outOf', { amount: money(amount), total: money(total) }) : money(amount)

  return [
    { label: t('finance.spent'), value: outOf(spent, planned), isOver: planned > 0 && spent > planned },
    { label: t('finance.collected'), value: outOf(paid, due), isOver: false },
  ]
})
</script>

<template>
  <dl class="grid gap-3">
    <div v-for="fact in facts" :key="fact.label" class="rounded-2xl bg-violet-50 p-3">
      <dt class="text-slate-700">{{ fact.label }}</dt>
      <dd class="text-xl font-extrabold" :class="fact.isOver ? 'text-rose-700' : 'text-violet-900'">
        {{ fact.value }}
      </dd>
    </div>
  </dl>
</template>
