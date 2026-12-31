import { http } from '@/services/http'

/** Lien de groupe ; son adresse n'est connue qu'a la creation. */
export interface JoinLink {
  id: string
  created_at: string
  expires_at: string
  uses_count: number
}

/** Demande de participation a valider. */
export interface JoinRequest {
  id: string
  display_name: string
  email: string
  created_at: string
  /** Nom du participant qui a deja cette adresse. */
  existing_name: string | null
}

const base = (eventId: string, kind: 'links' | 'requests', id = ''): string =>
  `/events/${encodeURIComponent(eventId)}/join-${kind}${id && `/${encodeURIComponent(id)}`}`

/** Appels API du lien de groupe, cote organisateurs. */
export const joinApi = {
  links: (eventId: string) => http.get<{ data: JoinLink[] }>(base(eventId, 'links')).then(({ data }) => data),
  createLink: (eventId: string) => http.post<{ data: JoinLink; url: string }>(base(eventId, 'links')),
  revokeLink: (eventId: string, id: string) => http.delete<void>(base(eventId, 'links', id)),
  requests: (eventId: string) =>
    http.get<{ data: JoinRequest[] }>(base(eventId, 'requests')).then(({ data }) => data),
  approve: (eventId: string, id: string) => http.post<void>(`${base(eventId, 'requests', id)}/approve`),
  reject: (eventId: string, id: string) => http.delete<void>(base(eventId, 'requests', id)),
}

/** Appels API du visiteur, identifie par le seul jeton du lien. */
export const publicJoinApi = {
  preview: (token: string) =>
    http.post<{ data: { event_name: string } }>('/join/preview', { token }).then(({ data }) => data.event_name),
  request: (token: string, name: string, email: string) =>
    http.post<void>('/join', { token, display_name: name, email }),
}
