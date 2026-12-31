import type { Visibility } from '@/components/VisibilityField.vue'
import type { BookingStatus } from '@/modules/activity/api'
import { http } from '@/services/http'

/** Etape du planning, vue par les organisateurs ; les dates sont en UTC. */
export interface Step {
  id: string
  activity_id: string | null
  booking_status: BookingStatus | null
  title: string | null
  label: string
  starts_at: string
  ends_at: string | null
  travel_minutes: number | null
  address: string | null
  place: string | null
  notes: string | null
  visibility: Visibility
  /** Visibilite reelle : une etape n'est jamais plus visible que son activite. */
  effective_visibility: Visibility
}

/** Etape a enregistrer ; les dates sont en heure locale de l'evenement (AAAA-MM-JJTHH:MM). */
export interface StepInput {
  activity_id: string | null
  title: string | null
  starts_at: string
  ends_at: string | null
  travel_minutes: string | null
  address: string | null
  notes: string | null
  visibility: Visibility
}

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/planning`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`

/** Appels API du planning. */
export const planningApi = {
  list: (eventId: string) => http.get<{ data: Step[] }>(base(eventId)).then(({ data }) => data),
  create: (eventId: string, input: StepInput) => http.post<void>(base(eventId), input),
  update: (eventId: string, id: string, input: StepInput) => http.put<void>(one(eventId, id), input),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
}
