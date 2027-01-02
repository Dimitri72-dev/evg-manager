<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import CheckField from '@/components/CheckField.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import type { EvgEvent } from '@/modules/event/api'
import { participantApi } from '../api'

const props = defineProps<{ event: EvgEvent }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const enabled = ref(props.event.reminders_enabled)
const success = ref('')

/** Enregistre le reglage. */
async function save(): Promise<void> {
  success.value = ''
  success.value = (await submit(() => participantApi.setReminders(props.event.id, enabled.value)))
    ? t('common.saved')
    : ''
}
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" @submit.prevent="save">
    <h2 class="text-xl font-bold">{{ t('reminder.title') }}</h2>
    <ul class="grid list-disc gap-1 pl-5">
      <li>{{ t('reminder.rsvp') }}</li>
      <li>{{ t('reminder.event') }}</li>
    </ul>
    <p class="text-slate-600">{{ t('reminder.limits') }}</p>
    <p v-if="!event.starts_at" class="font-semibold">{{ t('reminder.undated') }}</p>
    <CheckField v-model="enabled" :label="t('reminder.enable')" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
