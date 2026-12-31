<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useSessionStore } from '@/stores/session'
import { userApi } from '../api'
import DeleteAccountForm from '../components/DeleteAccountForm.vue'
import PasswordForm from '../components/PasswordForm.vue'
import ProfileForm from '../components/ProfileForm.vue'

const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { pending, failure, submit } = useForm()

/** Deconnecte l'utilisateur puis revient a l'accueil. */
async function logout(): Promise<void> {
  if (await submit(() => userApi.logout())) {
    session.setUser(null)
    await router.push('/')
  }
}
</script>

<template>
  <AuthLayout :title="t('user.account.title')">
    <AppButton variant="secondary" :pending="pending" @click="logout">{{ t('user.account.logout') }}</AppButton>
    <FormMessage kind="error" :message="failure" />
    <ProfileForm />
    <hr class="border-slate-200" />
    <PasswordForm />
    <hr class="border-slate-200" />
    <DeleteAccountForm />
  </AuthLayout>
</template>
