import type { RouteRecordRaw } from 'vue-router'

/** Routes du transport, cote organisateurs. */
export const transportRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/transport',
    name: 'trips',
    component: () => import('./views/TripListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/transport/nouveau',
    name: 'trip-new',
    component: () => import('./views/TripEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/transport/:id',
    name: 'trip',
    component: () => import('./views/TripEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
