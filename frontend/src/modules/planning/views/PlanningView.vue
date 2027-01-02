<script setup lang="ts">
import { computed, defineAsyncComponent } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import AsyncState from '@/components/AsyncState.vue'
import { useAsync } from '@/composables/useAsync'
import AppLayout from '@/layouts/AppLayout.vue'
import { eventApi } from '@/modules/event/api'
import { planningApi, type Step } from '../api'
import PlanningExport from '../components/PlanningExport.vue'
import StepTimes from '../components/StepTimes.vue'
import { findConflicts, groupByDay, moveStep, planningMode } from '../schedule'

// Charge a la demande : la liste, seule utile a la plupart, n'attend pas la bibliotheque de calendrier.
const PlanningCalendar = defineAsyncComponent(() => import('../components/PlanningCalendar.vue'))

const props = defineProps<{ eventId: string }>()

const { t } = useI18n()
const router = useRouter()
const modes = ['list', 'calendar'] as const
const { data, state, load } = useAsync(async () => {
  const [event, steps] = await Promise.all([eventApi.get(props.eventId), planningApi.list(props.eventId)])
  return { event, steps }
})
const days = computed(() => (data.value ? groupByDay(data.value.steps, data.value.event.timezone) : []))
const conflicts = computed(() =>
  findConflicts((data.value?.steps ?? []).filter(({ booking_status: status }) => status !== 'cancelled')),
)

/** Enregistre de nouveaux horaires et remet les etapes dans l'ordre. */
async function move(step: Step, startsAt: string, endsAt: string | null): Promise<Step> {
  const saved = await planningApi.update(props.eventId, step.id, moveStep(step, startsAt, endsAt))
  if (data.value) {
    const steps = data.value.steps.map((other) => (other.id === saved.id ? saved : other))
    data.value = { ...data.value, steps: steps.sort((a, b) => a.starts_at.localeCompare(b.starts_at)) }
  }
  return saved
}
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
        <div class="grid grid-cols-2 gap-1 rounded-full bg-violet-100 p-1" role="group" :aria-label="t('planning.mode.label')">
          <button
            v-for="mode in modes"
            :key="mode"
            type="button"
            class="min-h-11 rounded-full font-semibold"
            :class="planningMode === mode ? 'bg-white text-violet-900 shadow-sm' : 'text-slate-700'"
            :aria-pressed="planningMode === mode"
            @click="planningMode = mode"
          >
            {{ t(`planning.mode.${mode}`) }}
          </button>
        </div>
        <PlanningCalendar
          v-if="planningMode === 'calendar'"
          :steps="data.steps"
          :timezone="data.event.timezone"
          :starts-at="data.event.starts_at"
          :editable="data.event.can.manage_program"
          :move="move"
          @open="router.push({ name: 'step', params: { eventId, id: $event } })"
        />
        <p v-else-if="!days.length" class="text-slate-600">{{ t('planning.empty') }}</p>
        <section v-for="day in planningMode === 'list' ? days : []" :key="day.key" class="grid gap-3">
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
        <PlanningExport v-if="days.length" :event-id="eventId" />
      </template>
    </AsyncState>
    <nav class="flex flex-wrap gap-x-6 gap-y-3 font-semibold text-violet-800 underline">
      <RouterLink :to="{ name: 'activities', params: { eventId } }">{{ t('program.activities') }}</RouterLink>
      <RouterLink :to="{ name: 'map', params: { eventId } }">{{ t('map.link') }}</RouterLink>
      <RouterLink :to="{ name: 'event', params: { id: eventId } }">{{ t('participant.back') }}</RouterLink>
    </nav>
  </AppLayout>
</template>
