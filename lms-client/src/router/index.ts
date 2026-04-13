import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/authStore'

import AppLayout from '../components/layout/AppLayout.vue'
import AuthLayout from '../components/layout/AuthLayout.vue'
import Login from '../pages/auth/Login.vue'
import Dashboard from '../pages/dashboard/Dashboard.vue'
import BooksList from '../pages/books/BooksList.vue'
import BookForm from '../pages/books/BookForm.vue'
import StudentsList from '../pages/students/StudentsList.vue'
import StudentForm from '../pages/students/StudentForm.vue'
import BookIssuing from '../pages/issues/BookIssuing.vue'
import ReturnsPage from '../pages/issues/ReturnsPage.vue'
import UserCreate from '../pages/admin/UserCreate.vue'
import UserRoles from '../pages/admin/UserRoles.vue'
import RolePermissions from '../pages/admin/RolePermissions.vue'

const routes = [
  {
    path: '/',
    component: AppLayout,
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        redirect: '/dashboard'
      },
      {
        path: 'dashboard',
        name: 'dashboard',
        component: Dashboard
      },
      {
        path: 'books',
        name: 'books',
        component: BooksList,
        meta: { permission: 'books.view' }
      },
      {
        path: 'books/create',
        name: 'books-create',
        component: BookForm,
        meta: { permission: 'books.create' }
      },
      {
        path: 'books/:id/edit',
        name: 'books-edit',
        component: BookForm,
        meta: { permission: 'books.update' }
      },
      {
        path: 'students',
        name: 'students',
        component: StudentsList,
        meta: { permission: 'students.view' }
      },
      {
        path: 'students/create',
        name: 'students-create',
        component: StudentForm,
        meta: { permission: 'students.create' }
      },
      {
        path: 'students/:id/edit',
        name: 'students-edit',
        component: StudentForm,
        meta: { permission: 'students.update' }
      },
      {
        path: 'issues',
        name: 'issues',
        component: BookIssuing,
        meta: { permission: 'issues.view' }
      },
      {
        path: 'issues/returns',
        name: 'issues-returns',
        component: ReturnsPage,
        meta: { permission: 'issues.view' }
      },
      {
        path: 'admin/users',
        name: 'admin-users',
        component: UserRoles,
        meta: { permission: 'users.manage' }
      },
      {
        path: 'admin/users/create',
        name: 'admin-users-create',
        component: UserCreate,
        meta: { permission: 'users.manage' }
      },
      {
        path: 'admin/roles',
        name: 'admin-roles',
        component: RolePermissions,
        meta: { permission: 'roles.manage' }
      }
    ]
  },
  {
    path: '/login',
    component: AuthLayout,
    meta: { guestOnly: true },
    children: [
      {
        path: '',
        name: 'login',
        component: Login
      }
    ]
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes: routes
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()

  if (authStore.isAuthenticated && !authStore.user && !authStore.isLoadingUser) {
    await authStore.fetchUser()
  }

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.meta.guestOnly && authStore.isAuthenticated) {
    return { name: 'dashboard' }
  }

  if (to.meta.permission && !authStore.hasPermission(to.meta.permission as string)) {
    return { name: 'dashboard' }
  }

  return true
})

export default router
