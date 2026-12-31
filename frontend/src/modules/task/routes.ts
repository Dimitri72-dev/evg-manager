import type { RouteRecordRaw } from 'vue-router'

/** Routes des taches, cote organisateurs. */
export const taskRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/taches',
    name: 'tasks',
    component: () => import('./views/TaskListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/taches/:id',
    name: 'task',
    component: () => import('./views/TaskEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
