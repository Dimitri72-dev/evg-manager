import type { RouteRecordRaw } from 'vue-router'

const edit = () => import('./views/ExpenseEditView.vue')

/** Routes des finances, cote organisateurs. */
export const financeRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/depenses',
    name: 'expenses',
    component: () => import('./views/ExpenseListView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/depenses/nouvelle',
    name: 'expense-create',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/depenses/:id',
    name: 'expense',
    component: edit,
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/budget',
    name: 'budget',
    component: () => import('./views/BudgetView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/cotisations',
    name: 'contributions',
    component: () => import('./views/ContributionsView.vue'),
    props: true,
    meta: { access: 'user' },
  },
  {
    path: '/evenements/:eventId/comptes',
    name: 'accounts',
    component: () => import('./views/AccountsView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
