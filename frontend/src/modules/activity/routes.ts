import type { RouteRecordRaw } from 'vue-router'

const edit = () => import('./views/ActivityEditView.vue')

/** Routes du catalogue d'activites, cote organisateurs. */
export const activityRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/activites',
    name: 'activities',
    component: () => import('./views/ActivityListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/activites/nouvelle',
    name: 'activity-create',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/activites/:id',
    name: 'activity',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
]
