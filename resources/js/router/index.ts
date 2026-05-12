import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory('/'),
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
    //Section: Admin Management
    {
      path: '/admins',
      name: 'Admins',
      component: () => import('../views/Tables/Admins.vue'),
      meta: { title: 'Admin Management', requiresAuth: true },
    },
    {
      path: '/admins/add',
      name: 'AdminAdd',
      component: () => import('../components/forms/Admin/AdminAdd.vue'),
      meta: { title: 'Tambah Admin', requiresAuth: true },
    },
    {
      path: '/admins/:id',
      name: 'AdminDetail',
      component: () => import('../components/forms/Admin/AdminDetail.vue'),
      meta: { title: 'Admin Detail', requiresAuth: true },
    },
    {
      path: '/admins/:id/edit',
      name: 'AdminEdit',
      component: () => import('../components/forms/Admin/AdminEdit.vue'),
      meta: { title: 'Admin Edit', requiresAuth: true },
    },
    //Section: Caregiver Management
    {
      path: '/caregiver',
      name: 'Caregiver',
      component: () => import('../views/Tables/Caregiver.vue'),
      meta: { title: 'Caregiver', requiresAuth: true },
    },
    {
      path: '/caregiver/register',
      name: 'CaregiverRegister',
      component: () => import('../components/forms/Caregiver/CaregiverRegister.vue'),
      meta: { title: 'Caregiver Register', requiresAuth: true },
    },
    {
      path: '/caregiver/:id',
      name: 'CaregiverDetail',
      component: () => import('../components/forms/Caregiver/CaregiverDetail.vue'),
      meta: { title: 'Caregiver Detail', requiresAuth: true },
    },
    {
      path: '/caregiver/:id/edit',
      name: 'CaregiverEdit',
      component: () => import('../components/forms/Caregiver/CaregiverEdit.vue'),
      meta: { title: 'Caregiver Edit', requiresAuth: true },
    },
    //Section: Pengguna Management
    {
      path: '/pengguna',
      name: 'Pengguna',
      component: () => import('../views/Tables/Pengguna.vue'),
      meta: { title: 'Pengguna', requiresAuth: true },
    },
    {
      path: '/pengguna/add',
      name: 'PenggunaAdd',
      component: () => import('../components/forms/Pengguna/PenggunaAdd.vue'),
      meta: { title: 'Tambah Pengguna', requiresAuth: true },
    },
    {
      path: '/pengguna/:id',
      name: 'PenggunaDetail',
      component: () => import('../components/forms/Pengguna/PenggunaDetail.vue'),
      meta: { title: 'Pengguna Detail', requiresAuth: true },
    },
    {
      path: '/pengguna/:id/edit',
      name: 'PenggunaEdit',
      component: () => import('../components/forms/Pengguna/PenggunaEdit.vue'),
      meta: { title: 'Pengguna Edit', requiresAuth: true },
    },
    //Section: Akun Terhapus
    {
      path: '/akun-terhapus',
      name: 'AkunTerhapus',
      component: () => import('../views/Tables/AkunTerhapus.vue'),
      meta: { title: 'Akun Terhapus', requiresAuth: true },
    },
    {
      path: '/akun-terhapus/:id',
      name: 'AkunTerhapusDetail',
      component: () => import('../components/forms/Pengguna/AkunTerhapusDetail.vue'),
      meta: { title: 'Detail Akun Terhapus', requiresAuth: true },
    },
    //Section: Patient Management
    {
      path: '/patient',
      name: 'Patient',
      component: () => import('../views/Tables/Patient.vue'),
      meta: { title: 'Patient', requiresAuth: true },
    },
    {
      path: '/patient/add',
      name: 'PatientAdd',
      component: () => import('../components/forms/Patient/PatientAdd.vue'),
      meta: { title: 'Patient Add', requiresAuth: true },
    },
    {
      path: '/patient/:id',
      name: 'PatientDetail',
      component: () => import('../components/forms/Patient/PatientDetail.vue'),
      meta: { title: 'Patient Detail', requiresAuth: true },
    },
    {
      path: '/patient/:id/edit',
      name: 'PatientEdit',
      component: () => import('../components/forms/Patient/PatientEdit.vue'),
      meta: { title: 'Patient Edit', requiresAuth: true },
    },
    //Section: Jadwal Management
    {
      path: '/jadwal/rekap',
      name: 'Rekap Jadwal',
      component: () => import('../views/Tables/CaregiverScheduleRecap.vue'),
      meta: { title: 'Rekap Jadwal', requiresAuth: true },
    },
    {
      path: '/jadwal/daftar',
      name: 'Daftar Jadwal',
      component: () => import('../views/Tables/CaregiverSchedule.vue'),
      meta: { title: 'Daftar Jadwal', requiresAuth: true },
    },
    {
      path: '/jadwal-caregiver/:id',
      name: 'Detail Jadwal',
      component: () => import('../components/forms/Schedule/CaregiverScheduleDetail.vue'),
      meta: { title: 'Detail Jadwal', requiresAuth: true },
    },
    {
      path: '/jadwal-caregiver/:id/tambah',
      name: 'Tambah Shift',
      component: () => import('../components/forms/Schedule/CaregiverScheduleForm.vue'),
      meta: { title: 'Tambah Shift', requiresAuth: true },
    },
    {
      path: '/jadwal-caregiver/:id/ubah/:shiftId',
      name: 'Ubah Shift',
      component: () => import('../components/forms/Schedule/CaregiverScheduleForm.vue'),
      meta: { title: 'Ubah Shift', requiresAuth: true },
    },
    //Section: Address Management
    {
      path: '/address',
      name: 'Address',
      component: () => import('../views/Tables/Address.vue'),
      meta: { title: 'Address', requiresAuth: true },
    },
    {
      path: '/address/add',
      name: 'AddressAdd',
      component: () => import('../components/forms/Address/AddressAdd.vue'),
      meta: { title: 'Address Add', requiresAuth: true },
    },
    {
      path: '/address/:id',
      name: 'AddressDetail',
      component: () => import('../components/forms/Address/AddressDetail.vue'),
      meta: { title: 'Address Detail', requiresAuth: true },
    },
    {
      path: '/address/:id/edit',
      name: 'AddressEdit',
      component: () => import('../components/forms/Address/AddressEdit.vue'),
      meta: { title: 'Address Edit', requiresAuth: true },
    },
    // Section: Rekap Layanan
    {
      path: '/layanan/rekap-caregiver',
      name: 'RekapCaregiver',
      component: () => import('../views/Tables/RekapCaregiver.vue'),
      meta: { title: 'Rekap Caregiver', requiresAuth: true },
    },
    {
      path: '/layanan/rekap-caregiver/:id',
      name: 'RekapCaregiverDetail',
      component: () => import('../views/Tables/RekapCaregiverDetail.vue'),
      meta: { title: 'Detail Rekap Caregiver', requiresAuth: true },
    },
    {
      path: '/layanan/rekap-layanan',
      name: 'RekapLayanan',
      component: () => import('../views/Tables/RekapLayanan.vue'),
      meta: { title: 'Rekap Layanan', requiresAuth: true },
    },
    {
      path: '/layanan/rekap-layanan/:id',
      name: 'RekapLayananDetail',
      component: () => import('../views/Tables/RekapLayananDetail.vue'),
      meta: { title: 'Detail Rekap Layanan', requiresAuth: true },
    },
    {
      path: '/layanan/rekap-layanan/:serviceId/caregiver/:caregiverId',
      name: 'RekapLayananDetailPaket',
      component: () => import('../views/Tables/RekapLayananDetailPaket.vue'),
      meta: { title: 'Detail Paket Caregiver', requiresAuth: true },
    },
    {
      path: '/layanan/rekap-caregiver/:id/edit/:serviceId',
      name: 'RekapCaregiverEdit',
      component: () => import('../components/forms/Service/RekapServiceEdit.vue'),
      meta: { title: 'Ubah Layanan Caregiver', requiresAuth: true },
    },
    // Layanan Langsung edit (tidak ada optionId)
    {
      path: '/layanan/rekap-layanan/:serviceId/caregiver/:caregiverId/edit',
      name: 'RekapLayananEdit',
      component: () => import('../components/forms/Service/RekapServiceEdit.vue'),
      meta: { title: 'Ubah Layanan Caregiver', requiresAuth: true },
    },
    // Layanan Paket edit (ada optionId)
    {
      path: '/layanan/rekap-layanan/:serviceId/caregiver/:caregiverId/edit/:optionId',
      name: 'RekapLayananPaketEdit',
      component: () => import('../components/forms/Service/RekapServiceEdit.vue'),
      meta: { title: 'Ubah Layanan Caregiver', requiresAuth: true },
    },
    //Section: Address Management
    {
      path: '/layanan',
      name: 'Layanan',
      component: () => import('../views/Tables/Service.vue'),
      meta: { title: 'Layanan', requiresAuth: true },
    },
    {
      path: '/layanan/add',
      name: 'LayananAdd',
      component: () => import('../components/forms/Service/ServiceAdd.vue'),
      meta: { title: 'Layanan Add', requiresAuth: true },
    },
    {
      path: '/layanan/:id',
      name: 'LayananDetail',
      component: () => import('../components/forms/Service/ServiceDetail.vue'),
      meta: { title: 'Layanan Detail', requiresAuth: true },
    },
    {
      path: '/layanan/:id/edit',
      name: 'LayananEdit',
      component: () => import('../components/forms/Service/ServiceEdit.vue'),
      meta: { title: 'Layanan Edit', requiresAuth: true },
    },
    // Section: Menu Management
    {
      path: '/menu',
      name: 'Menu',
      component: () => import('../views/Pages/Menu.vue'),
      meta: { title: 'Manajemen Menu', requiresAuth: true },
    },
    {
      path: '/menu/groups/add',
      name: 'MenuGroupAdd',
      component: () => import('../components/forms/Menu/MenuGroupAdd.vue'),
      meta: { title: 'Tambah Menu Group', requiresAuth: true },
    },
    {
      path: '/menu/groups/:id/edit',
      name: 'MenuGroupEdit',
      component: () => import('../components/forms/Menu/MenuGroupEdit.vue'),
      meta: { title: 'Edit Menu Group', requiresAuth: true },
    },
    {
      path: '/menu/groups/:groupId/items/add',
      name: 'MenuItemAdd',
      component: () => import('../components/forms/Menu/MenuItemAdd.vue'),
      meta: { title: 'Tambah Menu Item', requiresAuth: true },
    },
    {
      path: '/menu/groups/:groupId/items/:id/edit',
      name: 'MenuItemEdit',
      component: () => import('../components/forms/Menu/MenuItemEdit.vue'),
      meta: { title: 'Edit Menu Item', requiresAuth: true },
    },
    // Section: Hak Akses
    {
      path: '/hak-akses',
      name: 'HakAkses',
      component: () => import('../views/Pages/HakAkses.vue'),
      meta: { title: 'Manajemen Hak Akses', requiresAuth: true },
    },
    // Section: Role Management
    {
      path: '/roles',
      name: 'Roles',
      component: () => import('../views/Pages/Roles.vue'),
      meta: { title: 'Manajemen Role', requiresAuth: true },
    },
    {
      path: '/roles/add',
      name: 'RoleAdd',
      component: () => import('../components/forms/Role/RoleAdd.vue'),
      meta: { title: 'Tambah Role', requiresAuth: true },
    },
    {
      path: '/roles/:id',
      name: 'RoleDetail',
      component: () => import('../components/forms/Role/RoleDetail.vue'),
      meta: { title: 'Detail Role', requiresAuth: true },
    },
    {
      path: '/roles/:id/edit',
      name: 'RoleEdit',
      component: () => import('../components/forms/Role/RoleEdit.vue'),
      meta: { title: 'Edit Role', requiresAuth: true },
    },
    // Section: Wilayah
    {
      path: '/wilayah/sync',
      name: 'WilayahSync',
      component: () => import('../views/Pages/WilayahSync.vue'),
      meta: { title: 'Sinkronisasi Wilayah', requiresAuth: true },
    },
    {
      path: '/wilayah/master',
      name: 'MasterWilayah',
      component: () => import('../views/Pages/MasterWilayahPage.vue'),
      meta: { title: 'Master Data Wilayah', requiresAuth: true },
    },
    // Section: Region
    {
      path: '/regions',
      name: 'Regions',
      component: () => import('../views/Tables/Regions.vue'),
      meta: { title: 'Wilayah Operasional', requiresAuth: true },
    },
    {
      path: '/regions/add',
      name: 'RegionAdd',
      component: () => import('../components/forms/Region/RegionAdd.vue'),
      meta: { title: 'Tambah Wilayah', requiresAuth: true },
    },
    {
      path: '/regions/:id/edit',
      name: 'RegionEdit',
      component: () => import('../components/forms/Region/RegionEdit.vue'),
      meta: { title: 'Edit Wilayah', requiresAuth: true },
    },
    // Shift
    {
      path: '/shifts',
      name: 'Shifts',
      component: () => import('../views/Tables/Shift.vue'),
      meta: { title: 'Master Data Shift', requiresAuth: true },
    },
    {
      path: '/assign-shift',
      name: 'AssignShift',
      component: () => import('../views/Tables/AssignShift.vue'),
      meta: { title: 'Assign Shift CS', requiresAuth: true },
    },
    // Rating
    {
        path: '/rating',
        name: 'Rating',
        component: () => import('../views/Tables/Ratings.vue'),
        meta: { title: 'Data Rating', requiresAuth: true },
    },
    {
      path: '/rating-category',
      name: 'RatingCategory',
      component: () => import('../views/Tables/RatingCategory.vue'),
      meta: { title: 'Kategori Rating', requiresAuth: true },
    },
    // API Keys
    {
      path: '/api-keys',
      name: 'APIKeys',
      component: () => import('../views/Pages/ApiKeys.vue'),
      meta: { title: 'Kategori Rating', requiresAuth: true },
    },
    // Other Pages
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

  const raw = localStorage.getItem('admin_user')
  const user = raw ? JSON.parse(raw) : null
  const isAuthPage = ['Signin', 'Signup', 'Home'].includes(to.name as string)

  if (to.meta.requiresAuth && !user) {
    return { name: 'Signin' }
  }

  if (isAuthPage && user) {
    return { name: 'Dashboard' }
  }

  if (to.path.startsWith('/admins') && user?.role_id !== 1) {
    return { name: 'Dashboard' }
  }
})

export default router