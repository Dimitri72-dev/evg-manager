import { downloadUrl, http } from '@/services/http'

export type GuestStatus = 'invited' | 'pending' | 'confirmed' | 'declined'

/** Espace d'un participant. Les champs absents ne lui sont pas destines. */
export interface GuestSpace {
  participant: {
    display_name: string
    email: string | null
    phone: string | null
    status: GuestStatus
    guest_notes: string | null
    /** Absent si aucun rappel ne peut lui etre envoye. */
    accepts_reminders?: boolean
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

/** Comptes du participant, en centimes ; un solde negatif signifie qu'il doit de l'argent. */
export interface GuestFinances {
  currency: string
  is_closed: boolean
  paid_cents: number
  share_cents: number
  sent_cents: number
  received_cents: number
  balance_cents: number
  /** Le tresorier n'est nomme que s'il reste quelque chose a lui verser. */
  contribution: { due_cents: number; paid_cents: number; remaining_cents: number; treasurer: string | null }
  expenses: { label: string; spent_on: string; share_cents: number }[]
  /** Vide jusqu'a la cloture des comptes. */
  payments: { direction: 'send' | 'receive'; name: string; amount_cents: number }[]
}

const unwrap = ({ data }: { data: GuestSpace }): GuestSpace => data

/** Appels API de l'espace participant ; l'identite vient du cookie, jamais de l'URL. */
export const guestApi = {
  open: (token: string) => http.post<{ data: GuestSpace }>('/guest/session', { token }).then(unwrap),
  get: () => http.get<{ data: GuestSpace }>('/guest/session').then(unwrap),
  program: () => http.get<{ data: GuestStep[] }>('/guest/planning').then(({ data }) => data),
  programUrl: (format: 'ics' | 'pdf'): string => downloadUrl(`/guest/planning/export?format=${format}`),
  finances: () => http.get<{ data: GuestFinances }>('/guest/finances').then(({ data }) => data),
  leave: () => http.delete<void>('/guest/session'),
  answer: (status: Exclude<GuestStatus, 'invited'>) =>
    http.put<{ data: GuestSpace }>('/guest/rsvp', { status }).then(unwrap),
  update: (input: Pick<GuestSpace['participant'], 'email' | 'phone' | 'guest_notes' | 'accepts_reminders'>) =>
    http.patch<{ data: GuestSpace }>('/guest/me', input).then(unwrap),
  /** Seul appel sans cookie : le jeton vient de l'email. */
  unsubscribe: (token: string) => http.post<void>(`/reminders/unsubscribe/${encodeURIComponent(token)}`),
}
