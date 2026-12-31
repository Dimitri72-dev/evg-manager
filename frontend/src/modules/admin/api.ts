import type { Page } from '@/composables/usePagedList'
import { http } from '@/services/http'

/** Compte, vu par un administrateur. */
export interface Account {
  id: string
  name: string
  email: string
  is_admin: boolean
  is_verified: boolean
  is_disabled: boolean
  created_at: string
}

/** Appels API de l'administration. */
export const adminApi = {
  list: (search: string, page: number) =>
    http.get<Page<Account>>(`/admin/users?${new URLSearchParams({ search, page: String(page) })}`),
  setDisabled: (id: string, disabled: boolean) =>
    http.patch<{ data: Account }>(`/admin/users/${encodeURIComponent(id)}`, { disabled }).then(({ data }) => data),
}
