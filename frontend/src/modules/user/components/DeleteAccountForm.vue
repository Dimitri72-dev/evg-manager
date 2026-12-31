<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { useSessionStore } from '@/stores/session'
import { userApi } from '../api'

const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { pending, errors, failure, submit } = useForm()

const confirming = ref(false)
const password = ref('')

/** Supprime le compte puis revient a l'accueil. */
async function remove(): Promise<void> {
  if (await submit(() => userApi.remove(password.value))) {
    session.setUser(null)
    await router.push('/')
  }
}
</script>

<template>
  <section class="grid gap-4">
    <h2 class="text-xl font-bold">{{ t('user.account.deleteTitle') }}</h2>
    <p>{{ t('user.account.deleteIntro') }}</p>
    <AppButton v-if="!confirming" variant="secondary" @click="confirming = true">
      {{ t('user.account.deleteStart') }}
    </AppButton>
    <form v-else class="grid gap-4" novalidate @submit.prevent="remove">
      <FormMessage kind="error" :message="failure" />
      <TextField
        v-model="password"
        :label="t('user.currentPassword')"
        type="password"
        autocomplete="current-password"
        required
        :error="errors.password"
      />
      <AppButton type="submit" variant="danger" :pending="pending">{{ t('user.account.deleteConfirm') }}</AppButton>
      <AppButton variant="secondary" @click="confirming = false">{{ t('user.account.cancel') }}</AppButton>
    </form>
  </section>
</template>
