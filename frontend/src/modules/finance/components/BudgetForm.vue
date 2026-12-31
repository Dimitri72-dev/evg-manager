<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { formatCents, parseEuros, toEurosInput } from '@/utils/money'
import { financeApi, type Budget, type ExpenseCategory } from '../api'

const props = defineProps<{ eventId: string; budget: Budget; currency: string; editable: boolean }>()
const emit = defineEmits<{ saved: [] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const success = ref('')
const fields = reactive(
  Object.fromEntries(
    props.budget.categories.map(({ category, planned_cents: cents }) => [category, toEurosInput(cents || null)]),
  ) as Record<ExpenseCategory, string>,
)

/** Enregistre les previsions ; une categorie vide n'en a pas. */
async function save(): Promise<void> {
  success.value = ''
  const lines = props.budget.categories.map(({ category }) => ({ category, cents: parseEuros(fields[category]) }))
  if (lines.some(({ cents }) => cents === undefined)) {
    errors.value = { lines: t('budget.invalid') }
    return
  }
  const ok = await submit(() =>
    financeApi.saveBudget(
      props.eventId,
      lines.flatMap(({ category, cents }) => (cents ? [{ category, amount_cents: cents }] : [])),
    ),
  )
  if (ok) {
    success.value = t('common.saved')
    emit('saved')
  }
}
</script>

<template>
  <form class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="save">
    <h2 class="text-xl font-bold">{{ t('budget.form') }}</h2>
    <ul class="grid divide-y divide-slate-200">
      <li v-for="line in budget.categories" :key="line.category" class="flex items-center justify-between gap-3 py-3">
        <span class="min-w-0">
          <span class="font-semibold">{{ t(`expense.category.${line.category}`) }}</span>
          <span class="block text-sm text-slate-600">
            {{ t('budget.spent', { amount: formatCents(line.spent_cents, currency) }) }}
          </span>
          <span
            v-if="line.planned_cents && line.spent_cents > line.planned_cents"
            class="block text-sm font-semibold text-rose-700"
          >
            {{ t('budget.over', { amount: formatCents(line.spent_cents - line.planned_cents, currency) }) }}
          </span>
        </span>
        <input
          v-model="fields[line.category]"
          inputmode="decimal"
          :readonly="!editable"
          :aria-label="t('budget.planned', { category: t(`expense.category.${line.category}`) })"
          class="min-h-11 w-28 shrink-0 rounded-xl border border-slate-400 bg-white px-3 text-right"
        />
      </li>
    </ul>
    <FormMessage kind="error" :message="failure || (Object.values(errors)[0] ?? '')" />
    <AppButton v-if="editable" type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
