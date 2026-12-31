<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { useSessionStore } from '@/stores/session'
import { userApi } from '../api'

const { t } = useI18n()
const session = useSessionStore()
const { pending, errors, failure, submit } = useForm()

const name = ref(session.user?.name ?? '')
const success = ref('')

/** Enregistre le nom. */
async function save(): Promise<void> {
  success.value = ''
  const ok = await submit(async () => session.setUser(await userApi.update({ name: name.value })))
  success.value = ok ? t('user.account.saved') : ''
}
</script>

<template>
  <form class="grid gap-4" novalidate @submit.prevent="save">
    <h2 class="text-xl font-bold">{{ t('user.account.profile') }}</h2>
    <p class="break-words text-slate-600">{{ session.user?.email }}</p>
    <FormMessage kind="error" :message="failure" />
    <TextField v-model="name" :label="t('user.name')" autocomplete="name" required :error="errors.name" />
    <AppButton type="submit" :pending="pending">{{ t('user.account.save') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
