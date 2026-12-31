<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import ConfirmButton from '@/components/ConfirmButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { ApiError } from '@/services/http'
import { activityApi, type ActivityInput } from '../api'
import ActivityForm from '../components/ActivityForm.vue'

const props = defineProps<{ eventId: string; id?: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data: activity, state, load } = useAsync(async () => {
  if (!props.id) {
    return null
  }
  const found = (await activityApi.list(props.eventId)).find(({ id }) => id === props.id)
  if (!found) {
    throw new ApiError(404, '')
  }
  return found
})

const backToList = () => router.push({ name: 'activities', params: { eventId: props.eventId } })

/** Cree ou remplace l'activite, puis revient au catalogue. */
async function save(input: ActivityInput): Promise<void> {
  await (props.id ? activityApi.update(props.eventId, props.id, input) : activityApi.create(props.eventId, input))
  await backToList()
}

/** Supprime l'activite ; l'API refuse si elle est au planning. */
async function remove(id: string): Promise<void> {
  if (await submit(() => activityApi.remove(props.eventId, id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="id ? activity?.name : t('activity.new')">
    <AsyncState :state="state" @retry="load">
      <RouterLink
        v-if="activity"
        :to="{ name: 'step-create', params: { eventId }, query: { activite: activity.id } }"
        class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
      >
        {{ t('activity.plan') }}
      </RouterLink>
      <ActivityForm :activity="activity ?? undefined" :save="save" />
      <ConfirmButton
        v-if="activity"
        :start-label="t('activity.delete.start')"
        :confirm-label="t('activity.delete.confirm')"
        :pending="pending"
        @confirm="remove(activity.id)"
      />
      <FormMessage kind="error" :message="failure" />
    </AsyncState>
    <RouterLink :to="{ name: 'activities', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('activity.back') }}
    </RouterLink>
  </AppLayout>
</template>
