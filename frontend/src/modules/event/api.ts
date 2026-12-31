import type { Page } from '@/composables/usePagedList'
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
  can: { update: boolean; manage_participants: boolean; manage_program: boolean; manage_finances: boolean; delete: boolean }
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

/** Indicateurs du tableau de bord, calcules par l'API. */
export interface Dashboard {
  countdown: { state: 'undated' | 'upcoming' | 'ongoing' | 'past'; days: number | null }
  participants: Record<'total' | 'invited' | 'pending' | 'confirmed' | 'declined', number>
  /** Montants en centimes. */
  finances: Record<
    'planned_cents' | 'spent_cents' | 'contributions_due_cents' | 'contributions_paid_cents',
    number
  >
  checklist: { key: 'date' | 'location' | 'participants' | 'planning' | 'practical_info'; done: boolean }[]
}

const path = (id: string): string => `/events/${encodeURIComponent(id)}`
const unwrap = ({ data }: { data: EvgEvent }): EvgEvent => data

/** Appels API des evenements. */
export const eventApi = {
  list: (page: number) => http.get<Page<EvgEvent>>(`/events?page=${page}`),
  get: (id: string) => http.get<{ data: EvgEvent }>(path(id)).then(unwrap),
  dashboard: (id: string) =>
    http.get<{ data: Dashboard }>(`${path(id)}/dashboard`).then(({ data }): Dashboard => data),
  create: (input: EventInput) => http.post<{ data: EvgEvent }>('/events', input).then(unwrap),
  update: (id: string, input: EventInput) => http.patch<{ data: EvgEvent }>(path(id), input).then(unwrap),
  remove: (id: string, name: string) => http.delete<void>(path(id), { name }),
}
