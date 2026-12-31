<script setup lang="ts">
import { computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import CheckField from '@/components/CheckField.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import VisibilityField from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import { toLocalInput } from '@/utils/dates'
import type { ManagedPoll, PollInput } from '../api'

const props = defineProps<{ poll?: ManagedPoll; timezone: string; save: (input: PollInput) => Promise<void> }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const { poll } = props
const fields = reactive({
  question: poll?.question ?? '',
  options: poll?.options.map(({ label }) => label).join('\n') ?? '',
  is_multiple: poll?.is_multiple ?? false,
  is_anonymous: poll?.is_anonymous ?? false,
  visibility: poll?.visibility ?? ('participants' as const),
  closes_at: toLocalInput(poll?.closes_at ?? null, props.timezone),
})
// L'API signale une reponse fautive par son rang : "options.2".
const optionsError = computed(
  () => Object.entries(errors.value).find(([field]) => field.split('.')[0] === 'options')?.[1],
)

/** Envoie le sondage complet, une reponse par ligne non vide. */
const send = () =>
  submit(() =>
    props.save({
      ...fields,
      options: fields.options
        .split('\n')
        .map((label) => label.trim())
        .filter(Boolean),
      closes_at: fields.closes_at || null,
    }),
  )
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField v-model="fields.question" :label="t('poll.question')" required maxlength="200" :error="errors.question" />
    <TextArea v-model="fields.options" :label="t('poll.options')" :hint="t('poll.optionsHint')" :error="optionsError" />
    <CheckField v-model="fields.is_multiple" :label="t('poll.multiple')" :error="errors.is_multiple" />
    <CheckField
      v-model="fields.is_anonymous"
      :label="t('poll.anonymous')"
      :hint="t('poll.anonymousHint')"
      :error="errors.is_anonymous"
    />
    <VisibilityField v-model="fields.visibility" :error="errors.visibility" />
    <TextField
      v-model="fields.closes_at"
      :label="t('poll.closesAt')"
      type="datetime-local"
      :hint="t('poll.closesAtHint')"
      :error="errors.closes_at"
    />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
