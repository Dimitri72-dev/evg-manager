import type { RouteRecordRaw } from 'vue-router'

/** Route des disponibilites, cote organisateurs. */
export const availabilityRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/disponibilites',
    name: 'availability',
    component: () => import('./views/AvailabilityView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
