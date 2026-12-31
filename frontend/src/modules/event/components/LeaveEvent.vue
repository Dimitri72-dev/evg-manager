<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { memberApi } from '../api'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()

/** Quitte l'organisation : l'evenement n'est alors plus accessible. */
async function leave(): Promise<void> {
  if (await submit(() => memberApi.leave(props.eventId))) {
    await router.push({ name: 'events' })
  }
}
</script>

<template>
  <div class="grid gap-3">
    <ConfirmButton
      :start-label="t('member.leave.start')"
      :confirm-label="t('member.leave.confirm')"
      :pending="pending"
      @confirm="leave"
    />
    <FormMessage kind="error" :message="failure" />
  </div>
</template>
