import type { Visibility } from '@/components/VisibilityField.vue'
import { http } from '@/services/http'

/** Chambre et ses occupants. */
export interface Room {
  id: string
  name: string
  beds: number
  participant_ids: string[]
}

/** Logement vu par un organisateur ; montant en centimes, dates en UTC. */
export interface Accommodation {
  id: string
  name: string
  address: string | null
  description: string | null
  price_cents: number | null
  check_in_at: string | null
  check_out_at: string | null
  capacity: number | null
  owner_contact: string | null
  booking_notes: string | null
  access_info: string | null
  latitude: number | null
  longitude: number | null
  visibility: Visibility
  rooms: Room[]
}

/** Participant a loger. */
export interface Sleeper {
  id: string
  display_name: string
  status: 'invited' | 'pending' | 'confirmed' | 'declined'
}

/** Logements et participants d'un evenement. */
export interface Lodgings {
  accommodations: Accommodation[]
  participants: Sleeper[]
}

/** Fiche a enregistrer ; dates en heure du lieu, couchages transmis tels que saisis et controles par l'API. */
export type AccommodationInput = Omit<Accommodation, 'id' | 'rooms' | 'capacity'> & { capacity: string | null }

/** Chambre complete a enregistrer. */
export interface RoomInput {
  name: string
  beds: string
  participant_ids: string[]
}

/** Logement vu par un participant ; l'acces est null tant qu'il n'a pas confirme. */
export interface GuestAccommodation {
  id: string
  name: string
  address: string | null
  description: string | null
  check_in_at: string | null
  check_out_at: string | null
  access_info: string | null
  room: string | null
}

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/accommodations`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`
const room = (eventId: string, id: string, roomId: string): string =>
  `${one(eventId, id)}/rooms/${encodeURIComponent(roomId)}`

/** Appels API de l'hebergement, cote organisateurs. */
export const accommodationApi = {
  list: (eventId: string) => http.get<{ data: Lodgings }>(base(eventId)).then(({ data }) => data),
  create: (eventId: string, input: AccommodationInput) => http.post<void>(base(eventId), input),
  update: (eventId: string, id: string, input: AccommodationInput) => http.put<void>(one(eventId, id), input),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
  addRoom: (eventId: string, id: string, input: RoomInput) => http.post<void>(`${one(eventId, id)}/rooms`, input),
  updateRoom: (eventId: string, id: string, roomId: string, input: RoomInput) =>
    http.put<void>(room(eventId, id, roomId), input),
  removeRoom: (eventId: string, id: string, roomId: string) => http.delete<void>(room(eventId, id, roomId)),
}

/** Logements visibles du participant identifie par son cookie. */
export const guestAccommodations = () =>
  http.get<{ data: GuestAccommodation[] }>('/guest/accommodations').then(({ data }) => data)
