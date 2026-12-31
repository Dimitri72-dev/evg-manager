<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { today } from '@/utils/dates'
import { formatCents, parseEuros, toEurosInput } from '@/utils/money'
import { financeApi, type Contributor } from '../api'

const props = defineProps<{ eventId: string; person: Contributor; currency: string; editable: boolean }>()
const emit = defineEmits<{ recorded: [] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const isOpen = ref(false)
const amount = ref('')

const money = (cents: number): string => formatCents(cents, props.currency)
const situation = computed(() => {
  if (props.person.is_treasurer) {
    return t('contribution.treasurer')
  }
  if (props.person.remaining_cents) {
    return t('contribution.late', { amount: money(props.person.remaining_cents) })
  }
  return t(props.person.due_cents ? 'contribution.done' : 'contribution.none')
})

/** Ouvre la saisie, avec le reste a verser comme proposition. */
function open(): void {
  amount.value = toEurosInput(props.person.remaining_cents || null)
  isOpen.value = true
}

/** Enregistre un versement recu, meme partiel. */
async function record(): Promise<void> {
  const cents = parseEuros(amount.value)
  if (!cents) {
    errors.value = { amount_cents: t('expense.amountRequired') }
    return
  }
  const share = { participant_id: props.person.id, amount_cents: cents }
  if (await submit(() => financeApi.recordContribution(props.eventId, share, today()))) {
    isOpen.value = false
    emit('recorded')
  }
}
</script>

<template>
  <li class="grid gap-2 py-3">
    <p class="flex flex-wrap justify-between gap-x-3">
      <span class="min-w-0 font-bold break-words">{{ person.display_name }}</span>
      <span class="font-semibold" :class="person.remaining_cents ? 'text-rose-700' : 'text-slate-700'">
        {{ situation }}
      </span>
    </p>
    <p v-if="person.due_cents || person.paid_cents" class="text-sm text-slate-600">
      {{ t('contribution.paid', { paid: money(person.paid_cents), due: money(person.due_cents) }) }}
    </p>
    <template v-if="editable && !person.is_treasurer">
      <form v-if="isOpen" class="grid gap-3 rounded-2xl bg-violet-50 p-4" novalidate @submit.prevent="record">
        <TextField
          v-model="amount"
          :label="t('contribution.amount', { name: person.display_name })"
          inputmode="decimal"
          :error="errors.amount_cents || errors.participant_id"
        />
        <FormMessage kind="error" :message="failure" />
        <div class="flex flex-wrap gap-3">
          <AppButton type="submit" :pending="pending">{{ t('contribution.confirm') }}</AppButton>
          <AppButton variant="secondary" class="bg-white!" @click="isOpen = false">{{ t('common.cancel') }}</AppButton>
        </div>
      </form>
      <AppButton
        v-else-if="person.remaining_cents"
        variant="secondary"
        class="justify-self-start"
        :aria-label="t('contribution.recordFor', { name: person.display_name })"
        @click="open"
      >
        {{ t('contribution.record') }}
      </AppButton>
    </template>
  </li>
</template>
