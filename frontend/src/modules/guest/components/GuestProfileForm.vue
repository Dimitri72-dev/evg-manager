<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { guestApi, type GuestSpace } from '../api'

const props = defineProps<{ participant: GuestSpace['participant'] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const success = ref('')
const fields = reactive({
  email: props.participant.email ?? '',
  phone: props.participant.phone ?? '',
  guest_notes: props.participant.guest_notes ?? '',
})

/** Enregistre les coordonnees et remarques. */
async function save(): Promise<void> {
  success.value = ''
  const ok = await submit(async () => {
    await guestApi.update({
      email: fields.email || null,
      phone: fields.phone || null,
      guest_notes: fields.guest_notes || null,
    })
  })
  success.value = ok ? t('common.saved') : ''
}
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="save">
    <header>
      <h2 class="text-xl font-bold">{{ t('guest.profile.title') }}</h2>
      <p class="text-slate-600">{{ t('guest.profile.intro') }}</p>
    </header>
    <TextArea
      v-model="fields.guest_notes"
      :label="t('guest.profile.notes')"
      :hint="t('guest.profile.notesHint')"
      :error="errors.guest_notes"
    />
    <TextField
      v-model="fields.email"
      :label="t('participant.email')"
      type="email"
      autocomplete="email"
      :error="errors.email"
    />
    <TextField v-model="fields.phone" :label="t('participant.phone')" autocomplete="tel" :error="errors.phone" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
