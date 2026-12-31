<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { userApi } from '../api'

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const current = ref('')
const password = ref('')
const success = ref('')

/** Change le mot de passe. */
async function save(): Promise<void> {
  success.value = ''
  const ok = await submit(async () => {
    await userApi.update({ password: password.value, current_password: current.value })
  })
  if (ok) {
    current.value = ''
    password.value = ''
    success.value = t('user.account.passwordSaved')
  }
}
</script>

<template>
  <form class="grid gap-4" novalidate @submit.prevent="save">
    <h2 class="text-xl font-bold">{{ t('user.account.passwordTitle') }}</h2>
    <FormMessage kind="error" :message="failure" />
    <TextField
      v-model="current"
      :label="t('user.currentPassword')"
      type="password"
      autocomplete="current-password"
      required
      :error="errors.current_password"
    />
    <TextField
      v-model="password"
      :label="t('user.newPassword')"
      type="password"
      autocomplete="new-password"
      required
      :hint="t('user.passwordHint')"
      :error="errors.password"
    />
    <AppButton type="submit" :pending="pending">{{ t('user.account.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
