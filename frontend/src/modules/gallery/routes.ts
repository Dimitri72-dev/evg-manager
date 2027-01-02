import type { RouteRecordRaw } from 'vue-router'

/** Route de la galerie, cote organisateurs. */
export const galleryRoutes: RouteRecordRaw[] = [
  {
    path: '/evenements/:eventId/photos',
    name: 'gallery',
    component: () => import('./views/GalleryView.vue'),
    props: true,
    meta: { access: 'user' },
  },
]
