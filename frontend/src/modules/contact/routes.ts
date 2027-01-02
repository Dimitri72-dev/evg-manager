import type { RouteRecordRaw } from 'vue-router'

const edit = () => import('./views/ContactEditView.vue')

/** Routes des contacts, cote organisateurs. */
export const contactRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/contacts',
    name: 'contacts',
    component: () => import('./views/ContactListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/contacts/nouveau',
    name: 'contact-create',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/contacts/:id',
    name: 'contact',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
]
