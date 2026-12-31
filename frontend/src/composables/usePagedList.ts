import { computed, ref, shallowRef } from 'vue'
import { useAsync } from './useAsync'
import { useForm } from './useForm'

/** Page de resultats renvoyee par l'API. */
export interface Page<T> {
  data: T[]
  meta: { current_page: number; last_page: number }
}

/**
 * Liste chargee page par page, avec un bouton "afficher la suite".
 *
 * @param fetchPage charge la page demandee
 */
export function usePagedList<T>(fetchPage: (page: number) => Promise<Page<T>>) {
  const items = shallowRef<T[]>([])
  const page = ref(1)
  const lastPage = ref(1)
  const { pending, failure, submit } = useForm()

  /** Charge une page ; la premiere remplace la liste, les suivantes la completent. */
  async function loadPage(number: number): Promise<void> {
    const { data, meta } = await fetchPage(number)
    items.value = number === 1 ? data : [...items.value, ...data]
    page.value = meta.current_page
    lastPage.value = meta.last_page
  }

  const { state, load } = useAsync(() => loadPage(1))

  return {
    items,
    state,
    load,
    /** Recharge la premiere page sans masquer la liste ni les formulaires affiches. */
    refresh: () => submit(() => loadPage(1)),
    hasMore: computed(() => page.value < lastPage.value),
    loadMore: () => submit(() => loadPage(page.value + 1)),
    pending,
    failure,
  }
}
