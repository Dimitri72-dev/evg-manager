import { createRouter, createWebHistory, type RouterHistory } from 'vue-router'
import { accommodationRoutes } from '@/modules/accommodation/routes'
import { activityRoutes } from '@/modules/activity/routes'
import { adminRoutes } from '@/modules/admin/routes'
import { availabilityRoutes } from '@/modules/availability/routes'
import { contactRoutes } from '@/modules/contact/routes'
import { eventRoutes } from '@/modules/event/routes'
import { financeRoutes } from '@/modules/finance/routes'
import { galleryRoutes } from '@/modules/gallery/routes'
import { guestRoutes } from '@/modules/guest/routes'
import { homeRoutes } from '@/modules/home/routes'
import { participantRoutes } from '@/modules/participant/routes'
import { mapRoutes } from '@/modules/map/routes'
import { planningRoutes } from '@/modules/planning/routes'
import { pollRoutes } from '@/modules/poll/routes'
import { privacyRoutes } from '@/modules/privacy/routes'
import { taskRoutes } from '@/modules/task/routes'
import { transportRoutes } from '@/modules/transport/routes'
import { userRoutes } from '@/modules/user/routes'
import { setUnauthorizedHandler } from '@/services/http'
import { useSessionStore } from '@/stores/session'

declare module 'vue-router' {
  interface RouteMeta {
    /** "user" : connexion requise ; "admin" : administrateur ; "guest" : reserve aux visiteurs non connectes. */
    access?: 'user' | 'admin' | 'guest'
  }
}

/** Cree le routeur ; chaque module fournit ses propres routes. */
export function createAppRouter(history: RouterHistory = createWebHistory()) {
  const router = createRouter({
    history,
    routes: [...homeRoutes, ...userRoutes, ...contactRoutes, ...eventRoutes, ...availabilityRoutes, ...participantRoutes, ...activityRoutes, ...mapRoutes, ...planningRoutes, ...financeRoutes, ...taskRoutes, ...pollRoutes, ...accommodationRoutes, ...transportRoutes, ...adminRoutes, ...galleryRoutes, ...guestRoutes, ...privacyRoutes, { path: '/:pathMatch(.*)*', redirect: '/' }],
  })

  // Simple confort d'affichage : l'API controle elle-meme chaque acces.
  router.beforeEach(async (to) => {
    // Page ouverte a tous (espace participant...) : inutile d'interroger la session.
    if (!to.meta.access) {
      return true
    }
    const session = useSessionStore()
    await session.ensureLoaded()

    if ((to.meta.access === 'user' || to.meta.access === 'admin') && !session.user) {
      return { name: 'login', query: { redirect: to.fullPath } }
    }
    if (to.meta.access === 'admin' && !session.user?.is_admin) {
      return { name: 'events' }
    }
    if (to.meta.access === 'guest' && session.user) {
      return { name: 'events' }
    }
    return true
  })

  // Session expiree en cours d'utilisation : retour a la connexion, puis a la page en cours.
  setUnauthorizedHandler(() => {
    const session = useSessionStore()
    if (session.user) {
      session.setUser(null)
      void router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
    }
  })

  return router
}
