import type { RouteRecordRaw } from 'vue-router'

/** Route de la carte, cote organisateurs. */
export const mapRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/carte',
    name: 'map',
    component: () => import('./views/MapView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
