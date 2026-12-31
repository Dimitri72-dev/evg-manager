import { http } from '@/services/http'

/** Evenement, tel que renvoye par l'API ; les dates sont en UTC. */
export interface EvgEvent {
  id: string
  name: string
  description: string | null
  location: string | null
  practical_info: string | null
  starts_at: string | null
  ends_at: string | null
  timezone: string
  currency: string
  role: 'owner' | 'co_organizer'
  can: { update: boolean; delete: boolean }
}

/** Saisie d'un evenement ; les dates sont en heure locale de l'evenement (AAAA-MM-JJTHH:MM). */
export interface EventInput {
  name: string
  description: string | null
  location: string | null
  practical_info: string | null
  starts_at: string | null
  ends_at: string | null
  timezone: string
}

/** Page de resultats. */
export interface EventPage {
  data: EvgEvent[]
  meta: { current_page: number; last_page: number }
}

const path = (id: string): string => `/events/${encodeURIComponent(id)}`
const unwrap = ({ data }: { data: EvgEvent }): EvgEvent => data

/** Appels API des evenements. */
export const eventApi = {
  list: (page = 1) => http.get<EventPage>(`/events?page=${page}`),
  get: (id: string) => http.get<{ data: EvgEvent }>(path(id)).then(unwrap),
  create: (input: EventInput) => http.post<{ data: EvgEvent }>('/events', input).then(unwrap),
  update: (id: string, input: EventInput) => http.patch<{ data: EvgEvent }>(path(id), input).then(unwrap),
  remove: (id: string, name: string) => http.delete<void>(path(id), { name }),
}
