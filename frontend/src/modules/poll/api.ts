import type { Visibility } from '@/components/VisibilityField.vue'
import { http } from '@/services/http'

/** Sondage tel que le voit un votant. */
export interface Poll {
  id: string
  question: string
  is_multiple: boolean
  is_anonymous: boolean
  /** Instant UTC. */
  closes_at: string | null
  is_closed: boolean
  voters_count: number
  /** Le total est null tant que le lecteur ne peut pas le connaitre. */
  options: { id: string; label: string; votes_count: number | null }[]
  has_voted: boolean
  /** Toujours vide pour un vote anonyme : l'API ne le relit a personne. */
  my_option_ids: string[]
}

/** Sondage vu par un organisateur. */
export interface ManagedPoll extends Poll {
  visibility: Visibility
  is_editable: boolean
  /** Noms des votants par choix ; null si le vote est anonyme. */
  voters: Record<string, string[]> | null
}

/** Saisie d'un sondage ; la date limite est en heure du lieu. */
export interface PollInput {
  question: string
  options: string[]
  is_multiple: boolean
  is_anonymous: boolean
  visibility: Visibility
  closes_at: string | null
}

const path = (eventId: string, id = ''): string =>
  `/events/${encodeURIComponent(eventId)}/polls${id && `/${encodeURIComponent(id)}`}`

/** Appels API des sondages, cote organisateurs. */
export const pollApi = {
  list: (eventId: string) => http.get<{ data: ManagedPoll[] }>(path(eventId)).then(({ data }) => data),
  create: (eventId: string, input: PollInput) => http.post<void>(path(eventId), input),
  update: (eventId: string, id: string, input: PollInput) => http.put<void>(path(eventId, id), input),
  setDeadline: (eventId: string, id: string, closesAt: string | null) =>
    http.put<void>(`${path(eventId, id)}/deadline`, { closes_at: closesAt }),
  close: (eventId: string, id: string) => http.post<void>(`${path(eventId, id)}/close`),
  remove: (eventId: string, id: string) => http.delete<void>(path(eventId, id)),
  vote: (eventId: string, id: string, optionIds: string[]) =>
    http.put<void>(`${path(eventId, id)}/vote`, { option_ids: optionIds }),
}

/** Appels API des sondages, cote participant ; voter renvoie la liste a jour. */
export const guestPollApi = {
  list: () => http.get<{ data: Poll[] }>('/guest/polls').then(({ data }) => data),
  vote: (id: string, optionIds: string[]) =>
    http
      .put<{ data: Poll[] }>(`/guest/polls/${encodeURIComponent(id)}/vote`, { option_ids: optionIds })
      .then(({ data }) => data),
}
