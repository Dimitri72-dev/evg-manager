import type { Visibility } from '@/components/VisibilityField.vue'
import { http } from '@/services/http'

export type BookingStatus = 'idea' | 'to_book' | 'booked' | 'cancelled'

/** Etats de reservation, dans l'ordre d'affichage. */
export const BOOKING_STATUSES: BookingStatus[] = ['idea', 'to_book', 'booked', 'cancelled']

/** Activite du catalogue ; les montants sont en centimes. */
export interface Activity {
  id: string
  name: string
  description: string | null
  duration_minutes: number | null
  address: string | null
  price_per_person_cents: number | null
  price_total_cents: number | null
  min_participants: number | null
  max_participants: number | null
  contact: string | null
  website: string | null
  latitude: number | null
  longitude: number | null
  booking_status: BookingStatus
  booking_notes: string | null
  visibility: Visibility
}

type WholeNumbers = 'duration_minutes' | 'min_participants' | 'max_participants'

/** Fiche complete a enregistrer ; les nombres entiers sont transmis tels que saisis, et controles par l'API. */
export type ActivityInput = Omit<Activity, 'id' | WholeNumbers> & Record<WholeNumbers, string | null>

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/activities`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`

/** Appels API du catalogue d'activites. */
export const activityApi = {
  list: (eventId: string) => http.get<{ data: Activity[] }>(base(eventId)).then(({ data }) => data),
  create: (eventId: string, input: ActivityInput) => http.post<void>(base(eventId), input),
  update: (eventId: string, id: string, input: ActivityInput) => http.put<void>(one(eventId, id), input),
  order: (eventId: string, ids: string[]) => http.put<void>(`${base(eventId)}/order`, { ids }),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
}
