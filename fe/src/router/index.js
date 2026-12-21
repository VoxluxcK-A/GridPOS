import { createRouter, createWebHistory } from 'vue-router'
import { ambilToken } from '../api'
import KasirLayout from '../layouts/KasirLayout.vue'

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/masuk',
      name: 'masuk',
      component: () => import('../pages/MasukPage.vue'),
      meta: { tamu: true },
    },
    {
      path: '/',
      component: KasirLayout,
      children: [
        { path: '', name: 'kasir', component: () => import('../pages/KasirPage.vue') },
        { path: 'menu', name: 'menu', component: () => import('../pages/MenuPage.vue') },
        { path: 'riwayat', name: 'riwayat', component: () => import('../pages/RiwayatPage.vue') },
        { path: 'ringkasan', name: 'ringkasan', component: () => import('../pages/RingkasanPage.vue') },
        { path: ':pathMatch(.*)*', name: 'tidak-ada', component: () => import('../pages/NotFoundPage.vue') },
      ],
    },
  ],
})

router.beforeEach((to) => {
  const sudahMasuk = Boolean(ambilToken())

  if (to.meta.tamu && sudahMasuk) return { name: 'kasir' }
  if (!to.meta.tamu && !sudahMasuk) return { name: 'masuk' }
})

export default router
