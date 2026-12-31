<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { adminApi, type Account } from '../api'

const props = defineProps<{ account: Account; isSelf: boolean }>()
const emit = defineEmits<{ change: [account: Account] }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const confirming = ref(false)

/** Applique le nouvel etat du compte. */
async function setDisabled(disabled: boolean): Promise<void> {
  await submit(async () => {
    emit('change', await adminApi.setDisabled(props.account.id, disabled))
    confirming.value = false
  })
}

/** Presente la date d'inscription. */
const formatDate = (iso: string): string => new Date(iso).toLocaleDateString('fr-FR', { dateStyle: 'long' })
</script>

<template>
  <article class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <header>
      <h2 class="text-lg font-bold break-words">{{ account.name }}</h2>
      <p class="break-words text-slate-700">{{ account.email }}</p>
      <p class="text-sm text-slate-600">{{ t('admin.since', { date: formatDate(account.created_at) }) }}</p>
    </header>
    <ul v-if="account.is_admin || account.is_disabled || !account.is_verified" class="flex flex-wrap gap-2 text-sm">
      <li v-if="account.is_admin" class="rounded-full bg-violet-100 px-3 py-1 text-violet-900">
        {{ t('admin.isAdmin') }}
      </li>
      <li v-if="!account.is_verified" class="rounded-full bg-amber-100 px-3 py-1 text-amber-900">
        {{ t('admin.unverified') }}
      </li>
      <li v-if="account.is_disabled" class="rounded-full bg-rose-100 px-3 py-1 text-rose-900">
        {{ t('admin.disabled') }}
      </li>
    </ul>
    <FormMessage kind="error" :message="failure" />
    <template v-if="!isSelf">
      <AppButton v-if="account.is_disabled" variant="secondary" :pending="pending" @click="setDisabled(false)">
        {{ t('admin.enable') }}
      </AppButton>
      <AppButton v-else-if="!confirming" variant="secondary" @click="confirming = true">
        {{ t('admin.disable') }}
      </AppButton>
      <template v-else>
        <p>{{ t('admin.confirmIntro', { name: account.name }) }}</p>
        <AppButton variant="danger" :pending="pending" @click="setDisabled(true)">{{ t('admin.confirm') }}</AppButton>
        <AppButton variant="secondary" @click="confirming = false">{{ t('common.cancel') }}</AppButton>
      </template>
    </template>
  </article>
</template>
