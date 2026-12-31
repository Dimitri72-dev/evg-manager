<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { activityApi } from '@/modules/activity/api'
import { eventApi } from '@/modules/event/api'
import { ApiError } from '@/services/http'
import { planningApi, type StepInput } from '../api'
import StepForm from '../components/StepForm.vue'

const props = defineProps<{ eventId: string; id?: string; activityId?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, activities, steps] = await Promise.all([
    eventApi.get(props.eventId),
    activityApi.list(props.eventId),
    planningApi.list(props.eventId),
  ])
  const step = steps.find(({ id }) => id === props.id)
  if (props.id && !step) {
    throw new ApiError(404, '')
  }
  // Une nouvelle etape suit la derniere, sinon elle ouvre l'evenement.
  const last = steps.at(-1)
  return { event, activities, step, defaultStart: last?.ends_at ?? last?.starts_at ?? event.starts_at }
})

const backToPlanning = () => router.push({ name: 'planning', params: { eventId: props.eventId } })

/** Cree ou remplace l'etape, puis revient au planning. */
async function save(input: StepInput): Promise<void> {
  await (props.id ? planningApi.update(props.eventId, props.id, input) : planningApi.create(props.eventId, input))
  await backToPlanning()
}

/** Retire l'etape du planning. */
async function remove(id: string): Promise<void> {
  if (await submit(() => planningApi.remove(props.eventId, id))) {
    await backToPlanning()
  }
}
</script>

<template>
  <AppLayout :title="id ? t('planning.edit') : t('planning.new')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <StepForm
          :step="data.step"
          :activities="data.activities"
          :activity-id="activityId"
          :timezone="data.event.timezone"
          :default-start="data.defaultStart"
          :save="save"
        />
        <ConfirmButton
          v-if="data.step"
          :start-label="t('planning.delete.start')"
          :confirm-label="t('planning.delete.confirm')"
          :pending="pending"
          @confirm="remove(data.step.id)"
        />
        <FormMessage kind="error" :message="failure" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'planning', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('planning.back') }}
    </RouterLink>
  </AppLayout>
</template>
