<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { memberApi, type Permission } from '../api'
import PermissionsField from './PermissionsField.vue'

const props = defineProps<{ eventId: string }>()
const emit = defineEmits<{ invited: [] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const email = ref('')
const permissions = ref<Permission[]>([])
const invited = ref('')
const success = computed(() => (invited.value ? t('member.invite.done', { email: invited.value }) : ''))

/** Demande l'envoi de l'invitation. */
async function invite(): Promise<void> {
  invited.value = ''
  if (await submit(() => memberApi.invite(props.eventId, email.value, permissions.value))) {
    invited.value = email.value
    email.value = ''
    permissions.value = []
    emit('invited')
  }
}
</script>

<template>
  <form class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="invite">
    <h2 class="text-xl font-bold">{{ t('member.invite.title') }}</h2>
    <TextField
      v-model="email"
      :label="t('member.invite.email')"
      :hint="t('member.invite.emailHint')"
      type="email"
      autocomplete="off"
      required
      :error="errors.email"
    />
    <PermissionsField v-model="permissions" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('member.invite.submit') }}</AppButton>
    <FormMessage kind="success" :message="success" />
  </form>
</template>
