import { http } from '@/services/http'

export type GuestStatus = 'invited' | 'pending' | 'confirmed' | 'declined'

/** Espace d'un participant. Les champs absents ne lui sont pas destines. */
export interface GuestSpace {
  participant: {
    display_name: string
    email: string | null
    phone: string | null
    status: GuestStatus
    guest_notes: string | null
  }
  event: {
    name: string
    starts_at: string | null
    ends_at: string | null
    timezone: string
    location?: string | null
    description?: string | null
    practical_info?: string | null
  }
}

/** Etape du programme visible du participant ; les dates sont en UTC. */
export interface GuestStep {
  id: string
  label: string
  starts_at: string
  ends_at: string | null
  travel_minutes: number | null
  place: string | null
  notes: string | null
  description: string | null
  website: string | null
}

const unwrap = ({ data }: { data: GuestSpace }): GuestSpace => data

/** Appels API de l'espace participant ; l'identite vient du cookie, jamais de l'URL. */
export const guestApi = {
  open: (token: string) => http.post<{ data: GuestSpace }>('/guest/session', { token }).then(unwrap),
  get: () => http.get<{ data: GuestSpace }>('/guest/session').then(unwrap),
  program: () => http.get<{ data: GuestStep[] }>('/guest/planning').then(({ data }) => data),
  leave: () => http.delete<void>('/guest/session'),
  answer: (status: Exclude<GuestStatus, 'invited'>) =>
    http.put<{ data: GuestSpace }>('/guest/rsvp', { status }).then(unwrap),
  update: (input: Pick<GuestSpace['participant'], 'email' | 'phone' | 'guest_notes'>) =>
    http.patch<{ data: GuestSpace }>('/guest/me', input).then(unwrap),
}
