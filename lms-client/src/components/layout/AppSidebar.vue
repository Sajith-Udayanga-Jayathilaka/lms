<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

export type SidebarNavItem = {
  name: string
  to: string
  badge: string
  match: 'exact' | 'prefix'
}

const props = defineProps<{
  navigation: SidebarNavItem[]
  currentPath: string
  currentPageName: string
  roleLabel: string
  userDisplayName: string
  userEmail: string
  isDark: boolean
}>()

const emit = defineEmits<{
  (event: 'toggle-theme'): void
  (event: 'logout'): void
}>()

const isActive = (item: SidebarNavItem) => {
  if (item.match === 'exact') {
    return props.currentPath === item.to
  }

  return props.currentPath === item.to || props.currentPath.startsWith(`${item.to}/`)
}

const displayedRoleLabel = computed(() => props.roleLabel)
</script>

<template>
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
        :class="isActive(item)
          ? 'bg-[var(--lib-accent)] text-white shadow-[var(--lib-shadow-sm)]'
          : 'text-[var(--lib-ink-muted)] hover:bg-[var(--lib-accent-subtle)] hover:text-[var(--lib-ink)]'"
      >
        <span class="w-5 text-center text-base leading-none" :class="isActive(item) ? 'text-white/80' : 'text-[var(--lib-gold)]'">{{ item.badge }}</span>
        <span class="flex-1 font-[var(--lib-font-ui)]" :class="isActive(item) ? 'font-semibold tracking-[0.04em]' : 'font-medium'">{{ item.name }}</span>
        <span v-if="isActive(item)" class="text-xs font-semibold uppercase tracking-[0.12em] text-white/60 font-[var(--lib-font-ui)]">●</span>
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
        <span class="flex-shrink-0 rounded-sm border border-[rgba(45,90,61,0.20)] bg-[var(--lib-accent-soft)] px-2 py-0.5 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-accent-warm)] font-[var(--lib-font-ui)]">{{ displayedRoleLabel }}</span>
      </div>

      <div class="mt-4 flex items-center gap-2">
        <button
          type="button"
          class="flex-1 rounded-sm border border-[var(--lib-border-strong)] bg-transparent px-3 py-2 text-xs font-semibold uppercase tracking-[0.06em] text-[var(--lib-ink-muted)] transition hover:bg-[var(--lib-surface-inset)] font-[var(--lib-font-ui)]"
          @click="emit('toggle-theme')"
        >
          {{ isDark ? '☀ Light' : '☽ Dark' }}
        </button>
        <button
          type="button"
          class="rounded-sm border border-transparent bg-[var(--lib-accent)] px-3 py-2 text-xs font-semibold uppercase tracking-[0.06em] text-white transition hover:bg-[var(--lib-accent-warm)] font-[var(--lib-font-ui)]"
          @click="emit('logout')"
        >
          Depart
        </button>
      </div>
    </div>
  </aside>
</template>
