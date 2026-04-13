<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { getDashboardMetrics, subscribeDashboardStream } from '../../api/dashboard'
import { useAuthStore } from '../../stores/authStore'
import type { DashboardMetrics } from '../../types/dashboard'

const authStore = useAuthStore()
const name = computed(() => authStore.user?.name ?? 'Librarian')
const loading = ref(false)
const manualRefreshing = ref(false)
const error = ref('')
const metrics = ref<DashboardMetrics | null>(null)
const isRealtimeActive = ref(true)
const lastUpdatedAt = ref<Date | null>(null)
let stopStream: (() => void) | null = null

const formatCount = (value: number) => value.toLocaleString()

const totalVolumes = computed(() => metrics.value?.stats.totalVolumes ?? 0)
const activePatrons = computed(() => metrics.value?.stats.activePatrons ?? 0)
const booksOnLoan = computed(() => metrics.value?.stats.booksOnLoan ?? 0)
const overdueReturns = computed(() => metrics.value?.stats.overdueReturns ?? 0)

const stats = computed(() => [
  { label: 'Volumes Catalogued', value: formatCount(totalVolumes.value), note: 'Total holdings', icon: '▣' },
  { label: 'Active Patrons', value: formatCount(activePatrons.value), note: 'Registered members', icon: '◉' },
  { label: 'Books on Loan', value: formatCount(booksOnLoan.value), note: 'Circulating now', icon: '◈' },
  { label: 'Overdue Returns', value: formatCount(overdueReturns.value), note: 'Require follow-up', icon: '◇', overdue: true },
])

const recentCirculation = computed(() =>
  (metrics.value?.recentCirculation ?? []).map((row) => ({
    ...row,
    dueDate: row.dueDate ? new Date(row.dueDate).toLocaleDateString() : '—',
  }))
)

const collectionSnapshot = computed(() =>
  (metrics.value?.collectionSnapshot ?? []).map((snap) => ({
    ...snap,
    count: formatCount(snap.count),
  }))
)

const canLoadDashboardData = () =>
  authStore.hasAnyPermission(['books.view', 'students.view', 'issues.view'])

const loadDashboard = async () => {
  if (!canLoadDashboardData()) {
    return true
  }

  loading.value = true
  error.value = ''

  try {
    metrics.value = await getDashboardMetrics()
    lastUpdatedAt.value = new Date()
    isRealtimeActive.value = true
    return true
  } catch {
    error.value = 'Unable to load dashboard data right now.'
    isRealtimeActive.value = false
    return false
  } finally {
    loading.value = false
  }
}

const startRealtimeStream = () => {
  if (stopStream) {
    stopStream()
  }

  if (!canLoadDashboardData()) {
    return
  }

  stopStream = subscribeDashboardStream({
    onOpen: () => {
      isRealtimeActive.value = true
    },
    onData: (payload) => {
      metrics.value = payload
      lastUpdatedAt.value = new Date()
      isRealtimeActive.value = true
      error.value = ''
    },
    onError: () => {
      isRealtimeActive.value = false
    },
  })
}

const refreshNow = async () => {
  if (manualRefreshing.value) {
    return
  }

  manualRefreshing.value = true
  const ok = await loadDashboard()

  if (ok) {
    isRealtimeActive.value = true
    startRealtimeStream()
  }

  manualRefreshing.value = false
}

const lastUpdatedLabel = computed(() => {
  if (!lastUpdatedAt.value) {
    return 'Not synced yet'
  }

  return lastUpdatedAt.value.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
})

onMounted(async () => {
  await loadDashboard()
  startRealtimeStream()
})

onBeforeUnmount(() => {
  if (stopStream) {
    stopStream()
  }
})
</script>

