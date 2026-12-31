import type { RouteRecordRaw } from 'vue-router'

/** Routes de l'hebergement, cote organisateurs. */
export const accommodationRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/hebergement',
    name: 'accommodations',
    component: () => import('./views/AccommodationListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/hebergement/nouveau',
    name: 'accommodation-new',
    component: () => import('./views/AccommodationEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/hebergement/:id',
    name: 'accommodation',
    component: () => import('./views/AccommodationEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/hebergement/:accommodationId/chambres/nouvelle',
    name: 'room-new',
    component: () => import('./views/RoomEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/hebergement/:accommodationId/chambres/:id',
    name: 'room',
    component: () => import('./views/RoomEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
