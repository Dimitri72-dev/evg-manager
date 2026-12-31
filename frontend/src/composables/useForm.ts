import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { ApiError } from '@/services/http'

/**
 * Etat commun des formulaires : envoi en cours, erreurs par champ, erreur generale.
 *
 * Les controles de validite sont faits par l'API, seule source des regles.
 */
export function useForm() {
  const { t } = useI18n()
  const pending = ref(false)
  const errors = ref<Record<string, string>>({})
  const failure = ref('')

  /** Execute l'envoi ; renvoie false si l'API l'a refuse. */
  async function submit(action: () => Promise<void>): Promise<boolean> {
    if (pending.value) {
      return false
    }
    pending.value = true
    errors.value = {}
    failure.value = ''
    try {
      await action()
      return true
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error
      }
      if (error.status === 422) {
        errors.value = Object.fromEntries(
          Object.entries(error.errors).map(([field, messages]) => [field, messages[0] ?? '']),
        )
      } else if (error.status === 0) {
        failure.value = t('common.offline')
      } else {
        // 409 et 429 portent un message redige pour l'utilisateur.
        failure.value = [409, 429].includes(error.status) ? error.message : t('common.error')
      }
      return false
    } finally {
      pending.value = false
    }
  }

  return { pending, errors, failure, submit }
}
