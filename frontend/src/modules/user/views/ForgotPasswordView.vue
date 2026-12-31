<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { userApi } from '../api'
import EmailSent from '../components/EmailSent.vue'

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const email = ref('')
const sent = ref(false)

/** Demande l'envoi du lien. */
async function send(): Promise<void> {
  sent.value = await submit(async () => {
    await userApi.forgotPassword(email.value)
  })
}
</script>

<template>
  <EmailSent v-if="sent" :email="email" />
  <AuthLayout v-else :title="t('user.forgot.title')" :intro="t('user.forgot.intro')">
    <form class="grid gap-4" novalidate @submit.prevent="send">
      <FormMessage kind="error" :message="failure" />
      <TextField
        v-model="email"
        :label="t('user.email')"
        type="email"
        autocomplete="email"
        required
        :error="errors.email"
      />
      <AppButton type="submit" :pending="pending">{{ t('user.forgot.submit') }}</AppButton>
    </form>
    <RouterLink to="/connexion" class="font-semibold text-violet-800 underline">
      {{ t('user.forgot.back') }}
    </RouterLink>
  </AuthLayout>
</template>
