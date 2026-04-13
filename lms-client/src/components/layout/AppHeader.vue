<script setup lang="ts">
const props = defineProps<{
  currentPageName: string
  userDisplayName: string
  isDark: boolean
}>()

const emit = defineEmits<{
  (event: 'toggle-theme'): void
  (event: 'logout'): void
}>()
</script>

<template>
  <header class="border-b border-[var(--lib-border)] bg-[var(--lib-surface)] px-5 py-4 lg:px-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <p class="text-xs font-semibold uppercase tracking-[0.20em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">{{ props.currentPageName }}</p>
        <h2 class="mt-0.5 text-lg font-bold tracking-[-0.01em] text-[var(--lib-ink)] font-[var(--lib-font-display)]">{{ props.userDisplayName }}</h2>
      </div>

      <div class="flex items-center gap-3">
        <button
          type="button"
          class="inline-flex items-center gap-2 rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-raised)] px-3 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]"
          @click="emit('toggle-theme')"
        >
          <span>{{ props.isDark ? '☀' : '☽' }}</span>
          {{ props.isDark ? 'Light' : 'Dark' }}
        </button>

        <button
          type="button"
          class="rounded-sm border border-transparent bg-[var(--lib-accent)] px-4 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-white font-[var(--lib-font-ui)]"
          @click="emit('logout')"
        >
          Depart
        </button>
      </div>
    </div>
  </header>
</template>
