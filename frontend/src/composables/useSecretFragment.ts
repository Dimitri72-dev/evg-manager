import { watch } from 'vue'
import { useRoute } from 'vue-router'

/**
 * Lit le secret place apres le # d'un lien, puis le retire de la barre d'adresse et de l'historique.
 *
 * Si un autre lien est ouvert dans le meme onglet, la page est rechargee pour le prendre en compte.
 */
export function useSecretFragment(): string {
  const route = useRoute()
  const fragment = route.hash.slice(1)
  window.history.replaceState(window.history.state, '', window.location.pathname)

  watch(
    () => route.hash,
    (hash) => {
      if (hash) {
        window.location.reload()
      }
    },
  )

  return fragment
}
