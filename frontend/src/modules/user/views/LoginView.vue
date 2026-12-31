<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import AuthLayout from '@/layouts/AuthLayout.vue'
import { useSessionStore } from '@/stores/session'
import { safeRedirect } from '@/utils/safeRedirect'
import { userApi } from '../api'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()
const session = useSessionStore()
const { pending, errors, failure, submit } = useForm()

const email = ref('')
const password = ref('')
const remember = ref(false)

/** Connecte l'utilisateur puis le ramene a la page demandee. */
async function login(): Promise<void> {
  const ok = await submit(async () => {
    session.setUser(await userApi.login({ email: email.value, password: password.value, remember: remember.value }))
  })
  if (ok) {
    await router.push(safeRedirect(route.query.redirect))
  }
}
</script>

<template>
  <AuthLayout :title="t('user.login.title')">
    <form class="grid gap-4" novalidate @submit.prevent="login">
      <FormMessage kind="error" :message="failure" />
      <TextField
        v-model="email"
        :label="t('user.email')"
        type="email"
        autocomplete="username"
        required
        :error="errors.email"
      />
      <TextField
        v-model="password"
        :label="t('user.password')"
        type="password"
        autocomplete="current-password"
        required
        :error="errors.password"
      />
      <label class="flex min-h-11 items-center gap-3">
        <input v-model="remember" type="checkbox" class="size-5 accent-violet-800" />
        {{ t('user.login.remember') }}
      </label>
      <AppButton type="submit" :pending="pending">{{ t('user.login.submit') }}</AppButton>
    </form>
    <RouterLink to="/mot-de-passe-oublie" class="font-semibold text-violet-800 underline">
      {{ t('user.login.forgot') }}
    </RouterLink>
    <p>
      {{ t('user.login.noAccount') }}
      <RouterLink to="/inscription" class="font-semibold text-violet-800 underline">
        {{ t('user.register.title') }}
      </RouterLink>
    </p>
  </AuthLayout>
</template>
