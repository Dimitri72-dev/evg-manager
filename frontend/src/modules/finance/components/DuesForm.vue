<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { parseEuros, toEurosInput } from '@/utils/money'
import { financeApi, type Contributor } from '../api'

const props = defineProps<{ eventId: string; people: Contributor[] }>()
const emit = defineEmits<{ saved: [] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const success = ref('')
const same = ref('')

// Qui ne vient pas ne doit rien : inutile de le proposer.
const people = props.people.filter(({ status }) => status !== 'declined')
const fields = reactive(
  Object.fromEntries(people.map(({ id, due_cents: cents }) => [id, toEurosInput(cents || null)])) as Record<
    string,
    string
  >,
)

/** Reporte le montant commun sur les confirmes, sans rien enregistrer. */
function apply(): void {
  for (const { id, status, is_honoree: isHonoree } of people) {
    if (status === 'confirmed' && !isHonoree) {
      fields[id] = same.value
    }
  }
}

/** Enregistre les montants attendus ; un champ vide vaut zero. */
async function save(): Promise<void> {
  success.value = ''
  const dues = people.map(({ id }) => ({ participant_id: id, cents: parseEuros(fields[id] ?? '') }))
  if (dues.some(({ cents }) => cents === undefined)) {
    errors.value = { dues: t('budget.invalid') }
    return
  }
  const ok = await submit(() =>
    financeApi.saveDues(
      props.eventId,
      dues.map(({ participant_id, cents }) => ({ participant_id, amount_cents: cents ?? 0 })),
    ),
  )
  if (ok) {
    success.value = t('common.saved')
    emit('saved')
  }
}
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="save">
    <h2 class="text-xl font-bold">{{ t('contribution.dues.title') }}</h2>
    <div class="grid gap-3 rounded-2xl bg-violet-50 p-4">
      <TextField
        v-model="same"
        :label="t('contribution.dues.same')"
        :hint="t('contribution.dues.applyHint')"
        inputmode="decimal"
      />
      <AppButton variant="secondary" class="bg-white!" @click="apply">{{ t('contribution.dues.apply') }}</AppButton>
    </div>
    <label v-for="person in people" :key="person.id" class="flex items-center justify-between gap-3">
      <span class="min-w-0 break-words">
        {{ person.display_name }}
        <span v-if="person.is_honoree" class="text-slate-600">· {{ t('participant.honoree') }}</span>
      </span>
      <input
        v-model="fields[person.id]"
        inputmode="decimal"
        :aria-label="t('contribution.dues.of', { name: person.display_name })"
        class="min-h-11 w-28 shrink-0 rounded-xl border border-slate-400 bg-white px-3 text-right"
      />
    </label>
    <FormMessage kind="error" :message="failure || (Object.values(errors)[0] ?? '')" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
