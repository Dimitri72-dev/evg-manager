/** Repere d'un lieu. */
export interface Coordinates {
  latitude: number
  longitude: number
}

/** Serveur d'images de carte ; une valeur vide designe celui d'OpenStreetMap. */
export const TILE_URL: string =
  (import.meta.env.VITE_MAP_TILE_URL as string | undefined) || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'

/** Mention exigee par un autre fournisseur, en plus de celle d'OpenStreetMap. */
export const TILE_CREDIT: string = (import.meta.env.VITE_MAP_CREDIT as string | undefined) ?? ''

/** Nom du serveur qui recevra l'adresse IP du visiteur. */
export const TILE_HOST: string = new URL(TILE_URL).host

/**
 * Lit des coordonnees saisies ou collees, par exemple "45.8992, 6.1294".
 *
 * @returns null si la saisie est vide, undefined si elle est invalide
 */
export function parseCoordinates(input: string): Coordinates | null | undefined {
  const text = input.trim()
  if (!text) {
    return null
  }
  const match = /^(-?\d{1,2}(?:\.\d+)?)(?:\s*[,;]\s*|\s+)(-?\d{1,3}(?:\.\d+)?)$/.exec(text)
  const latitude = Number(match?.[1])
  const longitude = Number(match?.[2])

  return match && Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180 ? { latitude, longitude } : undefined
}

/** Presente des coordonnees dans un champ de saisie. */
export function toCoordinatesInput(place?: { latitude: number | null; longitude: number | null }): string {
  return place && place.latitude !== null && place.longitude !== null ? `${place.latitude}, ${place.longitude}` : ''
}

/** Adresse du lieu sur le site d'OpenStreetMap. */
export function osmLink({ latitude, longitude }: Coordinates): string {
  return `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=17/${latitude}/${longitude}`
}
