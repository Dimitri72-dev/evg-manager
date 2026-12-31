import { ref, shallowRef } from 'vue'
import { ApiError } from '@/services/http'

/**
 * Charge une donnee et suit son etat ; "missing" correspond a une reponse 404.
 *
 * @param loader fonction de chargement, executee immediatement
 */
export function useAsync<T>(loader: () => Promise<T>) {
  const data = shallowRef<T | null>(null)
  const state = ref<'loading' | 'ready' | 'missing' | 'failed'>('loading')

  /** Lance ou relance le chargement. */
  async function load(): Promise<void> {
    state.value = 'loading'
    try {
      data.value = await loader()
      state.value = 'ready'
    } catch (error) {
      if (!(error instanceof ApiError)) {
        throw error
      }
      state.value = error.status === 404 ? 'missing' : 'failed'
    }
  }

  void load()

  return { data, state, load }
}
