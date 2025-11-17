import { createRouter, createWebHistory } from 'vue-router'
import { getStoredToken, getStoredUser } from '../services/authService'
import Dashboard2 from '../views/Dashboard2.vue'
import EmployeeDashboard from '../views/EmployeeDashboard.vue'
import Employees from '../views/Employees.vue'
import EmployeesCreate from '../views/EmployeesCreate.vue'
import EmployeesRecord from '../views/EmployeesRecord.vue'
import TimeClock from '../views/TimeClock.vue'
import Timesheet from '../views/Timesheet.vue'
import Calendar from '../views/Calendar.vue'
import ManageRequests from '../views/ManageRequests.vue'
import Profile from '../views/Profile.vue'
import Login from '../views/Login.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: Login,
      meta: { requiresAuth: false }
    },
    {
      path: '/',
      name: 'dashboard',
      component: Dashboard2,
      meta: { requiresAuth: true, requiresAdmin: true }
    },
    {
      path: '/employee-dashboard',
      name: 'employee-dashboard',
      component: EmployeeDashboard,
      meta: { requiresAuth: true, requiresEmployee: true }
    },
    {
      path: '/employees',
      name: 'employees',
      component: Employees,
      meta: { requiresAuth: true, requiresAdmin: true }
    },
    {
      path: '/employees/create',
      name: 'employees-create',
      component: EmployeesCreate,
      meta: { requiresAuth: true, requiresAdmin: true }
    },
    {
      path: '/employees/:empNo',
      name: 'employees-record',
      component: EmployeesRecord,
      meta: { requiresAuth: true, requiresAdmin: true }
    },
    {
      path: '/time-clock',
      name: 'time-clock',
      component: TimeClock,
      meta: { requiresAuth: true }
    },
    {
      path: '/timesheet',
      name: 'timesheet',
      component: Timesheet,
      meta: { requiresAuth: true }
    },
    {
      path: '/calendar',
      name: 'calendar',
      component: Calendar,
      meta: { requiresAuth: true }
    },
    {
      path: '/manage-requests',
      name: 'manage-requests',
      component: ManageRequests,
      meta: { requiresAuth: true }
    },
    {
      path: '/profile',
      name: 'profile',
      component: Profile,
      meta: { requiresAuth: true }
    },
  ],
})

// Navigation guard
router.beforeEach((to, from, next) => {
  const token = getStoredToken()
  const user = getStoredUser()
  const requiresAuth = to.matched.some(record => record.meta.requiresAuth)
  const requiresAdmin = to.matched.some(record => record.meta.requiresAdmin)
  const requiresEmployee = to.matched.some(record => record.meta.requiresEmployee)

  if (requiresAuth && !token) {
    // Redirect to login if route requires auth and user is not logged in
    next('/login')
  } else if (requiresAdmin && user?.role !== 'admin') {
    // Redirect to employee dashboard if route requires admin and user is not admin
    next('/employee-dashboard')
  } else if (requiresEmployee && user?.role === 'admin') {
    // Redirect to admin dashboard if route requires employee role but user is admin
    next('/')
  } else if (to.path === '/login' && token) {
    // Redirect to appropriate dashboard based on role
    if (user?.role === 'admin') {
      next('/')
    } else {
      next('/employee-dashboard')
    }
  } else if (to.path === '/' && token && user?.role !== 'admin') {
    // Redirect employees to their dashboard
    next('/employee-dashboard')
  } else {
    next()
  }
})

export default router
