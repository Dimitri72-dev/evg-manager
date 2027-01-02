<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useForm } from '@/composables/useForm'
import type { EvgEvent } from '@/modules/event/api'
import { formatDay } from '@/utils/dates'
import { privacyApi } from '../api'

const props = defineProps<{ event: EvgEvent }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const until = ref(props.event.retained_until)
const success = ref('')

/** Repousse la suppression automatique. */
async function keep(): Promise<void> {
  success.value = ''
  const ok = await submit(async () => {
    until.value = await privacyApi.keep(props.event.id)
  })
  success.value = ok ? t('privacy.event.kept') : ''
}
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-5 shadow-sm sm:p-8">
    <h2 class="text-xl font-bold">{{ t('privacy.event.title') }}</h2>
    <p>{{ t('privacy.event.intro') }}</p>
    <a
      :href="privacyApi.eventExport(event.id)"
      download
      class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
    >
      {{ t('privacy.event.export') }}
    </a>
    <template v-if="until">
      <p>{{ t('privacy.event.until', { date: formatDay(until) }) }}</p>
      <AppButton variant="secondary" :pending="pending" @click="keep">{{ t('privacy.event.keep') }}</AppButton>
      <FormMessage kind="error" :message="failure" />
      <FormMessage kind="success" :message="success" />
    </template>
  </section>
</template>
