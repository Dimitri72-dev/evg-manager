<script setup lang="ts">
import FullCalendar, { type CalendarOptions, type EventApi } from '@fullcalendar/vue3'
import interactionPlugin from '@fullcalendar/vue3/interaction'
import frLocale from '@fullcalendar/vue3/locales/fr'
import classicTheme from '@fullcalendar/vue3/themes/classic'
import timeGridPlugin from '@fullcalendar/vue3/timegrid'
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import FormMessage from '@/components/FormMessage.vue'
import type { Visibility } from '@/components/VisibilityField.vue'
import { useForm } from '@/composables/useForm'
import { formatPeriod, toLocalInput } from '@/utils/dates'
import type { Step } from '../api'
import '@fullcalendar/vue3/skeleton.css'
import '@fullcalendar/vue3/themes/classic/theme.css'
import '@fullcalendar/vue3/themes/classic/palette.css'

const props = defineProps<{
  steps: Step[]
  timezone: string
  /** Debut de l'evenement, affiche tant que le planning est vide. */
  startsAt: string | null
  editable: boolean
  /** Enregistre de nouveaux horaires, en heure locale de l'evenement. */
  move: (step: Step, startsAt: string, endsAt: string | null) => Promise<Step>
}>()
const emit = defineEmits<{ open: [id: string] }>()

const { t } = useI18n()
const { pending, errors, failure, submit } = useForm()
const success = ref('')

const COLORS: Record<Visibility, string> = { organizers: '#334155', participants: '#5b21b6', everyone: '#065f46' }
const visibilities = Object.keys(COLORS) as Visibility[]

const local = (iso: string): string => toLocalInput(iso, props.timezone)
const first = props.steps[0]?.starts_at ?? props.startsAt ?? new Date().toISOString()
const last = props.steps.at(-1)?.starts_at ?? first
const span = Math.round((Date.parse(local(last).slice(0, 10)) - Date.parse(local(first).slice(0, 10))) / 86_400_000) + 1
// Un seul jour a la fois sur telephone ; ailleurs, tout l'evenement jusqu'a une semaine.
const days = window.matchMedia('(min-width: 40rem)').matches ? Math.min(Math.max(span, 1), 7) : 1

/** Enregistre un deplacement fait dans le calendrier, ou l'annule si l'API le refuse. */
async function save(event: EventApi, revert: () => void): Promise<void> {
  const step = props.steps.find(({ id }) => id === event.id)
  success.value = ''
  const ok =
    step !== undefined &&
    !pending.value &&
    (await submit(async () => {
      const saved = await props.move(step, event.startStr.slice(0, 16), event.endStr.slice(0, 16) || null)
      success.value = t('planning.calendar.moved', {
        name: saved.label,
        date: formatPeriod(saved.starts_at, saved.ends_at, props.timezone),
      })
    }))
  if (!ok) {
    revert()
  }
}

// Le calendrier recoit des heures locales presentees comme UTC : il affiche ainsi l'heure du lieu, quel que soit l'appareil.
const options = computed<CalendarOptions>(() => ({
  plugins: [classicTheme, timeGridPlugin, interactionPlugin],
  locale: frLocale,
  timeZone: 'UTC',
  now: `${local(new Date().toISOString())}:00Z`,
  views: { event: { type: 'timeGrid', duration: { days } } },
  initialView: 'event',
  initialDate: local(first).slice(0, 10),
  scrollTime: `${local(first).slice(11, 13)}:00:00`,
  headerToolbar: { start: 'title', center: '', end: 'prev,next' },
  allDaySlot: false,
  height: 560,
  snapDuration: '00:15:00',
  eventLongPressDelay: 400,
  eventDragMinDistance: 5,
  eventStartEditable: props.editable && !pending.value,
  eventDurationEditable: props.editable && !pending.value,
  eventInteractive: props.editable,
  events: props.steps.map((step) => ({
    id: step.id,
    title: step.booking_status === 'cancelled' ? t('planning.calendar.cancelled', { name: step.label }) : step.label,
    start: `${local(step.starts_at)}:00Z`,
    end: step.ends_at ? `${local(step.ends_at)}:00Z` : undefined,
    color: COLORS[step.effective_visibility],
    contrastColor: '#ffffff',
  })),
  eventClick: ({ event }) => props.editable && emit('open', event.id),
  eventDrop: ({ event, revert }) => save(event, revert),
  eventResize: ({ event, revert }) => save(event, revert),
}))
</script>

<template>
  <section class="grid gap-4 rounded-3xl bg-white p-3 shadow-sm sm:p-5" :aria-label="t('planning.calendar.title')">
    <p v-if="editable" class="text-slate-700">{{ t('planning.calendar.hint') }}</p>
    <FullCalendar :options="options" />
    <ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
      <li v-for="visibility in visibilities" :key="visibility" class="flex items-center gap-2">
        <svg class="size-3" viewBox="0 0 12 12" aria-hidden="true">
          <circle cx="6" cy="6" r="6" :fill="COLORS[visibility]" />
        </svg>
        {{ t(`visibility.${visibility}`) }}
      </li>
    </ul>
    <FormMessage kind="error" :message="errors.starts_at || errors.ends_at || failure" />
    <FormMessage kind="success" :message="success" />
  </section>
</template>
