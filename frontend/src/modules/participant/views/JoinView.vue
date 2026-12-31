<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import { useSecretFragment } from '@/composables/useSecretFragment'
import GuestLayout from '@/layouts/GuestLayout.vue'
import { ApiError } from '@/services/http'
import { publicJoinApi } from '../joinApi'

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const token = useSecretFragment()
const fields = reactive({ name: '', email: '' })
const invalid = ref(!token)
const sent = ref(false)

/** Signale un lien refuse par l'API ; les autres erreurs suivent leur cours. */
async function guarded<T>(action: () => Promise<T>): Promise<T | null> {
  try {
    return await action()
  } catch (error) {
    if (!(error instanceof ApiError) || error.status !== 401) {
      throw error
    }
    invalid.value = true
    return null
  }
}

const { data: eventName, state, load } = useAsync(async () =>
  token ? guarded(() => publicJoinApi.preview(token)) : null,
)

/** Depose la demande. */
async function send(): Promise<void> {
  const ok = await submit(async () => {
    await guarded(() => publicJoinApi.request(token, fields.name, fields.email))
  })
  sent.value = ok && !invalid.value
}
</script>

<template>
  <GuestLayout>
    <AsyncState :state="state" @retry="load">
      <section v-if="invalid" class="grid gap-3 rounded-3xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold">{{ t('guest.invalid.title') }}</h1>
        <p>{{ t('guest.invalid.body') }}</p>
      </section>
      <section v-else-if="sent" role="status" class="grid gap-3 rounded-3xl bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-extrabold">{{ t('join.page.sentTitle') }}</h1>
        <p>{{ t('join.page.sent') }}</p>
      </section>
      <form v-else class="grid gap-5 rounded-3xl bg-white p-6 shadow-sm" novalidate @submit.prevent="send">
        <h1 class="text-2xl font-extrabold text-balance break-words">
          {{ t('join.page.title', { name: eventName ?? '' }) }}
        </h1>
        <p>{{ t('join.page.intro') }}</p>
        <TextField
          v-model="fields.name"
          :label="t('join.page.name')"
          autocomplete="given-name"
          maxlength="100"
          required
          :error="errors.display_name"
        />
        <TextField
          v-model="fields.email"
          :label="t('join.page.email')"
          type="email"
          autocomplete="email"
          required
          :error="errors.email"
        />
        <FormMessage kind="error" :message="failure" />
        <AppButton type="submit" :pending="pending">{{ t('join.page.submit') }}</AppButton>
      </form>
    </AsyncState>
  </GuestLayout>
</template>
