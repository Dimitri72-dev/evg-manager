import type { RouteRecordRaw } from 'vue-router'

/** Routes des sondages, cote organisateurs. */
export const pollRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/sondages',
    name: 'polls',
    component: () => import('./views/PollListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/sondages/nouveau',
    name: 'poll-new',
    component: () => import('./views/PollEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/sondages/:id',
    name: 'poll',
    component: () => import('./views/PollEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
