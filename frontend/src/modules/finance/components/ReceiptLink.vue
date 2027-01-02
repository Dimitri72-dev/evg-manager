<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { financeApi, type Expense } from '../api'

defineProps<{ eventId: string; expense: Expense }>()

const { t } = useI18n()
</script>

<template>
  <a
    :href="financeApi.receiptUrl(eventId, expense.id)"
    target="_blank"
    rel="noopener"
    :aria-label="t('receipt.of', { label: expense.label })"
    class="inline-flex min-h-11 items-center font-semibold text-violet-800 underline"
  >
    {{ t(expense.receipt === 'pdf' ? 'receipt.download' : 'receipt.view') }}
  </a>
</template>
