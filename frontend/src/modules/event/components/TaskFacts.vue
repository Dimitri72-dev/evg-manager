<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import DueDate from '@/modules/task/components/DueDate.vue'
import type { Dashboard } from '../api'

defineProps<{ eventId: string; tasks: Dashboard['tasks'] }>()

const { t } = useI18n()
</script>

<template>
  <div v-if="tasks.total" class="grid gap-3">
    <p class="font-semibold">
      {{ t('task.count', { total: tasks.total }, tasks.total - tasks.open) }}
    </p>
    <p v-if="tasks.overdue" class="font-bold text-rose-700">{{ t('task.overdueCount', tasks.overdue) }}</p>
    <ul v-if="tasks.urgent.length" class="grid gap-2">
      <li v-for="task in tasks.urgent" :key="task.id">
        <RouterLink
          :to="{ name: 'task', params: { eventId, id: task.id } }"
          class="grid gap-0.5 rounded-2xl bg-violet-50 p-3 hover:bg-violet-100"
        >
          <span class="font-bold break-words text-violet-900">{{ task.title }}</span>
          <DueDate :due-on="task.due_on" :urgency="task.urgency" />
        </RouterLink>
      </li>
    </ul>
  </div>
</template>
