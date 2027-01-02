import type { ParticipantStatus } from '@/modules/participant/api'
import { downloadUrl, http } from '@/services/http'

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
  /** Type du justificatif, null s'il n'y en a pas. */
  receipt: 'jpg' | 'pdf' | null
  split_mode: SplitMode
  shares: Share[]
}

/** Depense a enregistrer. */
export type ExpenseInput = Omit<Expense, 'id' | 'shares' | 'receipt'> & { participant_ids?: string[]; shares?: Share[] }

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

/** Budget compare aux depenses, en centimes. */
export interface Budget {
  planned_cents: number
  spent_cents: number
  payers: number
  per_person_cents: number | null
  categories: { category: ExpenseCategory; planned_cents: number; spent_cents: number }[]
}

/** Cotisation d'un participant, en centimes. */
export interface Contributor {
  id: string
  display_name: string
  status: ParticipantStatus
  is_honoree: boolean
  is_treasurer: boolean
  due_cents: number
  paid_cents: number
  remaining_cents: number
}

/** Cotisations attendues et versees. */
export interface Contributions {
  closed_at: string | null
  due_cents: number
  paid_cents: number
  participants: Contributor[]
}

const path = (eventId: string, rest: string): string => `/events/${encodeURIComponent(eventId)}/${rest}`
const expense = (eventId: string, id: string): string => path(eventId, `expenses/${encodeURIComponent(id)}`)

/** Appels API des finances. */
export const financeApi = {
  expenses: (eventId: string) =>
    http.get<{ data: Expense[] }>(path(eventId, 'expenses')).then(({ data }) => data),
  createExpense: (eventId: string, input: ExpenseInput) =>
    http.post<{ data: { id: string } }>(path(eventId, 'expenses'), input).then(({ data }) => data.id),
  updateExpense: (eventId: string, id: string, input: ExpenseInput) => http.put<void>(expense(eventId, id), input),
  removeExpense: (eventId: string, id: string) => http.delete<void>(expense(eventId, id)),
  receiptUrl: (eventId: string, id: string): string => downloadUrl(`${expense(eventId, id)}/receipt`),
  saveReceipt: (eventId: string, id: string, file: Blob) => {
    const form = new FormData()
    form.append('receipt', file, 'justificatif')
    return http.post<void>(`${expense(eventId, id)}/receipt`, form)
  },
  removeReceipt: (eventId: string, id: string) => http.delete<void>(`${expense(eventId, id)}/receipt`),
  accounts: (eventId: string) =>
    http.get<{ data: Accounts }>(path(eventId, 'settlement')).then(({ data }) => data),
  budget: (eventId: string) => http.get<{ data: Budget }>(path(eventId, 'budget')).then(({ data }) => data),
  saveBudget: (eventId: string, lines: { category: ExpenseCategory; amount_cents: number }[]) =>
    http.put<void>(path(eventId, 'budget'), { lines }),
  contributions: (eventId: string) =>
    http.get<{ data: Contributions }>(path(eventId, 'contributions')).then(({ data }) => data),
  saveDues: (eventId: string, dues: Share[]) => http.put<void>(path(eventId, 'contributions'), { dues }),
  recordContribution: (eventId: string, share: Share, paidOn: string) =>
    http.post<void>(path(eventId, 'contributions'), { ...share, paid_on: paidOn }),
  recordTransfer: (eventId: string, payment: Payment, paidOn: string) =>
    http.post<void>(path(eventId, 'transfers'), { ...payment, paid_on: paidOn }),
  removeTransfer: (eventId: string, id: string) =>
    http.delete<void>(path(eventId, `transfers/${encodeURIComponent(id)}`)),
  setTreasurer: (eventId: string, participantId: string) =>
    http.put<void>(path(eventId, 'accounts/treasurer'), { participant_id: participantId }),
  close: (eventId: string) => http.post<void>(path(eventId, 'accounts/close')),
  reopen: (eventId: string) => http.post<void>(path(eventId, 'accounts/reopen')),
}
