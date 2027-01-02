<script setup lang="ts">
import { ref } from 'vue'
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
import { shrink } from '@/utils/shrink'
import { financeApi, type ExpenseInput } from '../api'
import ExpenseForm from '../components/ExpenseForm.vue'
import ReceiptLink from '../components/ReceiptLink.vue'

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

// Depense deja creee dont le justificatif a ete refuse : un nouvel essai ne doit pas la creer deux fois.
const createdId = ref<string>()

/** Cree ou remplace la depense, envoie son justificatif, puis revient a la liste. */
async function save(input: ExpenseInput, receipt: File | null): Promise<void> {
  const known = props.id ?? createdId.value
  if (known) {
    await financeApi.updateExpense(props.eventId, known, input)
  } else {
    createdId.value = await financeApi.createExpense(props.eventId, input)
  }
  const id = known ?? createdId.value
  if (receipt && id) {
    await financeApi.saveReceipt(props.eventId, id, await shrink(receipt))
  }
  await backToList()
}

/** Retire le justificatif, sans perdre la saisie en cours. */
async function removeReceipt(id: string): Promise<void> {
  if ((await submit(() => financeApi.removeReceipt(props.eventId, id))) && data.value?.expense) {
    data.value = { ...data.value, expense: { ...data.value.expense, receipt: null } }
  }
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
        <section v-if="data.expense?.receipt" class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('receipt.label') }}</h2>
          <ReceiptLink :event-id="eventId" :expense="data.expense" />
          <ConfirmButton
            :start-label="t('receipt.remove.start')"
            :confirm-label="t('receipt.remove.confirm')"
            :pending="pending"
            @confirm="removeReceipt(data.expense.id)"
          />
        </section>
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
