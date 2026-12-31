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
import { taskApi, type TaskInput } from '../api'
import TaskForm from '../components/TaskForm.vue'

const props = defineProps<{ eventId: string; id: string }>()

const { t } = useI18n()
const router = useRouter()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const { tasks, members } = await taskApi.list(props.eventId)
  const task = tasks.find(({ id }) => id === props.id)
  if (!task) {
    throw new ApiError(404, '')
  }
  return { task, members }
})

const backToList = () => router.push({ name: 'tasks', params: { eventId: props.eventId } })

/** Enregistre la tache, puis revient a la liste. */
async function save(input: TaskInput): Promise<void> {
  await taskApi.update(props.eventId, props.id, input)
  await backToList()
}

/** Supprime la tache. */
async function remove(): Promise<void> {
  if (await submit(() => taskApi.remove(props.eventId, props.id))) {
    await backToList()
  }
}
</script>

<template>
  <AppLayout :title="t('task.edit')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <TaskForm :task="data.task" :members="data.members" :save="save" />
        <ConfirmButton
          :start-label="t('task.delete.start')"
          :confirm-label="t('task.delete.confirm')"
          :pending="pending"
          @confirm="remove"
        />
        <FormMessage kind="error" :message="failure" />
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'tasks', params: { eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('task.back') }}
    </RouterLink>
  </AppLayout>
</template>
