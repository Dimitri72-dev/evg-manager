<script setup lang="ts">
import { reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import AppButton from '@/components/AppButton.vue'
import FormMessage from '@/components/FormMessage.vue'
import SelectField from '@/components/SelectField.vue'
import TextArea from '@/components/TextArea.vue'
import TextField from '@/components/TextField.vue'
import { useForm } from '@/composables/useForm'
import { TASK_PRIORITIES, TASK_STATUSES, type Task, type TaskBoard, type TaskInput } from '../api'

const props = defineProps<{
  task: Task
  members: TaskBoard['members']
  save: (input: TaskInput) => Promise<void>
}>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()

const { task } = props
const fields = reactive({
  title: task.title,
  description: task.description ?? '',
  assignee_id: task.assignee_id ?? '',
  due_on: task.due_on ?? '',
  status: task.status,
  priority: task.priority,
})
const statuses = TASK_STATUSES.map((value) => ({ value, label: t(`task.status.${value}`) }))
const priorities = TASK_PRIORITIES.map((value) => ({ value, label: t(`task.priority.${value}`) }))
const assignees = [
  { value: '', label: t('task.nobody') },
  ...props.members.map(({ id, name, is_me: isMe }) => ({ value: id, label: isMe ? t('task.me', { name }) : name })),
]

/** Envoie la tache complete ; un champ vide vaut null. */
const send = () =>
  submit(() =>
    props.save({
      ...fields,
      description: fields.description || null,
      assignee_id: fields.assignee_id || null,
      due_on: fields.due_on || null,
    }),
  )
</script>

<template>
  <form class="grid gap-5 rounded-3xl bg-white p-5 shadow-sm sm:p-8" novalidate @submit.prevent="send">
    <TextField v-model="fields.title" :label="t('task.name')" required maxlength="120" :error="errors.title" />
    <SelectField
      v-model="fields.assignee_id"
      :label="t('task.assignee')"
      :options="assignees"
      :error="errors.assignee_id"
    />
    <TextField v-model="fields.due_on" :label="t('task.dueOn')" type="date" :error="errors.due_on" />
    <SelectField
      v-model="fields.status"
      :label="t('task.status.label')"
      :options="statuses"
      :error="errors.status"
    />
    <SelectField
      v-model="fields.priority"
      :label="t('task.priority.label')"
      :options="priorities"
      :error="errors.priority"
    />
    <TextArea v-model="fields.description" :label="t('task.description')" :error="errors.description" />
    <FormMessage kind="error" :message="failure" />
    <AppButton type="submit" :pending="pending">{{ t('common.save') }}</AppButton>
  </form>
</template>
