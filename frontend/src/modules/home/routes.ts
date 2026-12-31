import type { RouteRecordRaw } from 'vue-router'

/** Routes du module d'accueil. */
export const homeRoutes: RouteRecordRaw[] = [
  { path: '/', name: 'home', component: () => import('./views/HomeView.vue'), meta: { access: 'guest' } },
]
