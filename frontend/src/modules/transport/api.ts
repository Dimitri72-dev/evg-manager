import type { Visibility } from '@/components/VisibilityField.vue'
import { http } from '@/services/http'

/** Trajet d'un vehicule vu par un organisateur ; la date est en UTC. */
export interface Trip {
  id: string
  label: string
  driver_id: string | null
  /** Places pour les passagers, conducteur non compris. */
  seats: number
  departs_at: string | null
  departure_address: string | null
  arrival_address: string | null
  meeting_point: string | null
  latitude: number | null
  longitude: number | null
  visibility: Visibility
  passenger_ids: string[]
}

/** Participant a transporter. */
export interface Traveller {
  id: string
  display_name: string
  status: 'invited' | 'pending' | 'confirmed' | 'declined'
}

/** Trajets et participants d'un evenement. */
export interface Trips {
  trips: Trip[]
  participants: Traveller[]
}

/** Fiche a enregistrer ; date en heure du lieu, places transmises telles que saisies et controlees par l'API. */
export type TripInput = Omit<Trip, 'id' | 'passenger_ids' | 'seats'> & { seats: string }

/** Trajet vu par un participant ; les passagers ne sont nommes qu'au conducteur. */
export interface GuestTrip {
  id: string
  label: string
  departs_at: string | null
  departure_address: string | null
  arrival_address: string | null
  meeting_point: string | null
  driver: string | null
  seats_left: number
  is_departed: boolean
  is_driver: boolean
  is_passenger: boolean
  passengers: string[] | null
}

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/trips`
const one = (eventId: string, id: string): string => `${base(eventId)}/${encodeURIComponent(id)}`
const passenger = (eventId: string, id: string, participantId: string): string =>
  `${one(eventId, id)}/passengers/${encodeURIComponent(participantId)}`

/** Appels API du transport, cote organisateurs. */
export const tripApi = {
  list: (eventId: string) => http.get<{ data: Trips }>(base(eventId)).then(({ data }) => data),
  create: (eventId: string, input: TripInput) => http.post<void>(base(eventId), input),
  update: (eventId: string, id: string, input: TripInput) => http.put<void>(one(eventId, id), input),
  remove: (eventId: string, id: string) => http.delete<void>(one(eventId, id)),
  addPassenger: (eventId: string, id: string, participantId: string) =>
    http.put<void>(passenger(eventId, id, participantId)),
  removePassenger: (eventId: string, id: string, participantId: string) =>
    http.delete<void>(passenger(eventId, id, participantId)),
}

const unwrap = ({ data }: { data: GuestTrip[] }): GuestTrip[] => data
const seat = (id: string): string => `/guest/trips/${encodeURIComponent(id)}/seat`

/** Appels API du transport, cote participant ; chaque ecriture renvoie la liste a jour. */
export const guestTripApi = {
  list: () => http.get<{ data: GuestTrip[] }>('/guest/trips').then(unwrap),
  join: (id: string) => http.put<{ data: GuestTrip[] }>(seat(id)).then(unwrap),
  leave: (id: string) => http.delete<{ data: GuestTrip[] }>(seat(id)).then(unwrap),
}
