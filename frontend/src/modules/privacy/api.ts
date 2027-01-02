import { downloadUrl, http } from '@/services/http'

/** Reglages de cette installation, affiches sur la page de confidentialite. */
export interface PrivacySettings {
  /** Null si l'hebergeur ne l'a pas renseigne. */
  controller: string | null
  contact: string | null
  /** Zero : aucune suppression automatique. */
  event_retention_days: number
  purge_notice_days: number
  audit_retention_days: number
  access_link_days: number
}

/** Appels API et adresses de telechargement des donnees personnelles. */
export const privacyApi = {
  settings: () => http.get<{ data: PrivacySettings }>('/privacy').then(({ data }) => data),
  keep: (eventId: string) =>
    http
      .put<{ data: { retained_until: string | null } }>(`/events/${encodeURIComponent(eventId)}/retention`)
      .then(({ data }) => data.retained_until),
  eventExport: (eventId: string): string => downloadUrl(`/events/${encodeURIComponent(eventId)}/export`),
  userExport: downloadUrl('/users/me/export'),
  guestExport: downloadUrl('/guest/export'),
}
