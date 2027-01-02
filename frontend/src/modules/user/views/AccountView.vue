<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { privacyApi } from '@/modules/privacy/api'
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
  <AppLayout :title="t('user.account.title')">
    <AppButton variant="secondary" class="bg-white!" :pending="pending" @click="logout">{{ t('user.account.logout') }}</AppButton>
    <FormMessage kind="error" :message="failure" />
    <ProfileForm class="rounded-3xl bg-white p-5 shadow-sm sm:p-8" />
    <PasswordForm class="rounded-3xl bg-white p-5 shadow-sm sm:p-8" />
    <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm sm:p-8">
      <h2 class="text-xl font-bold">{{ t('privacy.mine.title') }}</h2>
      <p>{{ t('privacy.mine.account') }}</p>
      <a :href="privacyApi.userExport" download class="font-semibold text-violet-800 underline">{{ t('privacy.mine.export') }}</a>
    </section>
    <DeleteAccountForm class="rounded-3xl bg-white p-5 shadow-sm sm:p-8" />
  </AppLayout>
</template>
