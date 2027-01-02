<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import SelectField from '@/components/SelectField.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { today } from '@/utils/dates'
import { formatCents, parseEuros, toEurosInput } from '@/utils/money'
import {
  EXPENSE_CATEGORIES,
  SPLIT_MODES,
  type Accounts,
  type Expense,
  type ExpenseCategory,
  type ExpenseInput,
  type SplitMode,
} from '../api'
import ReceiptField from './ReceiptField.vue'

const props = defineProps<{
  expense?: Expense
  accounts: Accounts
  currency: string
  save: (input: ExpenseInput, receipt: File | null) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const receipt = ref<File | null>(null)
const { expense, accounts } = props
const people = accounts.participants
const isConcerned = (id: string): boolean => expense?.shares.some((share) => share.participant_id === id) ?? false
const fields = reactive({
  label: expense?.label ?? '',
  category: (expense?.category ?? 'other') as ExpenseCategory,
  amount: toEurosInput(expense?.amount_cents ?? null),
  spent_on: expense?.spent_on ?? today(),
  paid_by_id: expense?.paid_by_id ?? accounts.treasurer_id ?? people[0]?.id ?? '',
  split_mode: (expense?.split_mode ?? 'all') as SplitMode,
  description: expense?.description ?? '',
  selected: people.filter(({ id }) => isConcerned(id)).map(({ id }) => id),
  shares: Object.fromEntries(
    people.map(({ id }) => [
      id,
      expense?.split_mode === 'custom'
        ? toEurosInput(expense.shares.find((share) => share.participant_id === id)?.amount_cents ?? null)
        : '',
    ]),
  ) as Record<string, string>,
})

const categories = EXPENSE_CATEGORIES.map((value) => ({ value, label: t(`expense.category.${value}`) }))
const modes = SPLIT_MODES.map((value) => ({ value, label: t(`expense.split.${value}`) }))
const payers = people.map(({ id, display_name: label }) => ({ value: id, label }))

// Aide a la saisie seulement : l'API refait et controle tous les calculs.
const remaining = computed(() => {
  const amount = parseEuros(fields.amount)
  const shares = Object.values(fields.shares).map(parseEuros)
  return !amount || shares.includes(undefined)
    ? null
    : shares.reduce<number>((rest, share) => rest - (share ?? 0), amount)
})
const remainingText = computed(() => {
  if (remaining.value === null) {
    return ''
  }
  return remaining.value === 0
    ? t('expense.split.exact')
    : t(`expense.split.${remaining.value > 0 ? 'remaining' : 'over'}`, {
        amount: formatCents(Math.abs(remaining.value), props.currency),
      })
})
// Une erreur sur un element de la liste concerne toute la liste.
const splitError = computed(
  () => Object.entries(errors.value).find(([field]) => /^(participant_ids|shares)/.test(field))?.[1] ?? '',
)

/** Envoie la depense avec sa repartition. */
async function send(): Promise<void> {
  const amount = parseEuros(fields.amount)
  const shares = people.map(({ id }) => ({ participant_id: id, amount_cents: parseEuros(fields.shares[id] ?? '') }))
  if (!amount || (fields.split_mode === 'custom' && shares.some((share) => share.amount_cents === undefined))) {
    errors.value = { [amount ? 'shares' : 'amount_cents']: t('expense.amountRequired') }
    return
  }
  await submit(() =>
    props.save(
{
      label: fields.label,
      category: fields.category,
      amount_cents: amount,
      spent_on: fields.spent_on,
      paid_by_id: fields.paid_by_id,
      description: fields.description || null,
      split_mode: fields.split_mode,
      ...(fields.split_mode === 'selected' && { participant_ids: fields.selected }),
      ...(fields.split_mode === 'custom' && {
        shares: shares.flatMap(({ participant_id, amount_cents }) =>
          amount_cents ? [{ participant_id, amount_cents }] : [],
        ),
      }),
    }, receipt.value),
  )
}
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField
      v-model="fields.label"
      :label="t('expense.label')"
      :hint="t('expense.labelHint')"
      required
      maxlength="120"
      :error="errors.label"
    />
    <TextField
      v-model="fields.amount"
      :label="t('expense.amount')"
      inputmode="decimal"
      required
      :error="errors.amount_cents"
    />
    <SelectField v-model="fields.paid_by_id" :label="t('expense.paidBy')" :options="payers" :error="errors.paid_by_id" />
    <TextField v-model="fields.spent_on" :label="t('expense.spentOn')" type="date" required :error="errors.spent_on" />
    <SelectField
      v-model="fields.category"
      :label="t('expense.category.label')"
      :options="categories"
      :error="errors.category"
    />
    <SelectField
      v-model="fields.split_mode"
      :label="t('expense.split.label')"
      :options="modes"
      :hint="fields.split_mode === 'all' ? t('expense.split.allHint') : undefined"
      :error="errors.split_mode"
    />
    <fieldset v-if="fields.split_mode === 'selected'" class="grid gap-1 rounded-2xl bg-violet-50 p-4">
      <legend class="sr-only">{{ t('expense.split.people') }}</legend>
      <p aria-hidden="true" class="font-bold">{{ t('expense.split.people') }}</p>
      <label v-for="person in people" :key="person.id" class="flex min-h-11 items-center gap-3">
        <input
          v-model="fields.selected"
          type="checkbox"
          :value="person.id"
          class="size-5 shrink-0 accent-violet-800"
        />
        <span class="min-w-0 break-words">
          {{ person.display_name }}
          <span v-if="person.is_honoree" class="text-slate-600">· {{ t('participant.honoree') }}</span>
        </span>
      </label>
    </fieldset>
    <fieldset v-else-if="fields.split_mode === 'custom'" class="grid gap-3 rounded-2xl bg-violet-50 p-4">
      <legend class="sr-only">{{ t('expense.split.custom') }}</legend>
      <label v-for="person in people" :key="person.id" class="flex items-center justify-between gap-3">
        <span class="min-w-0 break-words">{{ person.display_name }}</span>
        <input
          v-model="fields.shares[person.id]"
          inputmode="decimal"
          :aria-label="t('expense.split.shareOf', { name: person.display_name })"
          class="min-h-11 w-28 shrink-0 rounded-xl border border-slate-400 bg-white px-3 text-right"
        />
      </label>
      <p role="status" class="font-bold" :class="remaining === 0 ? 'text-emerald-800' : 'text-slate-900'">
        {{ remainingText }}
      </p>
    </fieldset>
    <FormMessage kind="error" :message="splitError" />
    <TextArea
      v-model="fields.description"
      :label="t('expense.description')"
      :hint="t('expense.descriptionHint')"
      :error="errors.description"
    />
    <ReceiptField v-model="receipt" :error="errors.receipt" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
