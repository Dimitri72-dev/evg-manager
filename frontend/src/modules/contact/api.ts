import type { Visibility } from '@/components/VisibilityField.vue'
import { http } from '@/services/http'

/** Contact vu par un participant. */
export interface GuestContact {
  id: string
  name: string
  role: string | null
  phone: string | null
  email: string | null
}

/** Contact vu par un organisateur. */
export interface Contact extends GuestContact {
  visibility: Visibility
}

/** Fiche a enregistrer. */
export type ContactInput = Omit<Contact, 'id'>

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/contacts`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`

/** Appels API des contacts, cote organisateurs. */
export const contactApi = {
  list: (eventId: string) => http.get<{ data: Contact[] }>(base(eventId)).then(({ data }) => data),
  create: (eventId: string, input: ContactInput) => http.post<void>(base(eventId), input),
  update: (eventId: string, id: string, input: ContactInput) => http.put<void>(one(eventId, id), input),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
}

/** Contacts visibles du participant identifie par son cookie. */
export const guestContacts = () => http.get<{ data: GuestContact[] }>('/guest/contacts').then(({ data }) => data)
