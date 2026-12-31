import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { i18n } from '@/i18n'
import { ApiError } from '@/services/http'
import { useForm } from './useForm'

/** Execute le composable dans un composant minimal. */
function setup() {
  let form!: ReturnType<typeof useForm>
  mount({ setup: () => ((form = useForm()), () => null) }, { global: { plugins: [i18n] } })
  return form
}

describe('useForm', () => {
  it('repartit les erreurs de validation par champ, puis les efface', async () => {
    const form = setup()

    expect(await form.submit(() => Promise.reject(new ApiError(422, '', { email: ['Requis', 'Autre'] })))).toBe(false)
    expect(form.errors.value).toEqual({ email: 'Requis' })

    expect(await form.submit(() => Promise.resolve())).toBe(true)
    expect(form.errors.value).toEqual({})
    expect(form.pending.value).toBe(false)
  })

  it.each([
    [0, 'Le serveur ne répond pas. Vérifiez votre connexion.'],
    [409, 'Patientez'],
    [429, 'Patientez'],
    [500, 'Une erreur est survenue. Réessayez.'],
  ])('affiche un message adapte au code %i', async (status, expected) => {
    const form = setup()
    await form.submit(() => Promise.reject(new ApiError(status, 'Patientez')))

    expect(form.failure.value).toBe(expected)
  })

  it('ignore un double envoi', async () => {
    const form = setup()
    const first = form.submit(() => new Promise((resolve) => setTimeout(resolve, 5)))

    expect(await form.submit(() => Promise.resolve())).toBe(false)
    expect(await first).toBe(true)
  })
})
