import type { Visibility } from '@/components/VisibilityField.vue'
import { http } from '@/services/http'
import type { Coordinates } from '@/utils/map'

/** Lieu repere sur la carte. */
export interface MapPoint extends Coordinates {
  id: string
  kind: 'activity' | 'step' | 'accommodation' | 'trip'
  label: string
  place: string | null
  /** Absente de l'espace participant. */
  visibility?: Visibility
}

/** Lieux d'un evenement, pour ses organisateurs. */
export const eventMap = (eventId: string) =>
  http.get<{ data: MapPoint[] }>(`/events/${encodeURIComponent(eventId)}/map`).then(({ data }) => data)

/** Lieux visibles du participant identifie par son cookie. */
export const guestMap = () => http.get<{ data: MapPoint[] }>('/guest/map').then(({ data }) => data)
