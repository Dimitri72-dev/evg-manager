import type { RouteRecordRaw } from 'vue-router'

/** Page de confidentialite, ouverte a tous. */
export const privacyRoutes: RouteRecordRaw[] = [
  { path: '/confidentialite', name: 'privacy', component: () => import('./views/PrivacyView.vue') },
]
