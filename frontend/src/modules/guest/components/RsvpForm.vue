<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import { guestApi, type GuestSpace, type GuestStatus } from '../api'

defineProps<{ status: GuestStatus }>()
const emit = defineEmits<{ change: [space: GuestSpace] }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const answered = ref('')
const choices = ['confirmed', 'pending', 'declined'] as const

/** Enregistre la reponse, modifiable a tout moment. */
async function answer(status: (typeof choices)[number]): Promise<void> {
  answered.value = ''
  const ok = await submit(async () => emit('change', await guestApi.answer(status)))
  answered.value = ok ? t(`guest.answered.${status}`) : ''
}
</script>

<template>
  <section class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm">
    <h2 class="text-xl font-bold">{{ t('guest.question') }}</h2>
    <button
      v-for="choice in choices"
      :key="choice"
      type="button"
      :aria-pressed="status === choice"
      :disabled="pending"
      class="min-h-14 rounded-full border-2 border-violet-800 px-6 text-lg font-bold text-violet-900 aria-pressed:bg-violet-800 aria-pressed:text-white"
      @click="answer(choice)"
    >
      {{ t(`guest.${choice}`) }}
    </button>
    <FormMessage kind="error" :message="failure" />
    <FormMessage kind="success" :message="answered" />
  </section>
</template>
