<script setup lang="ts">
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { participantApi } from '../api'

const props = defineProps<{ eventId: string }>()
const emit = defineEmits<{ added: [] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const fields = reactive({ display_name: '', email: '' })

/** Ajoute le participant puis vide le formulaire, pour enchainer les saisies. */
async function add(): Promise<void> {
  const ok = await submit(async () => {
    await participantApi.create(props.eventId, { display_name: fields.display_name, email: fields.email || null })
  })
  if (ok) {
    fields.display_name = ''
    fields.email = ''
    emit('added')
  }
}
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="add">
    <h2 class="text-xl font-bold">{{ t('participant.add.title') }}</h2>
    <TextField
      v-model="fields.display_name"
      :label="t('participant.name')"
      autocomplete="off"
      required
      :error="errors.display_name"
    />
    <TextField
      v-model="fields.email"
      :label="t('participant.email')"
      type="email"
      autocomplete="off"
      :error="errors.email"
    />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('participant.add.submit') }}</AppButton>
  </form>
</template>
