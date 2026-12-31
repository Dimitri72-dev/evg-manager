<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import type { Task } from '../api'
import DueDate from './DueDate.vue'

defineProps<{ eventId: string; task: Task; assignee?: string; pending: boolean }>()
defineEmits<{ toggle: [] }>()

const { t } = useI18n()
</script>

<template>
  <li class="flex items-start gap-2 rounded-2xl bg-white p-3 shadow-sm">
    <label class="grid size-11 shrink-0 cursor-pointer place-items-center">
      <input
        type="checkbox"
        class="size-6 accent-emerald-700"
        :checked="task.status === 'done'"
        :disabled="pending"
        :aria-label="t(task.status === 'done' ? 'task.uncheck' : 'task.check', { title: task.title })"
        @change="$emit('toggle')"
      />
    </label>
    <RouterLink :to="{ name: 'task', params: { eventId, id: task.id } }" class="grid min-w-0 grow gap-0.5 py-2">
      <span
        class="font-bold break-words"
        :class="task.status === 'done' ? 'text-slate-600 line-through' : 'text-violet-900'"
      >
        {{ task.title }}
      </span>
      <template v-if="task.status !== 'done'">
        <span v-if="task.priority === 'high'" class="text-sm font-semibold text-amber-900">
          {{ t('task.highPriority') }}
        </span>
        <DueDate v-if="task.due_on" :due-on="task.due_on" :urgency="task.urgency" />
        <span v-if="task.status === 'in_progress'" class="text-sm text-slate-600">
          {{ t('task.status.in_progress') }}
        </span>
      </template>
      <span v-if="assignee" class="text-sm break-words text-slate-600">{{ assignee }}</span>
    </RouterLink>
  </li>
</template>
