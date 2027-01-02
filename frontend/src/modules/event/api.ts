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
  reminders_enabled: boolean
  /** Suppression automatique ; null si elle est desactivee. */
  retained_until: string | null
  role: 'owner' | 'co_organizer'
  can: {
    update: boolean
    manage_participants: boolean
    manage_program: boolean
    manage_logistics: boolean
    manage_finances: boolean
    manage_members: boolean
    delete: boolean
  }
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
  /** Demandes recues par un lien de groupe, a valider. */
  join_requests: number
  /** Montants en centimes. */
  finances: Record<
    'planned_cents' | 'spent_cents' | 'contributions_due_cents' | 'contributions_paid_cents',
    number
  >
  /** Taches qui pressent : les premieres seulement. */
  tasks: {
    total: number
    open: number
    overdue: number
    urgent: { id: string; title: string; due_on: string; urgency: 'overdue' | 'soon' }[]
  }
  checklist: { key: 'date' | 'location' | 'participants' | 'planning' | 'practical_info'; done: boolean }[]
}

/** Droits de modification d'un co-organisateur, dans l'ordre d'affichage. */
export const PERMISSIONS = ['details', 'participants', 'program', 'logistics', 'finances'] as const
export type Permission = (typeof PERMISSIONS)[number]

/** Organisateur d'un evenement. */
export interface Member {
  id: string
  name: string
  email: string
  role: EvgEvent['role']
  permissions: Permission[]
}

/** Organisateurs et invitations en attente. */
export interface Organizers {
  members: Member[]
  invitations: {
    id: string
    email: string
    permissions: Permission[]
    status: 'sending' | 'sent' | 'failed'
    expires_at: string
  }[]
}

/** Invitation a co-organiser, recue par l'utilisateur connecte. */
export interface ReceivedInvitation {
  id: string
  event_name: string
  owner_name: string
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

const received = (id: string): string => `/member-invitations/${encodeURIComponent(id)}`

/** Appels API des organisateurs et de leurs invitations. */
export const memberApi = {
  list: (eventId: string) =>
    http.get<{ data: Organizers }>(`${path(eventId)}/members`).then(({ data }) => data),
  update: (eventId: string, id: string, permissions: Permission[]) =>
    http.patch<void>(`${path(eventId)}/members/${encodeURIComponent(id)}`, { permissions }),
  remove: (eventId: string, id: string) =>
    http.delete<void>(`${path(eventId)}/members/${encodeURIComponent(id)}`),
  leave: (eventId: string) => http.delete<void>(`${path(eventId)}/membership`),
  invite: (eventId: string, email: string, permissions: Permission[]) =>
    http.post<void>(`${path(eventId)}/member-invitations`, { email, permissions }),
  cancel: (eventId: string, id: string) =>
    http.delete<void>(`${path(eventId)}/member-invitations/${encodeURIComponent(id)}`),
  received: () => http.get<{ data: ReceivedInvitation[] }>('/member-invitations').then(({ data }) => data),
  accept: (id: string) =>
    http.post<{ data: { event_id: string } }>(`${received(id)}/accept`).then(({ data }) => data.event_id),
  decline: (id: string) => http.delete<void>(received(id)),
}
