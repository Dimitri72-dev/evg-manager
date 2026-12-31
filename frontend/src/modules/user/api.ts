import { http } from '@/services/http'

/** Compte connecte. */
export interface User {
  id: string
  name: string
  email: string
  is_admin: boolean
}

/** Extrait la ressource de l'enveloppe "data". */
const unwrap = ({ data }: { data: User }): User => data

/** Appels API des comptes. */
export const userApi = {
  me: () => http.get<{ data: User }>('/auth/me').then(unwrap),
  login: (input: { email: string; password: string; remember: boolean }) =>
    http.post<{ data: User }>('/auth/login', input).then(unwrap),
  logout: () => http.post<void>('/auth/logout'),
  register: (input: { name: string; email: string }) => http.post<{ message: string }>('/auth/register', input),
  forgotPassword: (email: string) => http.post<{ message: string }>('/auth/forgot-password', { email }),
  resetPassword: (input: { email: string; token: string; password: string }) =>
    http.post<{ data: User }>('/auth/reset-password', input).then(unwrap),
  update: (input: { name?: string; password?: string; current_password?: string }) =>
    http.patch<{ data: User }>('/users/me', input).then(unwrap),
  remove: (password: string) => http.delete<void>('/users/me', { password }),
}
