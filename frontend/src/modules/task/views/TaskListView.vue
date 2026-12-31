<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import TextField from '@/components/TextField.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { taskApi, type Task } from '../api'
import TaskRow from '../components/TaskRow.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const { data, state, load } = useAsync(() => taskApi.list(props.eventId))
const title = ref('')

const open = computed(() => data.value?.tasks.filter(({ status }) => status !== 'done') ?? [])
const done = computed(() => data.value?.tasks.filter(({ status }) => status === 'done') ?? [])
const names = computed(
  () =>
    new Map(data.value?.members.map(({ id, name, is_me: isMe }) => [id, isMe ? t('task.me', { name }) : name])),
)
const nameOf = (task: Task): string | undefined => names.value.get(task.assignee_id ?? '')

/** Execute une ecriture, puis recharge : l'ordre et les retards sont calcules par l'API. */
async function change(action: () => Promise<void>): Promise<boolean> {
  const ok = await submit(action)
  data.value = await taskApi.list(props.eventId).catch(() => data.value)
  return ok
}

/** Ajoute une tache avec son seul titre ; le reste se precise ensuite. */
async function add(): Promise<void> {
  if (await change(() => taskApi.create(props.eventId, title.value))) {
    title.value = ''
  }
}

/** Coche ou decoche une tache. */
const toggle = (task: Task) =>
  change(() => taskApi.setStatus(props.eventId, task.id, task.status === 'done' ? 'todo' : 'done'))
</script>

<template>
  <AppLayout :title="t('task.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <form class="grid gap-3 rounded-3xl bg-white p-5 shadow-sm" novalidate @submit.prevent="add">
          <TextField v-model="title" :label="t('task.quick.label')" maxlength="120" required :error="errors.title" />
          <AppButton type="submit" :pending="pending">{{ t('task.quick.submit') }}</AppButton>
        </form>
        <FormMessage kind="error" :message="failure" />
        <p v-if="!open.length" class="text-slate-600">{{ t(done.length ? 'task.allDone' : 'task.empty') }}</p>
        <ul class="grid gap-3">
          <TaskRow
            v-for="task in open"
            :key="task.id"
            :event-id="eventId"
            :task="task"
            :assignee="nameOf(task)"
            :pending="pending"
            @toggle="toggle(task)"
          />
        </ul>
        <details v-if="done.length">
          <summary class="min-h-11 cursor-pointer py-2 font-semibold text-violet-800">
            {{ t('task.done', { count: done.length }) }}
          </summary>
          <ul class="grid gap-3">
            <TaskRow
              v-for="task in done"
              :key="task.id"
              :event-id="eventId"
              :task="task"
              :assignee="nameOf(task)"
              :pending="pending"
              @toggle="toggle(task)"
            />
          </ul>
        </details>
      </template>
    </AsyncState>
    <RouterLink :to="{ name: 'event', params: { id: eventId } }" class="font-semibold text-violet-800 underline">
      {{ t('participant.back') }}
    </RouterLink>
  </AppLayout>
</template>
