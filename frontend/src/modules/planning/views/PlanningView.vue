<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { planningApi } from '../api'
import StepTimes from '../components/StepTimes.vue'
import { findConflicts, groupByDay } from '../schedule'

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const { data, state, load } = useAsync(async () => {
  const [event, steps] = await Promise.all([eventApi.get(props.eventId), planningApi.list(props.eventId)])
  return { event, steps }
})
const days = computed(() => (data.value ? groupByDay(data.value.steps, data.value.event.timezone) : []))
const conflicts = computed(() =>
  findConflicts((data.value?.steps ?? []).filter(({ booking_status: status }) => status !== 'cancelled')),
)
</script>

<template>
  <AppLayout :title="t('planning.title')">
    <AsyncState :state="state" @retry="load">
      <template v-if="data">
        <p class="text-lg break-words">{{ data.event.name }}</p>
        <RouterLink
          v-if="data.event.can.manage_program"
          :to="{ name: 'step-create', params: { eventId } }"
          class="rounded-full bg-violet-800 px-6 py-3 text-center font-bold text-white hover:bg-violet-900"
        >
          {{ t('planning.add') }}
        </RouterLink>
        <p v-if="!days.length" class="text-slate-600">{{ t('planning.empty') }}</p>
        <section v-for="day in days" :key="day.key" class="grid gap-3">
          <h2 class="text-xl font-bold first-letter:uppercase">{{ day.title }}</h2>
          <ol class="grid gap-3">
            <li v-for="step in day.items" :key="step.id">
              <component
                :is="data.event.can.manage_program ? RouterLink : 'div'"
                :to="data.event.can.manage_program ? { name: 'step', params: { eventId, id: step.id } } : undefined"
                class="grid gap-1 rounded-2xl bg-white p-4 shadow-sm"
              >
                <StepTimes :step="step" :timezone="data.event.timezone" />
                <p
                  class="font-bold break-words text-violet-900"
                  :class="{ 'line-through': step.booking_status === 'cancelled' }"
                >
                  {{ step.label }}
                </p>
                <p v-if="step.place" class="break-words">{{ step.place }}</p>
                <p v-if="step.notes" class="break-words whitespace-pre-line text-slate-700">{{ step.notes }}</p>
                <p class="text-sm text-slate-600">
                  {{
                    step.booking_status === 'cancelled'
                      ? t('activity.cancelledHint')
                      : t(`visibility.${step.effective_visibility}`)
                  }}
                </p>
                <p v-if="conflicts.has(step)" class="rounded-xl bg-amber-100 px-3 py-2 text-sm text-amber-950">
                  {{ t('planning.conflict') }}
                </p>
              </component>
            </li>
          </ol>
        </section>
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'activities', params: { eventId } }">{{ t('program.activities') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
