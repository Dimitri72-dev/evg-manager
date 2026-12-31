import { createRouter, createWebHistory } from 'vue-router'
import { homeRoutes } from '@/modules/home/routes'

/** Routeur de l'application ; chaque module fournit ses propres routes. */
export const router = createRouter({
  history: createWebHistory(),
  routes: [...homeRoutes, { path: '/:pathMatch(.*)*', redirect: '/' }],
})
