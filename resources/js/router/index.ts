import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to, from, savedPosition) {
    return savedPosition || { left: 0, top: 0 }
  },
  routes: [
    {
      path: '/',
      name: 'Home',
      component: () => import('../views/Auth/Signin.vue'),
      meta: { title: 'Signin' },
    },
    {
      path: '/signin',
      name: 'Signin',
      component: () => import('../views/Auth/Signin.vue'),
      meta: { title: 'Signin' },
    },
    {
      path: '/signup',
      name: 'Signup',
      component: () => import('../views/Auth/Signup.vue'),
      meta: { title: 'Signup' },
    },
    {
      path: '/dashboard',
      name: 'Dashboard',
      component: () => import('../views/Dashboard.vue'),
      meta: { title: 'Dashboard', requiresAuth: true },
    },
    {
      path: '/calendar',
      name: 'Calendar',
      component: () => import('../views/Others/Calendar.vue'),
      meta: { title: 'Calendar', requiresAuth: true },
    },
    {
      path: '/profile',
      name: 'Profile',
      component: () => import('../views/Others/UserProfile.vue'),
      meta: { title: 'Profile', requiresAuth: true },
    },
    {
      path: '/setting',
      name: 'Setting',
      component: () => import('../views/Pages/Setting.vue'),
      meta: { title: 'Setting', requiresAuth: true },
    },
    {
      path: '/form-elements',
      name: 'Form Elements',
      component: () => import('../views/Forms/FormElements.vue'),
      meta: { title: 'Form Elements', requiresAuth: true },
    },
    {
      path: '/basic-tables',
      name: 'Basic Tables',
      component: () => import('../views/Tables/BasicTables.vue'),
      meta: { title: 'Basic Tables', requiresAuth: true },
    },
    {
      path: '/caregiver',
      name: 'Caregiver',
      component: () => import('../views/Tables/Caregiver.vue'),
      meta: { title: 'Caregiver', requiresAuth: true },
    },
    {
      path: '/caregiver/register',
      name: 'CaregiverRegister',
      component: () => import('../components/forms/CaregiverRegister.vue'),
      meta: { title: 'Caregiver Register', requiresAuth: true },
    },
    {
      path: '/caregiver/:id',
      name: 'CaregiverDetail',
      component: () => import('../components/forms/CaregiverDetail.vue'),
      meta: { title: 'Caregiver Detail', requiresAuth: true },
    },
    {
      path: '/caregiver/:id/edit',
      name: 'CaregiverEdit',
      component: () => import('../components/forms/CaregiverEdit.vue'),
      meta: { title: 'Caregiver Edit', requiresAuth: true },
    },
    {
      path: '/user',
      name: 'User',
      component: () => import('../views/Tables/User.vue'),
      meta: { title: 'User', requiresAuth: true },
    },
    {
      path: '/user/:id',
      name: 'UserDetail',
      component: () => import('../components/forms/UserDetail.vue'),
      meta: { title: 'User Detail', requiresAuth: true },
    },
    {
      path: '/user/:id/edit',
      name: 'UserEdit',
      component: () => import('../components/forms/UserEdit.vue'),
      meta: { title: 'User Edit', requiresAuth: true },
    },
    {
      path: '/line-chart',
      name: 'Line Chart',
      component: () => import('../views/Chart/LineChart/LineChart.vue'),
      meta: { requiresAuth: true },
    },
    {
      path: '/bar-chart',
      name: 'Bar Chart',
      component: () => import('../views/Chart/BarChart/BarChart.vue'),
      meta: { requiresAuth: true },
    },
    {
      path: '/alerts',
      name: 'Alerts',
      component: () => import('../views/UiElements/Alerts.vue'),
      meta: { title: 'Alerts', requiresAuth: true },
    },
    {
      path: '/avatars',
      name: 'Avatars',
      component: () => import('../views/UiElements/Avatars.vue'),
      meta: { title: 'Avatars', requiresAuth: true },
    },
    {
      path: '/badge',
      name: 'Badge',
      component: () => import('../views/UiElements/Badges.vue'),
      meta: { title: 'Badge', requiresAuth: true },
    },
    {
      path: '/buttons',
      name: 'Buttons',
      component: () => import('../views/UiElements/Buttons.vue'),
      meta: { title: 'Buttons', requiresAuth: true },
    },
    {
      path: '/images',
      name: 'Images',
      component: () => import('../views/UiElements/Images.vue'),
      meta: { title: 'Images', requiresAuth: true },
    },
    {
      path: '/videos',
      name: 'Videos',
      component: () => import('../views/UiElements/Videos.vue'),
      meta: { title: 'Videos', requiresAuth: true },
    },
    {
      path: '/blank',
      name: 'Blank',
      component: () => import('../views/Pages/BlankPage.vue'),
      meta: { title: 'Blank', requiresAuth: true },
    },
    {
      path: '/error-404',
      name: '404 Error',
      component: () => import('../views/Errors/FourZeroFour.vue'),
      meta: { title: '404 Error' },
    },
  ],
})

router.beforeEach((to, from) => {
  document.title = `${to.meta.title ?? 'Admin'} | Homecare-GO Admin`

  const user = localStorage.getItem('admin_user')
  const isAuthPage = ['Signin', 'Signup', 'Home'].includes(to.name as string)

  if (to.meta.requiresAuth && !user) {
    return { name: 'Signin' }
  }

  if (isAuthPage && user) {
    return { name: 'Dashboard' }
  }
})

export default router