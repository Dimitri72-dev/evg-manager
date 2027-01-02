import type { RouteRecordRaw } from 'vue-router'

/** Espace participant, ouvert par un lien prive : /i#jeton, puis /i lors des visites suivantes. */
export const guestRoutes: RouteRecordRaw[] = [
  { path: '/i', name: 'guest', component: () => import('./views/GuestView.vue') },
  { path: '/desinscription', name: 'unsubscribe', component: () => import('./views/UnsubscribeView.vue') },
]
