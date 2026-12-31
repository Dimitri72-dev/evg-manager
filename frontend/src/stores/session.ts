import { defineStore } from 'pinia'
import { ref } from 'vue'
import { userApi, type User } from '@/modules/user/api'
import { ApiError } from '@/services/http'

/** Utilisateur connecte, partage par toute l'application. */
export const useSessionStore = defineStore('session', () => {
  const user = ref<User | null>(null)
  let loading: Promise<void> | null = null

  /** Interroge le serveur ; un visiteur non connecte n'est pas une erreur. */
  async function fetchUser(): Promise<void> {
    try {
      user.value = await userApi.me()
    } catch (error) {
      if (!(error instanceof ApiError) || error.status !== 401) {
        // Panne passagere : la prochaine navigation reessaiera.
        loading = null
      }
      user.value = null
    }
  }

  /** Charge la session une seule fois, au premier besoin. */
  function ensureLoaded(): Promise<void> {
    loading ??= fetchUser()
    return loading
  }

  /** Enregistre le compte connecte, ou null apres une deconnexion. */
  function setUser(value: User | null): void {
    user.value = value
    loading = Promise.resolve()
  }

  return { user, ensureLoaded, setUser }
})
