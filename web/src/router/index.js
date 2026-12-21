import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

/**
 * Halaman awal sesuai peran setelah login.
 * @param {string|null} role
 */
export function homeFor(role) {
  if (role === 'owner') return { name: 'owner-home' }
  if (role === 'staff') return { name: 'staff-home' }

  return { name: 'home' }
}

const router = createRouter({
  history: createWebHistory(),
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('@/views/HomeView.vue'),
    },
    {
      path: '/l/:slug',
      name: 'location',
      component: () => import('@/views/LocationView.vue'),
      props: true,
    },
    {
      path: '/t/:token',
      name: 'ticket',
      component: () => import('@/views/TicketView.vue'),
      props: true,
    },
    {
      path: '/display/:slug',
      name: 'display',
      component: () => import('@/views/DisplayView.vue'),
      props: true,
      meta: { bare: true },
    },
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/auth/LoginView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('@/views/auth/RegisterView.vue'),
      meta: { guestOnly: true },
    },
    {
      path: '/owner',
      name: 'owner-home',
      component: () => import('@/views/owner/OwnerHomeView.vue'),
      meta: { roles: ['owner'] },
    },
    {
      path: '/owner/locations/new',
      name: 'owner-location-create',
      component: () => import('@/views/owner/OwnerLocationCreateView.vue'),
      meta: { roles: ['owner'] },
    },

    {
      path: '/owner/locations/:id',
      component: () => import('@/views/owner/OwnerLocationView.vue'),
      props: true,
      meta: { roles: ['owner'] },
      children: [
        {
          path: '',
          name: 'owner-location',
          component: () => import('@/views/owner/tabs/LocationInfoTab.vue'),
        },
        {
          path: 'report',
          name: 'owner-location-report',
          component: () => import('@/views/owner/tabs/LocationReportTab.vue'),
        },
        {
          path: 'hours',
          name: 'owner-location-hours',
          component: () => import('@/views/owner/tabs/LocationHoursTab.vue'),
        },
        {
          path: 'services',
          name: 'owner-location-services',
          component: () => import('@/views/owner/tabs/LocationServicesTab.vue'),
        },
        {
          path: 'counters',
          name: 'owner-location-counters',
          component: () => import('@/views/owner/tabs/LocationCountersTab.vue'),
        },
        {
          path: 'staff',
          name: 'owner-location-staff',
          component: () => import('@/views/owner/tabs/LocationStaffTab.vue'),
        },
        {
          path: 'qr',
          name: 'owner-location-qr',
          component: () => import('@/views/owner/tabs/LocationQrTab.vue'),
        },
      ],
    },
    {
      path: '/staff',
      name: 'staff-home',
      component: () => import('@/views/staff/StaffHomeView.vue'),
      meta: { roles: ['staff'] },
    },
    {
      path: '/staff/counters/:id',
      name: 'staff-desk',
      component: () => import('../views/staff/StaffDeskView.vue'),
      props: true,
      meta: { roles: ['staff'] },
    },
    {
      path: '/staff/locations/:id/reservations',
      name: 'staff-reservations',
      component: () => import('../views/staff/StaffReservationsView.vue'),
      props: true,
      meta: { roles: ['staff'] },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue'),
    },
  ],
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  await auth.init()

  if (to.meta.guestOnly && auth.isLoggedIn) {
    return homeFor(auth.role)
  }

  if (to.meta.roles) {
    if (!auth.isLoggedIn) {
      return { name: 'login', query: { redirect: to.fullPath } }
    }

    if (!to.meta.roles.includes(auth.role)) {
      return homeFor(auth.role)
    }
  }
})

export default router