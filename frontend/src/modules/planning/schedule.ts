import { ref } from 'vue'
import { formatTime, toLocalInput } from '@/utils/dates'
import type { Step, StepInput } from './api'

/** Presentation choisie, conservee le temps de modifier une etape. */
export const planningMode = ref<'list' | 'calendar'>('list')

/** Horaires d'une etape ; les dates sont en UTC. */
export interface Timed {
  starts_at: string
  ends_at: string | null
  travel_minutes: number | null
}

/** Etapes d'une meme journee, dans le calendrier du lieu. */
export interface Day<T> {
  key: string
  title: string
  items: T[]
}

const dayKey = (iso: string, timeZone: string): string => toLocalInput(iso, timeZone).slice(0, 10)
const departure = (item: Timed): number => Date.parse(item.starts_at) - (item.travel_minutes ?? 0) * 60_000

/**
 * Regroupe par jour des etapes deja triees ; une etape a 01h00 appartient au jour qui commence.
 */
export function groupByDay<T extends Timed>(items: T[], timeZone: string): Day<T>[] {
  const days: Day<T>[] = []
  for (const item of items) {
    const key = dayKey(item.starts_at, timeZone)
    if (days.at(-1)?.key !== key) {
      const title = new Date(item.starts_at).toLocaleDateString('fr-FR', {
        timeZone,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
      })
      days.push({ key, title, items: [] })
    }
    days.at(-1)!.items.push(item)
  }

  return days
}

/** Presente les horaires d'une etape ; le jour de fin est precise s'il differe. */
export function formatSlot(item: Timed, timeZone: string): string {
  const start = formatTime(item.starts_at, timeZone)
  if (!item.ends_at) {
    return start
  }
  const end = formatTime(item.ends_at, timeZone)
  const endDay = new Date(item.ends_at).toLocaleDateString('fr-FR', { timeZone, weekday: 'short' })

  return dayKey(item.starts_at, timeZone) === dayKey(item.ends_at, timeZone)
    ? `${start} – ${end}`
    : `${start} – ${endDay} ${end}`
}

/** Heure de depart pour arriver a l'heure, trajet compris. */
export function formatDeparture(item: Timed, timeZone: string): string {
  return formatTime(new Date(departure(item)).toISOString(), timeZone)
}

/**
 * Trouve les etapes qui commencent, trajet compris, avant la fin d'une etape precedente.
 *
 * @param items etapes triees par heure de debut
 */
export function findConflicts<T extends Timed>(items: T[]): Set<T> {
  const conflicts = new Set<T>()
  let busyUntil = -Infinity
  for (const item of items) {
    if (departure(item) < busyUntil) {
      conflicts.add(item)
    }
    busyUntil = Math.max(busyUntil, Date.parse(item.ends_at ?? item.starts_at))
  }

  return conflicts
}

/**
 * Reprend une etape a l'identique, avec de nouveaux horaires locaux (AAAA-MM-JJTHH:MM).
 */
export function moveStep(step: Step, startsAt: string, endsAt: string | null): StepInput {
  return {
    activity_id: step.activity_id,
    title: step.title,
    starts_at: startsAt,
    ends_at: endsAt,
    travel_minutes: step.travel_minutes === null ? null : String(step.travel_minutes),
    address: step.address,
    notes: step.notes,
    latitude: step.latitude,
    longitude: step.longitude,
    visibility: step.visibility,
  }
}
