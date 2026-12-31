import type { RouteRecordRaw } from 'vue-router'

/** Routes de l'administration de la plateforme. */
export const adminRoutes: RouteRecordRaw[] = [
  { path: '/administration', name: 'admin', component: () => import('./views/AccountsView.vue'), meta: { access: 'admin' } },
]
