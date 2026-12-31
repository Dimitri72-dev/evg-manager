import type { ParticipantStatus } from '@/modules/participant/api'
import { http } from '@/services/http'

/** Categories de depenses, dans l'ordre d'affichage. */
export const EXPENSE_CATEGORIES = [
  'accommodation',
  'activities',
  'restaurants',
  'drinks',
  'transport',
  'groceries',
  'gifts',
  'other',
] as const
export type ExpenseCategory = (typeof EXPENSE_CATEGORIES)[number]

/** Modes de repartition, dans l'ordre d'affichage. */
export const SPLIT_MODES = ['all', 'selected', 'custom'] as const
export type SplitMode = (typeof SPLIT_MODES)[number]

/** Part d'un participant, en centimes. */
export interface Share {
  participant_id: string
  amount_cents: number
}

/** Depense ; les parts sont celles en vigueur, calculees par l'API. */
export interface Expense {
  id: string
  label: string
  category: ExpenseCategory
  amount_cents: number
  spent_on: string
  paid_by_id: string
  description: string | null
  split_mode: SplitMode
  shares: Share[]
}

/** Depense a enregistrer. */
export type ExpenseInput = Omit<Expense, 'id' | 'shares'> & { participant_ids?: string[]; shares?: Share[] }

/** Versement propose ou declare, en centimes. */
export interface Payment {
  from_participant_id: string
  to_participant_id: string
  amount_cents: number
}

/** Situation d'un participant ; un solde positif signifie qu'on lui doit de l'argent. */
export interface AccountHolder {
  id: string
  display_name: string
  status: ParticipantStatus
  is_honoree: boolean
  paid_cents: number
  share_cents: number
  sent_cents: number
  received_cents: number
  balance_cents: number
}

/** Comptes de l'evenement, entierement calcules par l'API. */
export interface Accounts {
  closed_at: string | null
  treasurer_id: string | null
  spent_cents: number
  participants: AccountHolder[]
  payments: Payment[]
  is_optimal: boolean
  transfers: (Payment & { id: string; kind: 'contribution' | 'reimbursement'; paid_on: string; note: string | null })[]
}

const path = (eventId: string, rest: string): string => `/events/${encodeURIComponent(eventId)}/${rest}`
const expense = (eventId: string, id: string): string => path(eventId, `expenses/${encodeURIComponent(id)}`)

/** Appels API des finances. */
export const financeApi = {
  expenses: (eventId: string) =>
    http.get<{ data: Expense[] }>(path(eventId, 'expenses')).then(({ data }) => data),
  createExpense: (eventId: string, input: ExpenseInput) => http.post<void>(path(eventId, 'expenses'), input),
  updateExpense: (eventId: string, id: string, input: ExpenseInput) => http.put<void>(expense(eventId, id), input),
  removeExpense: (eventId: string, id: string) => http.delete<void>(expense(eventId, id)),
  accounts: (eventId: string) =>
    http.get<{ data: Accounts }>(path(eventId, 'settlement')).then(({ data }) => data),
  recordTransfer: (eventId: string, payment: Payment, paidOn: string) =>
    http.post<void>(path(eventId, 'transfers'), { ...payment, paid_on: paidOn }),
  removeTransfer: (eventId: string, id: string) =>
    http.delete<void>(path(eventId, `transfers/${encodeURIComponent(id)}`)),
  setTreasurer: (eventId: string, participantId: string) =>
    http.put<void>(path(eventId, 'accounts/treasurer'), { participant_id: participantId }),
  close: (eventId: string) => http.post<void>(path(eventId, 'accounts/close')),
  reopen: (eventId: string) => http.post<void>(path(eventId, 'accounts/reopen')),
}
