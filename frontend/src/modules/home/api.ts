import { http } from '@/services/http'

/** Etat du serveur renvoye par l'API. */
export interface Health {
  status: 'ok' | 'error'
  database: 'ok' | 'error'
}

/** Interroge l'etat du serveur ; rejette une ApiError s'il est indisponible. */
export async function fetchHealth(): Promise<Health> {
  const { data } = await http.get<{ data: Health }>('/health')
  return data
}
