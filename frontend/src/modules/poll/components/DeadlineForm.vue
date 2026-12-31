<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { toLocalInput } from '@/utils/dates'
import type { ManagedPoll } from '../api'

const props = defineProps<{
  poll: ManagedPoll
  timezone: string
  save: (closesAt: string | null) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const closesAt = ref(props.poll.is_closed ? '' : toLocalInput(props.poll.closes_at, props.timezone))
</script>

<template>
  <form
    class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm"
    novalidate
    @submit.prevent="submit(() => save(closesAt || null))"
  >
    <h2 class="text-xl font-bold">{{ t(poll.is_closed ? 'poll.deadline.reopen' : 'poll.deadline.change') }}</h2>
    <TextField
      v-model="closesAt"
      :label="t('poll.closesAt')"
      type="datetime-local"
      :hint="t('poll.closesAtHint')"
      :error="errors.closes_at"
    />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">
      {{ t(poll.is_closed ? 'poll.deadline.submitReopen' : 'common.save') }}
    </AppButton>
  </form>
</template>
