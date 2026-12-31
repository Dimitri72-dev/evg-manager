/**
 * Convertit une saisie en euros en centimes entiers, sans calcul sur des nombres a virgule.
 *
 * @returns null si la saisie est vide, undefined si elle est invalide
 */
export function parseEuros(input: string): number | null | undefined {
  const text = input.replace(/[\s\u202f\u00a0€]/g, '')
  if (!text) {
    return null
  }
  const match = /^(\d{1,7})(?:[.,](\d{1,2}))?$/.exec(text)

  return match ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0')) : undefined
}

/** Presente des centimes dans un champ de saisie, par exemple "25,50". */
export function toEurosInput(cents: number | null): string {
  if (cents === null) {
    return ''
  }
  const rest = cents % 100

  return `${Math.floor(cents / 100)}${rest ? `,${String(rest).padStart(2, '0')}` : ''}`
}

/** Presente un montant, par exemple "25,50 €". */
export function formatCents(cents: number, currency: string): string {
  return new Intl.NumberFormat('fr-FR', { style: 'currency', currency }).format(cents / 100)
}
