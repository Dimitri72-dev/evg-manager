import { downloadUrl, http } from '@/services/http'

export type PhotoSize = 'full' | 'thumb'

/** Photo vue par un participant. */
export interface Photo {
  id: string
  width: number
  height: number
  can_edit: boolean
}

/** Photo vue par un organisateur. */
export interface EventPhoto extends Photo {
  /** Null si la fiche de l'auteur a ete supprimee. */
  author: string | null
  show_honoree: boolean
}

const base = (eventId: string): string => `/events/${encodeURIComponent(eventId)}/gallery`

/** Prepare l'envoi d'une photo. */
function form(photo: Blob, showHonoree: boolean): FormData {
  const data = new FormData()
  data.append('photo', photo, 'photo.jpg')
  data.append('show_honoree', showHonoree ? '1' : '0')
  return data
}

/** Appels API de la galerie, cote organisateurs. */
export const galleryApi = {
  list: (eventId: string) => http.get<{ data: EventPhoto[] }>(base(eventId)).then(({ data }) => data),
  url: (eventId: string, id: string, size: PhotoSize): string => downloadUrl(`${base(eventId)}/${id}/${size}`),
  add: (eventId: string, photo: Blob, showHonoree: boolean) => http.post<void>(base(eventId), form(photo, showHonoree)),
  show: (eventId: string, id: string, showHonoree: boolean) =>
    http.put<void>(`${base(eventId)}/${id}`, { show_honoree: showHonoree }),
  showAll: (eventId: string) => http.put<void>(`${base(eventId)}/visibility`, { show_honoree: true }),
  remove: (eventId: string, id: string) => http.delete<void>(`${base(eventId)}/${id}`),
}

/** Appels API de la galerie, cote participant. */
export const guestGalleryApi = {
  list: () => http.get<{ data: Photo[]; meta: { can_upload: boolean } }>('/guest/gallery'),
  url: (id: string, size: PhotoSize): string => downloadUrl(`/guest/gallery/${id}/${size}`),
  add: (photo: Blob, showHonoree: boolean) => http.post<void>('/guest/gallery', form(photo, showHonoree)),
  remove: (id: string) => http.delete<void>(`/guest/gallery/${id}`),
}
