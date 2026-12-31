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

const name = ref('')
const email = ref('')
const sent = ref(false)

/** Demande la creation du compte ; le mot de passe est choisi via le lien recu. */
async function register(): Promise<void> {
  sent.value = await submit(async () => {
    await userApi.register({ name: name.value, email: email.value })
  })
}
</script>

<template>
  <EmailSent v-if="sent" :email="email" />
  <AuthLayout v-else :title="t('user.register.title')" :intro="t('user.register.intro')">
    <form class="grid gap-4" novalidate @submit.prevent="register">
      <FormMessage kind="error" :message="failure" />
      <TextField v-model="name" :label="t('user.name')" autocomplete="name" required :error="errors.name" />
      <TextField
        v-model="email"
        :label="t('user.email')"
        type="email"
        autocomplete="email"
        required
        :error="errors.email"
      />
      <AppButton type="submit" :pending="pending">{{ t('user.register.submit') }}</AppButton>
    </form>
    <p>
      {{ t('user.register.hasAccount') }}
      <RouterLink to="/connexion" class="font-semibold text-violet-800 underline">
        {{ t('user.login.submit') }}
      </RouterLink>
    </p>
  </AuthLayout>
</template>
