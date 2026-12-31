import { http } from '@/services/http'

/** Disponibilites possibles, dans l'ordre d'affichage. */
export const ANSWERS = ['yes', 'maybe', 'no'] as const
export type Answer = (typeof ANSWERS)[number]

/** Date candidate, en jours (AAAA-MM-JJ), vue par un participant. */
export interface DateOption {
  id: string
  starts_on: string
  ends_on: string
  my_answer: Answer | null
}

/** Date candidate et ses reponses, vue par un organisateur. */
export interface DateSummary extends DateOption {
  names: Record<Answer, string[]>
  honoree_answer: Answer | null
  /** Plusieurs dates peuvent etre les meilleures, a egalite. */
  is_best: boolean
}

/** Synthese des disponibilites. */
export interface Availability {
  is_date_set: boolean
  options: DateSummary[]
  /** Participants attendus qui n'ont repondu a aucune date. */
  awaiting: string[]
}

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/date-options`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`

/** Appels API des disponibilites, cote organisateurs. */
export const availabilityApi = {
  get: (eventId: string) => http.get<{ data: Availability }>(base(eventId)).then(({ data }) => data),
  add: (eventId: string, startsOn: string, endsOn: string | null) =>
    http.post<void>(base(eventId), { starts_on: startsOn, ends_on: endsOn }),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
  answer: (eventId: string, id: string, answer: Answer) => http.put<void>(`${one(eventId, id)}/answer`, { answer }),
}

/** Appels API des disponibilites, cote participant ; repondre renvoie la liste a jour. */
export const guestDateApi = {
  list: () => http.get<{ data: DateOption[] }>('/guest/date-options').then(({ data }) => data),
  answer: (id: string, answer: Answer) =>
    http
      .put<{ data: DateOption[] }>(`/guest/date-options/${encodeURIComponent(id)}/answer`, { answer })
      .then(({ data }) => data),
}
