import type { RouteRecordRaw } from 'vue-router'

/** Routes des participants, cote organisateurs. */
export const participantRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/participants',
    name: 'participants',
    component: () => import('./views/ParticipantListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/participants/:id',
    name: 'participant',
    component: () => import('./views/ParticipantView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
