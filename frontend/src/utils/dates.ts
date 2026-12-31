/**
 * Convertit un instant UTC en valeur de champ "datetime-local", dans le fuseau donne.
 *
 * @param iso instant UTC, ou null
 * @param timeZone fuseau de l'evenement
 */
export function toLocalInput(iso: string | null, timeZone: string): string {
  if (!iso) {
    return ''
  }
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(new Date(iso))
  const get = (type: Intl.DateTimeFormatPartTypes) => parts.find((part) => part.type === type)?.value ?? ''

  return `${get('year')}-${get('month')}-${get('day')}T${get('hour')}:${get('minute')}`
}

/**
 * Presente une periode en francais, dans le fuseau de l'evenement.
 *
 * @returns par exemple "sam. 12 juin 2027, 09:00 – 23:00"
 */
export function formatPeriod(startsAt: string, endsAt: string | null, timeZone: string): string {
  const format = new Intl.DateTimeFormat('fr-FR', {
    timeZone,
    weekday: 'short',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })

  return endsAt ? format.formatRange(new Date(startsAt), new Date(endsAt)) : format.format(new Date(startsAt))
}

/** Presente un jour en francais, dans le fuseau de l'utilisateur, par exemple "12 juin 2027". */
export function formatDay(iso: string): string {
  return new Date(iso).toLocaleDateString('fr-FR', { dateStyle: 'long' })
}

/** Presente une heure dans le fuseau de l'evenement, par exemple "09:00". */
export function formatTime(iso: string, timeZone: string): string {
  return new Date(iso).toLocaleTimeString('fr-FR', { timeZone, hour: '2-digit', minute: '2-digit' })
}

/** Presente une date sans heure (AAAA-MM-JJ), identique dans tous les fuseaux. */
export function formatCalendarDay(date: string): string {
  return new Date(date).toLocaleDateString('fr-FR', { dateStyle: 'long', timeZone: 'UTC' })
}

/** Presente une date sans heure avec son jour, par exemple "samedi 12 juin 2027". */
export function formatCalendarWeekday(date: string): string {
  return new Date(date).toLocaleDateString('fr-FR', { dateStyle: 'full', timeZone: 'UTC' })
}

/** Date du jour chez l'utilisateur, au format AAAA-MM-JJ. */
export function today(): string {
  return toLocalInput(new Date().toISOString(), Intl.DateTimeFormat().resolvedOptions().timeZone).slice(0, 10)
}
