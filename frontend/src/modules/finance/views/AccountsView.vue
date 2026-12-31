<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import SelectField from '@/components/SelectField.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { formatCalendarDay, today } from '@/utils/dates'
import { formatCents } from '@/utils/money'
import { financeApi, type Payment } from '../api'
import BalanceList from '../components/BalanceList.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, accounts] = await Promise.all([eventApi.get(props.eventId), financeApi.accounts(props.eventId)])
  return { event, accounts }
})
const accounts = computed(() => data.value?.accounts)
const canManage = computed(() => data.value?.event.can.manage_finances ?? false)
const names = computed(() => new Map(accounts.value?.participants.map(({ id, display_name: name }) => [id, name])))
const treasurers = computed(() => [
  ...(accounts.value?.treasurer_id ? [] : [{ value: '', label: t('accounts.treasurer.none') }]),
  ...(accounts.value?.participants ?? [])
    .filter(({ is_honoree: isHonoree }) => !isHonoree)
    .map(({ id, display_name: label }) => ({ value: id, label })),
])

/** Textes d'un versement. */
function describe(payment: Payment): { from: string; to: string; amount: string } {
  const name = (id: string): string => names.value.get(id) ?? t('finance.unknown')
  return {
    from: name(payment.from_participant_id),
    to: name(payment.to_participant_id),
    amount: formatCents(payment.amount_cents, data.value?.event.currency ?? 'EUR'),
  }
}

/** Execute une ecriture, puis recharge les comptes, y compris apres un refus : ils ont pu changer. */
async function change(action: () => Promise<void>): Promise<void> {
  await submit(action)
  const fresh = await financeApi.accounts(props.eventId).catch(() => null)
  if (fresh && data.value) {
    data.value = { ...data.value, accounts: fresh }
  }
}
</script>

<template>
  <AppLayout :title="t('accounts.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data && accounts">
        <p class="text-lg break-words">{{ data.event.name }}</p>
        <p class="text-lg">
          {{ t('accounts.spent') }} : <strong>{{ formatCents(accounts.spent_cents, data.event.currency) }}</strong>
        </p>
        <FormMessage kind="error" :message="failure || (errors.participant_id ?? '')" />
        <BalanceList :people="accounts.participants" :currency="data.event.currency" />

        <section class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('accounts.payments.title') }}</h2>
          <p v-if="!accounts.payments.length">{{ t('accounts.settled') }}</p>
          <template v-else>
            <p class="text-slate-600">
              {{ t(`accounts.payments.${accounts.is_optimal ? 'intro' : 'approximate'}`) }}
            </p>
            <p v-if="!accounts.closed_at" class="rounded-2xl bg-amber-100 p-4 text-amber-950">
              {{ t('accounts.payments.openWarning') }}
            </p>
            <ul class="grid divide-y divide-slate-200">
              <li
                v-for="payment in accounts.payments"
                :key="payment.from_participant_id + payment.to_participant_id"
                class="flex flex-wrap items-center justify-between gap-3 py-3"
              >
                <span class="min-w-0 break-words">{{ t('accounts.payments.line', describe(payment)) }}</span>
                <AppButton
                  v-if="canManage && accounts.closed_at"
                  variant="secondary"
                  :pending="pending"
                  :aria-label="t('accounts.payments.doneLabel', describe(payment))"
                  @click="change(() => financeApi.recordTransfer(eventId, payment, today()))"
                >
                  {{ t('accounts.payments.done') }}
                </AppButton>
              </li>
            </ul>
          </template>
        </section>

        <section v-if="accounts.transfers.length" class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('accounts.transfers.title') }}</h2>
          <ul class="grid divide-y divide-slate-200">
            <li
              v-for="transfer in accounts.transfers"
              :key="transfer.id"
              class="flex flex-wrap items-center justify-between gap-3 py-3"
            >
              <span class="min-w-0 break-words">
                {{ t(`accounts.transfers.${transfer.kind === 'contribution' ? 'contribution' : 'line'}`, describe(transfer)) }}
                <span class="block text-sm text-slate-600">
                  {{ t('accounts.transfers.date', { date: formatCalendarDay(transfer.paid_on) }) }}
                </span>
              </span>
              <AppButton
                v-if="canManage && !(accounts.closed_at && transfer.kind === 'contribution')"
                variant="secondary"
                :pending="pending"
                :aria-label="t('accounts.transfers.removeLabel', describe(transfer))"
                @click="change(() => financeApi.removeTransfer(eventId, transfer.id))"
              >
                {{ t('accounts.transfers.remove') }}
              </AppButton>
            </li>
          </ul>
        </section>

        <section v-if="canManage" class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
          <h2 class="text-xl font-bold">{{ t('accounts.close.title') }}</h2>
          <p>{{ t(accounts.closed_at ? 'accounts.close.closedIntro' : 'accounts.close.intro') }}</p>
          <ConfirmButton
            :key="String(accounts.closed_at)"
            :start-label="t(accounts.closed_at ? 'accounts.close.reopen' : 'accounts.close.start')"
            :confirm-label="t(accounts.closed_at ? 'accounts.close.reopenConfirm' : 'accounts.close.confirm')"
            :pending="pending"
            @confirm="change(() => (accounts?.closed_at ? financeApi.reopen(eventId) : financeApi.close(eventId)))"
          />
          <SelectField
            :model-value="accounts.treasurer_id ?? ''"
            :label="t('accounts.treasurer.label')"
            :options="treasurers"
            :hint="t('accounts.treasurer.hint')"
            @update:model-value="(id) => change(() => financeApi.setTreasurer(eventId, id))"
          />
        </section>
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'expenses', params: { eventId } }">{{ t('finance.expenses') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
