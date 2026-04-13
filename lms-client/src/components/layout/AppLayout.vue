<script setup lang="ts">
import { computed } from 'vue'
import { useRouter, useRoute, RouterView } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'
import { useTheme } from '../../composables/useTheme'
import AppHeader from './AppHeader.vue'
import AppSidebar, { type SidebarNavItem } from './AppSidebar.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { isDark, toggleTheme } = useTheme()

const roleLabel = computed(() => authStore.user?.roles?.[0] ?? 'staff')
const userDisplayName = computed(() => authStore.user?.name ?? 'Librarian')
const userEmail = computed(() => authStore.user?.email ?? 'portal@lms.local')

const navigation = computed<SidebarNavItem[]>(() => [
  { name: 'Dashboard', to: '/dashboard', badge: '◈', match: 'exact' as const, visible: true },
  { name: 'Books', to: '/books', badge: '▣', match: 'prefix' as const, visible: authStore.hasPermission('books.view') },
  { name: 'Students', to: '/students', badge: '◉', match: 'prefix' as const, visible: authStore.hasPermission('students.view') },
  { name: 'Book Issuing', to: '/issues', badge: '✦', match: 'exact' as const, visible: authStore.hasAnyPermission(['issues.view', 'issues.create', 'issues.return']) },
  { name: 'Returns', to: '/issues/returns', badge: '↺', match: 'prefix' as const, visible: authStore.hasAnyPermission(['issues.view', 'issues.return']) },
  { name: 'User Roles', to: '/admin/users', badge: '◎', match: 'prefix' as const, visible: authStore.hasPermission('users.manage') },
  { name: 'Role Permissions', to: '/admin/roles', badge: '◇', match: 'prefix' as const, visible: authStore.hasPermission('roles.manage') },
]
  .filter((item) => item.visible)
  .map(({ visible, ...item }) => item))

const isActive = (item: SidebarNavItem) => {
  if (item.match === 'exact') {
    return route.path === item.to
  }

  return route.path === item.to || route.path.startsWith(`${item.to}/`)
}

const currentPageName = computed(() => {
  const match = navigation.value.find((n) => isActive(n))
  return match?.name ?? 'Workspace'
})

const logout = async () => {
  await authStore.signOut()
  await router.push('/login')
}
</script>

<template>
  <div class="min-h-screen bg-[var(--lib-bg)] text-[var(--lib-ink)] font-[var(--lib-font-body)]">
    <div class="flex min-h-screen flex-col lg:flex-row">
      <AppSidebar
        :navigation="navigation"
        :current-path="route.path"
        :current-page-name="currentPageName"
        :role-label="roleLabel"
        :user-display-name="userDisplayName"
        :user-email="userEmail"
        :is-dark="isDark"
        @toggle-theme="toggleTheme"
        @logout="logout"
      />

      <div class="flex min-w-0 flex-1 flex-col">
        <AppHeader
          :current-page-name="currentPageName"
          :user-display-name="userDisplayName"
          :is-dark="isDark"
          @toggle-theme="toggleTheme"
          @logout="logout"
        />

        <main class="flex-1">
          <RouterView />
        </main>
      </div>
    </div>
  </div>
</template>