<template>
  <section class="space-y-8 p-6 font-[var(--lib-font-body)] sm:p-8 lg:p-10">
    <p
      v-if="error"
      class="px-4 py-3 text-sm"
      style="
        font-family: var(--lib-font-ui);
        border-radius: 2px;
        border: 1px solid rgba(192,57,43,0.28);
        background: rgba(192,57,43,0.06);
        color: #c0392b;
      "
    >
      ✗ {{ error }}
    </p>

    <!-- ─── Welcome banner ─────────────────────────────── -->
    <div class="relative overflow-hidden rounded-sm border border-[var(--lib-border)] bg-[var(--lib-surface-raised)] p-6 shadow-[var(--lib-shadow)] lg:p-8">

      <!-- Gold top edge accent -->
      <div class="absolute inset-x-0 top-0 h-0.5 bg-[linear-gradient(90deg,transparent,var(--lib-gold),transparent)]"></div>

      <!-- Decorative large letter -->
      <div class="pointer-events-none absolute -right-4 -top-6 select-none text-[8rem] leading-none opacity-[0.03] text-[var(--lib-gold)] font-[var(--lib-font-display)] font-bold">
        𝔸
      </div>

      <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
        <!-- Left: greeting -->
        <div class="max-w-xl">
          <p class="text-xs font-semibold uppercase tracking-[0.22em] text-[var(--lib-gold)] font-[var(--lib-font-ui)]">
            ✦ Reading Room · Overview
          </p>
          <h1 class="mt-2 text-3xl leading-tight tracking-[-0.02em] text-[var(--lib-ink)] sm:text-4xl font-[var(--lib-font-display)] font-bold">
            Good day, <em class="italic text-[var(--lib-accent-warm)]">{{ name }}</em>
          </h1>
          <p class="mt-3 max-w-lg text-sm leading-relaxed text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
            Here is the state of the collection today — catalogue activity, active patrons, and items in circulation.
          </p>
        </div>

        <!-- Right: meta chips -->
        <div class="flex flex-wrap gap-2 lg:flex-col lg:items-end">
          <div class="rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] px-3 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
            ◦ Library Team
          </div>
          <div
            class="rounded-sm px-3 py-2 text-xs font-semibold uppercase tracking-[0.08em] font-[var(--lib-font-ui)]"
            :class="isRealtimeActive
              ? 'border border-[rgba(45,90,61,0.22)] bg-[var(--lib-accent-soft)] text-[var(--lib-accent-warm)]'
              : 'border border-[rgba(176,128,48,0.28)] bg-[var(--lib-gold-faint)] text-[var(--lib-gold)]'"
          >
            {{ isRealtimeActive ? '● Live' : '◌ Live Sync Paused' }}
          </div>
          <div class="rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
            Updated {{ lastUpdatedLabel }}
          </div>
          <button
            type="button"
            class="rounded-sm border border-[var(--lib-border-strong)] bg-transparent px-3 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-muted)] transition hover:bg-[var(--lib-surface-inset)] font-[var(--lib-font-ui)]"
            :disabled="manualRefreshing"
            @click="refreshNow"
          >
            {{ manualRefreshing ? 'Refreshing...' : 'Refresh (Fallback)' }}
          </button>
          <div class="rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] px-3 py-2 text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-faint)] font-[var(--lib-font-ui)]">
            Stream Sync
          </div>
        </div>
      </div>
    </div>

    <!-- ─── Ornate divider ──────────────────────────────── -->
    <div class="flex items-center gap-3">
      <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
      <div class="flex items-center gap-1.5">
        <div class="h-1 w-1 rotate-45 bg-[var(--lib-gold-light)] opacity-70"></div>
        <div class="h-1.5 w-1.5 rotate-45 bg-[var(--lib-gold)] opacity-50"></div>
        <div class="h-1 w-1 rotate-45 bg-[var(--lib-gold-light)] opacity-70"></div>
      </div>
      <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
    </div>

    <!-- ─── Stat cards ──────────────────────────────────── -->
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
      <article
        v-for="card in stats"
        :key="card.label"
        class="relative overflow-hidden rounded-sm border border-[var(--lib-border)] bg-[var(--lib-surface-raised)] p-5 shadow-[var(--lib-shadow-book)] transition-transform duration-200 hover:-translate-x-0.5 hover:-translate-y-0.5 hover:shadow-[6px_6px_0_rgba(28,19,9,0.09),8px_8px_0_rgba(28,19,9,0.04)] lg:p-6"
      >
        <!-- Top gold edge -->
        <div class="absolute inset-x-0 top-0 h-0.5 bg-[linear-gradient(90deg,transparent,var(--lib-gold),transparent)] opacity-45"></div>

        <!-- Icon badge -->
        <div class="mb-4 inline-flex h-[34px] w-[34px] items-center justify-center rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] text-base text-[var(--lib-gold)]">
          {{ card.icon }}
        </div>

        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
          {{ card.label }}
        </p>
        <p class="mt-1.5 text-3xl tracking-[-0.02em] lg:text-4xl font-[var(--lib-font-display)] font-bold" :class="card.overdue ? 'text-[var(--lib-gold)]' : 'text-[var(--lib-ink)]'">
          {{ loading ? '...' : card.value }}
        </p>
        <p class="mt-1 text-xs italic text-[var(--lib-ink-faint)] font-[var(--lib-font-ui)]">
          {{ card.note }}
        </p>
      </article>
    </div>

    <!-- ─── Quick-reference cards ───────────────────────── -->
    <div class="grid gap-5 lg:grid-cols-3">

      <!-- Recent activity placeholder -->
      <div class="rounded-sm border border-[var(--lib-border)] bg-[var(--lib-surface)] p-6 shadow-[var(--lib-shadow-sm)] lg:col-span-2">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
          Recent Circulation
        </p>
        <div class="mt-4 space-y-0 border-t border-[var(--lib-rule)]">
          <div
            v-if="!loading && recentCirculation.length === 0"
            class="border-b border-[var(--lib-border)] py-4 text-sm italic text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]"
          >
            No circulation records available.
          </div>
          <div v-for="row in recentCirculation" :key="`${row.title}-${row.patron}-${row.dueDate}`"
            class="flex items-center gap-4 border-b border-[var(--lib-border)] py-3">
            <div class="flex-1 min-w-0">
              <p class="truncate text-sm font-semibold text-[var(--lib-ink)] font-[var(--lib-font-display)]">
                {{ row.title }}
              </p>
              <p class="mt-0.5 text-xs italic text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
                {{ row.patron }}
              </p>
            </div>
            <p class="flex-shrink-0 text-xs text-[var(--lib-ink-faint)] font-[var(--lib-font-ui)]">Due {{ row.dueDate }}</p>
            <span class="flex-shrink-0 rounded-sm px-2 py-0.5 text-xs font-semibold uppercase tracking-[0.06em] font-[var(--lib-font-ui)]"
                  :class="row.status === 'overdue'
                    ? 'border border-[rgba(176,128,48,0.28)] bg-[var(--lib-gold-faint)] text-[var(--lib-gold)]'
                    : row.status === 'returned'
                    ? 'border border-[rgba(122,102,82,0.22)] bg-[var(--lib-surface-inset)] text-[var(--lib-ink-muted)]'
                    : 'border border-[rgba(45,90,61,0.22)] bg-[var(--lib-accent-soft)] text-[var(--lib-accent-warm)]'
                  ">
              {{ row.status }}
            </span>
          </div>
        </div>
      </div>

      <!-- Collection snapshot -->
      <div class="rounded-sm border border-[var(--lib-border)] bg-[var(--lib-surface)] p-6 shadow-[var(--lib-shadow-sm)]">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
          Collection Snapshot
        </p>

        <!-- Ornate micro-rule -->
        <div class="my-4 flex items-center gap-2">
          <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
          <div class="h-1 w-1 rotate-45 bg-[var(--lib-gold-light)] opacity-50"></div>
          <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
        </div>

        <div class="space-y-4">
          <div v-for="snap in collectionSnapshot" :key="snap.label" class="space-y-1">
            <div class="flex items-center justify-between">
              <p class="text-xs italic text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">{{ snap.label }}</p>
              <p class="text-xs font-semibold text-[var(--lib-ink)] font-[var(--lib-font-display)]">{{ loading ? '...' : snap.count }}</p>
            </div>
            <div class="h-1.5 w-full overflow-hidden rounded-sm bg-[var(--lib-surface-inset)]">
              <div class="h-full transition-all duration-500" :style="`width: ${snap.pct}%; background: linear-gradient(90deg, var(--lib-accent), var(--lib-accent-warm));`"></div>
            </div>
          </div>
        </div>
      </div>

    </div>
  </section>
</template>