import type { RouteRecordRaw } from 'vue-router'

/** Routes des participants ; /rejoindre#jeton est ouvert par un lien de groupe, sans compte. */
export const participantRoutes: RouteRecordRaw[] = [
  { path: '/rejoindre', name: 'join', component: () => import('./views/JoinView.vue') },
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
