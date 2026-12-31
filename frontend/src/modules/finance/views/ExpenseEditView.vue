<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { ApiError } from '@/services/http'
import { financeApi, type ExpenseInput } from '../api'
import ExpenseForm from '../components/ExpenseForm.vue'

const props = defineProps<{ eventId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, accounts, expenses] = await Promise.all([
    eventApi.get(props.eventId),
    financeApi.accounts(props.eventId),
    props.id ? financeApi.expenses(props.eventId) : [],
  ])
  const expense = expenses.find(({ id }) => id === props.id)
  if (props.id && !expense) {
    throw new ApiError(404, '')
  }
  return { event, accounts, expense }
})

const backToList = () => router.push({ name: 'expenses', params: { eventId: props.eventId } })

/** Cree ou remplace la depense, puis revient a la liste. */
async function save(input: ExpenseInput): Promise<void> {
  await (props.id
    ? financeApi.updateExpense(props.eventId, props.id, input)
    : financeApi.createExpense(props.eventId, input))
  await backToList()
}

/** Supprime la depense. */
async function remove(id: string): Promise<void> {
  if (await submit(() => financeApi.removeExpense(props.eventId, id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="id ? t('expense.edit') : t('expense.new')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <ExpenseForm
          :expense="data.expense"
          :accounts="data.accounts"
          :currency="data.event.currency"
          :save="save"
        />
        <ConfirmButton
          v-if="data.expense"
          :start-label="t('expense.delete.start')"
          :confirm-label="t('expense.delete.confirm')"
          :pending="pending"
          @confirm="remove(data.expense.id)"
        />
        <FormMessage kind="error" :message="failure" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'expenses', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('expense.back') }}
    </RouterLink>
  </AppLayout>
</template>
