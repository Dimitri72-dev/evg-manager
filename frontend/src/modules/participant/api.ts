import type { Page } from '@/composables/usePagedList'
import { http } from '@/services/http'

export type ParticipantStatus = 'invited' | 'pending' | 'confirmed' | 'declined'

/** Statuts, dans l'ordre d'affichage. */
export const PARTICIPANT_STATUSES: ParticipantStatus[] = ['invited', 'pending', 'confirmed', 'declined']

/** Participant, vu par les organisateurs. */
export interface Participant {
  id: string
  display_name: string
  email: string | null
  phone: string | null
  status: ParticipantStatus
  responded_at: string | null
  is_honoree: boolean
  is_organizer: boolean
  can_be_invited: boolean
  invitation_status: 'sending' | 'sent' | 'failed' | null
  invitation_sent_at: string | null
  guest_notes: string | null
  internal_notes: string | null
}

/** Champs modifiables par un organisateur. */
export type ParticipantInput = Partial<
  Pick<Participant, 'display_name' | 'email' | 'phone' | 'status' | 'is_honoree' | 'internal_notes'>
>

/** Lien prive ; son adresse n'est connue qu'a la creation. */
export interface AccessLink {
  id: string
  created_at: string
  expires_at: string
  last_used_at: string | null
}

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/participants`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`
const unwrap = <T>({ data }: { data: T }): T => data

/** Appels API des participants et de leurs liens. */
export const participantApi = {
  list: (eventId: string, page: number) => http.get<Page<Participant>>(`${base(eventId)}?page=${page}`),
  get: (eventId: string, id: string) => http.get<{ data: Participant }>(one(eventId, id)).then(unwrap),
  create: (eventId: string, input: ParticipantInput) =>
    http.post<{ data: Participant }>(base(eventId), input).then(unwrap),
  update: (eventId: string, id: string, input: ParticipantInput) =>
    http.patch<{ data: Participant }>(one(eventId, id), input).then(unwrap),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
  invite: (eventId: string, ids: string[]) =>
    http.post<void>(`/events/${encodeURIComponent(eventId)}/invitations`, { participant_ids: ids }),
  setReminders: (eventId: string, enabled: boolean) =>
    http.put<void>(`/events/${encodeURIComponent(eventId)}/reminders`, { enabled }),
  links: (eventId: string, id: string) =>
    http.get<{ data: AccessLink[] }>(`${one(eventId, id)}/access-tokens`).then(unwrap),
  createLink: (eventId: string, id: string, confirmHonoree: boolean) =>
    http.post<{ data: AccessLink; url: string }>(`${one(eventId, id)}/access-tokens`, {
      confirm_honoree: confirmHonoree,
    }),
  revokeLink: (eventId: string, id: string, linkId: string) =>
    http.delete<void>(`${one(eventId, id)}/access-tokens/${encodeURIComponent(linkId)}`),
}
