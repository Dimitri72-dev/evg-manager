<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { useSecretFragment } from '@/composables/useSecretFragment'
import GuestLayout from '@/layouts/GuestLayout.vue'
import { ApiError } from '@/services/http'
import { guestApi } from '../api'

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const token = useSecretFragment()
const invalid = ref(!token)
const done = ref(false)

/** Desinscrit le destinataire, sur clic seulement : une messagerie peut ouvrir la page d'elle-meme. */
async function unsubscribe(): Promise<void> {
  const ok = await submit(async () => {
    try {
      await guestApi.unsubscribe(token)
    } catch (error) {
      if (!(error instanceof ApiError) || error.status !== 404) {
        throw error
      }
      invalid.value = true
    }
  })
  done.value = ok && !invalid.value
}
</script>

<template>
  <GuestLayout>
    <section class="grid gap-4 rounded-3xl bg-white p-6 shadow-sm">
      <h1 class="text-2xl font-extrabold text-balance">{{ t('reminder.unsubscribe.title') }}</h1>
      <p v-if="invalid" role="alert">{{ t('reminder.unsubscribe.invalid') }}</p>
      <p v-else-if="done" role="status">{{ t('reminder.unsubscribe.done') }}</p>
      <template v-else>
        <p>{{ t('reminder.unsubscribe.intro') }}</p>
        <FormMessage kind="error" :message="failure" />
        <AppButton :pending="pending" @click="unsubscribe">{{ t('reminder.unsubscribe.submit') }}</AppButton>
      </template>
    </section>
  </GuestLayout>
</template>
