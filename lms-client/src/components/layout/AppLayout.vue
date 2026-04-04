<script setup lang="ts">
import { computed } from 'vue'
import { useRouter, useRoute, RouterLink, RouterView } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'
import { useTheme } from '../../composables/useTheme'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const { isDark, toggleTheme } = useTheme()

const roleLabel = computed(() => authStore.user?.roles?.[0] ?? 'staff')
const userDisplayName = computed(() => authStore.user?.name ?? 'Librarian')
const userEmail = computed(() => authStore.user?.email ?? 'portal@lms.local')

const navigation = computed(() => [
  { name: 'Dashboard',        to: '/dashboard',      badge: '◈', visible: true },
  { name: 'Books',            to: '/books',           badge: '▣', visible: authStore.hasPermission('books.view') },
  { name: 'Students',         to: '/students',        badge: '◉', visible: authStore.hasPermission('students.view') },
  { name: 'User Roles',       to: '/admin/users',     badge: '◎', visible: authStore.hasPermission('users.manage') },
  { name: 'Role Permissions', to: '/admin/roles',     badge: '◇', visible: authStore.hasPermission('roles.manage') }
].filter((item) => item.visible))

const isActive = (to: string) => route.path === to || route.path.startsWith(`${to}/`)

const currentPageName = computed(() => {
  const match = navigation.value.find(n => isActive(n.to))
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
      <aside class="border-b border-[var(--lib-border)] bg-[var(--lib-surface)] px-4 py-5 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:overflow-y-auto lg:border-b-0 lg:border-r lg:px-4 lg:py-6">
        <div class="flex items-center justify-between lg:flex-col lg:items-start">
          <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] text-xl font-bold text-[var(--lib-accent)] shadow-[var(--lib-shadow-book)] font-[var(--lib-font-display)]">
              𝔸
            </div>
            <div>
              <p class="text-base font-bold tracking-[-0.01em] text-[var(--lib-ink)] font-[var(--lib-font-display)]">Athenaeum</p>
              <p class="text-xs uppercase tracking-[0.12em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">Library Operations</p>
            </div>
          </div>

          <div class="lg:hidden rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] px-3 py-1 text-xs font-semibold uppercase tracking-[0.1em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
            {{ currentPageName }}
          </div>
        </div>

        <div class="my-5 flex items-center gap-2">
          <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
          <div class="h-1 w-1 flex-shrink-0 rotate-45 bg-[var(--lib-gold-light)] opacity-60"></div>
          <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
        </div>

        <nav class="hidden lg:flex lg:flex-col lg:gap-1">
          <RouterLink
            v-for="item in navigation"
            :key="item.to"
            :to="item.to"
            class="group flex items-center gap-3 rounded-sm px-3 py-2.5 text-sm transition"
            :class="isActive(item.to)
              ? 'bg-[var(--lib-accent)] text-white shadow-[var(--lib-shadow-sm)]'
              : 'text-[var(--lib-ink-muted)] hover:bg-[var(--lib-accent-subtle)] hover:text-[var(--lib-ink)]'"
          >
            <span class="w-5 text-center text-base leading-none" :class="isActive(item.to) ? 'text-white/80' : 'text-[var(--lib-gold)]'">{{ item.badge }}</span>
            <span class="flex-1 font-[var(--lib-font-ui)]" :class="isActive(item.to) ? 'font-semibold tracking-[0.04em]' : 'font-medium'">{{ item.name }}</span>
            <span v-if="isActive(item.to)" class="text-xs font-semibold uppercase tracking-[0.12em] text-white/60 font-[var(--lib-font-ui)]">●</span>
          </RouterLink>
        </nav>

        <div class="my-5 hidden items-center gap-2 lg:flex">
          <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
          <div class="h-1 w-1 flex-shrink-0 rotate-45 bg-[var(--lib-gold-light)] opacity-60"></div>
          <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
        </div>

        <div class="hidden rounded-sm border border-[var(--lib-border)] bg-[var(--lib-surface-raised)] p-4 shadow-[var(--lib-shadow-sm)] lg:block">
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-[var(--lib-ink)] font-[var(--lib-font-display)]">{{ userDisplayName }}</p>
              <p class="mt-0.5 truncate text-xs italic text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">{{ userEmail }}</p>
            </div>
            <span class="flex-shrink-0 rounded-sm border border-[rgba(45,90,61,0.20)] bg-[var(--lib-accent-soft)] px-2 py-0.5 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-accent-warm)] font-[var(--lib-font-ui)]">{{ roleLabel }}</span>
          </div>

          <div class="mt-4 flex items-center gap-2">
            <button
              type="button"
              class="flex-1 rounded-sm border border-[var(--lib-border-strong)] bg-transparent px-3 py-2 text-xs font-semibold uppercase tracking-[0.06em] text-[var(--lib-ink-muted)] transition hover:bg-[var(--lib-surface-inset)] font-[var(--lib-font-ui)]"
              @click="toggleTheme"
            >
              {{ isDark ? '☀ Light' : '☽ Dark' }}
            </button>
            <button
              type="button"
              class="rounded-sm border border-transparent bg-[var(--lib-accent)] px-3 py-2 text-xs font-semibold uppercase tracking-[0.06em] text-white transition hover:bg-[var(--lib-accent-warm)] font-[var(--lib-font-ui)]"
              @click="logout"
            >
              Depart
            </button>
          </div>
        </div>
      </aside>

      <div class="flex min-w-0 flex-1 flex-col">
        <header class="border-b border-[var(--lib-border)] bg-[var(--lib-surface)] px-5 py-4 lg:px-8">
          <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
              <p class="text-xs font-semibold uppercase tracking-[0.20em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">{{ currentPageName }}</p>
              <h2 class="mt-0.5 text-lg font-bold tracking-[-0.01em] text-[var(--lib-ink)] font-[var(--lib-font-display)]">{{ userDisplayName }}</h2>
            </div>

            <div class="flex items-center gap-3">
              <button
                type="button"
                class="inline-flex items-center gap-2 rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-raised)] px-3 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]"
                @click="toggleTheme"
              >
                <span>{{ isDark ? '☀' : '☽' }}</span>
                {{ isDark ? 'Light' : 'Dark' }}
              </button>

              <button
                type="button"
                class="rounded-sm border border-transparent bg-[var(--lib-accent)] px-4 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-white font-[var(--lib-font-ui)]"
                @click="logout"
              >
                Depart
              </button>
            </div>
          </div>
        </header>

        <main class="flex-1">
          <RouterView />
        </main>
      </div>
    </div>
  </div>
</template>