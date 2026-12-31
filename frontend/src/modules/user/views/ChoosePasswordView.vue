<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useSessionStore } from '@/stores/session'
import { userApi } from '../api'

const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const { pending, errors, failure, submit } = useForm()

// Le jeton est lu une fois, puis retire de la barre d'adresse et de l'historique.
const fragment = new URLSearchParams(useRoute().hash.slice(1))
const token = fragment.get('token') ?? ''
const email = fragment.get('email') ?? ''
window.history.replaceState(window.history.state, '', window.location.pathname)

const password = ref('')
const linkError = computed(() =>
  token && email ? (errors.value.token ?? errors.value.email ?? '') : t('user.choose.invalid'),
)

/** Enregistre le mot de passe ; l'API ouvre aussitot la session. */
async function save(): Promise<void> {
  const ok = await submit(async () => {
    session.setUser(await userApi.resetPassword({ email, token, password: password.value }))
  })
  if (ok) {
    await router.push('/')
  }
}
</script>

<template>
  <AuthLayout :title="t('user.choose.title')" :intro="email && t('user.choose.for', { email })">
    <FormMessage kind="error" :message="failure || linkError" />
    <RouterLink v-if="linkError" to="/mot-de-passe-oublie" class="font-semibold text-violet-800 underline">
      {{ t('user.choose.again') }}
    </RouterLink>
    <form v-else class="grid gap-4" novalidate @submit.prevent="save">
      <!-- Aide les gestionnaires de mots de passe a associer le bon identifiant. -->
      <input type="email" autocomplete="username" :value="email" readonly hidden />
      <TextField
        v-model="password"
        :label="t('user.password')"
        type="password"
        autocomplete="new-password"
        required
        :hint="t('user.passwordHint')"
        :error="errors.password"
      />
      <AppButton type="submit" :pending="pending">{{ t('user.choose.submit') }}</AppButton>
    </form>
  </AuthLayout>
</template>
