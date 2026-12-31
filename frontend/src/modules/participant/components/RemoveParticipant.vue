<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { participantApi } from '../api'

const props = defineProps<{ eventId: string; participantId: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const confirming = ref(false)

/** Retire le participant puis revient a la liste. */
async function remove(): Promise<void> {
  if (await submit(() => participantApi.remove(props.eventId, props.participantId))) {
    await router.push({ name: 'participants', params: { eventId: props.eventId } })
  }
}
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('participant.delete.title') }}</h2>
    <p>{{ t('participant.delete.intro') }}</p>
    <AppButton v-if="!confirming" variant="secondary" @click="confirming = true">
      {{ t('participant.delete.start') }}
    </AppButton>
    <template v-else>
      <AppButton variant="danger" :pending="pending" @click="remove">{{ t('participant.delete.confirm') }}</AppButton>
      <AppButton variant="secondary" @click="confirming = false">{{ t('common.cancel') }}</AppButton>
    </template>
    <FormMessage kind="error" :message="failure" />
  </section>
</template>
