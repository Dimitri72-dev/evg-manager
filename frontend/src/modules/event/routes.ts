import type { RouteRecordRaw } from 'vue-router'

/** Routes des evenements, reservees aux utilisateurs connectes. */
export const eventRoutes: RouteRecordRaw[] = [
  { path: '/evenements', name: 'events', component: () => import('./views/EventListView.vue'), meta: { access: 'user' } },
  {
    path: '/evenements/nouveau',
    name: 'event-create',
    component: () => import('./views/EventCreateView.vue'),
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:id',
    name: 'event',
    component: () => import('./views/EventView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:id/organisateurs',
    name: 'members',
    component: () => import('./views/MembersView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:id/modifier',
    name: 'event-edit',
    component: () => import('./views/EventEditView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
