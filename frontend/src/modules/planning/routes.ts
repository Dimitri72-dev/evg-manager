import type { RouteLocationNormalized, RouteRecordRaw } from 'vue-router'

const edit = () => import('./views/StepEditView.vue')

/** Routes du planning, cote organisateurs. */
export const planningRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/planning',
    name: 'planning',
    component: () => import('./views/PlanningView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/planning/nouveau',
    name: 'step-create',
    component: edit,
    props: ({ params, query }: RouteLocationNormalized) => ({ ...params, activityId: query.activite }),
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/planning/:id',
    name: 'step',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
]
