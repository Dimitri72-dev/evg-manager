import type { RouteRecordRaw } from 'vue-router'

/** Routes des comptes. */
export const userRoutes: RouteRecordRaw[] = [
  { path: '/connexion', name: 'login', component: () => import('./views/LoginView.vue'), meta: { access: 'guest' } },
  {
    path: '/inscription',
    name: 'register',
    component: () => import('./views/RegisterView.vue'),
    meta: { access: 'guest' },
  },
  { path: '/mot-de-passe-oublie', name: 'forgot-password', component: () => import('./views/ForgotPasswordView.vue') },
  { path: '/mot-de-passe', name: 'choose-password', component: () => import('./views/ChoosePasswordView.vue') },
  { path: '/compte', name: 'account', component: () => import('./views/AccountView.vue'), meta: { access: 'user' } },
]
