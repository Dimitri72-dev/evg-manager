<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import FormMessage from '@/components/FormMessage.vue'
import { useAsync } from '@/composables/useAsync'
import { useForm } from '@/composables/useForm'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { activityApi } from '../api'
import ActivityCard from '../components/ActivityCard.vue'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { pending, failure, submit } = useForm()
const { data, state, load } = useAsync(async () => {
  const [event, activities] = await Promise.all([eventApi.get(props.eventId), activityApi.list(props.eventId)])
  return { event, activities }
})

/** Echange une activite avec sa voisine ; l'affichage suit une fois l'ordre enregistre. */
async function move(index: number, offset: -1 | 1): Promise<void> {
  const activities = [...(data.value?.activities ?? [])]
  activities.splice(index + offset, 0, ...activities.splice(index, 1))
  await submit(async () => {
    await activityApi.order(
      props.eventId,
      activities.map(({ id }) => id),
    )
    if (data.value) {
      data.value = { ...data.value, activities }
    }
  })
}
</script>

<template>
  <AppLayout :title="t('activity.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p class="text-lg break-words">{{ data.event.name }}</p>
        <RouterLink
          v-if="data.event.can.manage_program"
          :to="{ name: 'activity-create', params: { eventId } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('activity.add') }}
        </RouterLink>
        <p v-if="!data.activities.length" class="text-slate-600">{{ t('activity.empty') }}</p>
        <FormMessage kind="error" :message="failure" />
        <ol class="grid gap-3">
          <li
            v-for="(activity, index) in data.activities"
            :key="activity.id"
            class="flex items-center justify-between gap-2 rounded-2xl bg-white p-4 shadow-sm"
          >
            <component
              :is="data.event.can.manage_program ? RouterLink : 'div'"
              :to="
                data.event.can.manage_program
                  ? { name: 'activity', params: { eventId, id: activity.id } }
                  : undefined
              "
              class="min-w-0 grow"
            >
              <ActivityCard :activity="activity" :currency="data.event.currency" />
            </component>
            <div v-if="data.event.can.manage_program && data.activities.length > 1" class="grid shrink-0">
              <button
                type="button"
                class="size-11 rounded-full text-xl text-violet-900 hover:bg-violet-100 disabled:opacity-30"
                :disabled="pending || index === 0"
                :aria-label="t('activity.moveUp', { name: activity.name })"
                @click="move(index, -1)"
              >
                ↑
              </button>
              <button
                type="button"
                class="size-11 rounded-full text-xl text-violet-900 hover:bg-violet-100 disabled:opacity-30"
                :disabled="pending || index === data.activities.length - 1"
                :aria-label="t('activity.moveDown', { name: activity.name })"
                @click="move(index, 1)"
              >
                ↓
              </button>
            </div>
          </li>
        </ol>
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'planning', params: { eventId } }">{{ t('program.planning') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
