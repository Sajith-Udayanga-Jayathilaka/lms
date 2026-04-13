<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { getBookIssues, returnBookIssue } from '../../api/issues'
import { useAuthStore } from '../../stores/authStore'
import type { BookIssue } from '../../types/issue'

const authStore = useAuthStore()

const loading = ref(false)
const returningIssueId = ref<number | null>(null)
const issues = ref<BookIssue[]>([])
const error = ref('')
const success = ref('')
const filter = ref<'active' | 'overdue' | 'returned' | 'all'>('active')

const canReturnIssue = computed(() => authStore.hasPermission('issues.return'))

const todayDate = computed(() => {
  const now = new Date()
  return new Date(now.getFullYear(), now.getMonth(), now.getDate())
})

const parseApiError = (fallback: string, err: unknown) => {
  const maybeMessage = (err as { response?: { data?: { message?: string } } })?.response?.data?.message
  return maybeMessage || fallback
}

const isOverdue = (issue: BookIssue) => {
  if (issue.returned_at) {
    return false
  }

  const due = new Date(issue.due_date)
  const dueOnly = new Date(due.getFullYear(), due.getMonth(), due.getDate())
  return dueOnly < todayDate.value
}

const filteredIssues = computed(() => {
  if (filter.value === 'all') {
    return issues.value
  }

  if (filter.value === 'active') {
    return issues.value.filter((issue) => !issue.returned_at)
  }

  if (filter.value === 'overdue') {
    return issues.value.filter((issue) => isOverdue(issue))
  }

  return issues.value.filter((issue) => !!issue.returned_at)
})

const summary = computed(() => ({
  active: issues.value.filter((issue) => !issue.returned_at).length,
  overdue: issues.value.filter((issue) => isOverdue(issue)).length,
  returned: issues.value.filter((issue) => !!issue.returned_at).length,
  all: issues.value.length,
}))

const loadIssues = async () => {
  loading.value = true
  error.value = ''

  try {
    issues.value = await getBookIssues()
  } catch (err) {
    error.value = parseApiError('Unable to load return records right now.', err)
  } finally {
    loading.value = false
  }
}

const markReturned = async (issueId: number) => {
  if (!canReturnIssue.value || returningIssueId.value !== null) {
    return
  }

  const returnNotes = window.prompt('Add return notes (optional):', '')

  returningIssueId.value = issueId
  error.value = ''
  success.value = ''

  try {
    const updated = await returnBookIssue(issueId, returnNotes ?? undefined)
    const index = issues.value.findIndex((issue) => issue.id === issueId)

    if (index >= 0) {
      issues.value[index] = updated
    }

    success.value = 'Book marked as returned.'
  } catch (err) {
    error.value = parseApiError('Unable to mark this book as returned right now.', err)
  } finally {
    returningIssueId.value = null
  }
}

onMounted(loadIssues)
</script>

<template>
  <section class="space-y-6 p-4 sm:p-6 lg:p-8" style="font-family: var(--lib-font-body);">
    <div
      class="relative overflow-hidden p-5 lg:p-6"
      style="
        border-radius: 3px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-raised);
        box-shadow: var(--lib-shadow);
      "
    >
      <div
        class="absolute inset-x-0 top-0 h-0.5"
        style="background: linear-gradient(90deg, transparent, var(--lib-gold), transparent);"
      ></div>

      <p
        class="text-xs font-semibold uppercase"
        style="font-family: var(--lib-font-ui); letter-spacing: 0.22em; color: var(--lib-gold);"
      >
        ✦ Circulation
      </p>
      <h1
        class="mt-2 text-3xl sm:text-4xl"
        style="font-family: var(--lib-font-display); font-weight: 700; color: var(--lib-ink); letter-spacing: -0.02em;"
      >
        Returns Desk
      </h1>
      <p
        class="mt-1.5 max-w-xl text-sm leading-relaxed"
        style="font-family: var(--lib-font-ui); font-style: italic; color: var(--lib-ink-muted);"
      >
        Track active loans, highlight overdue items, and process returns.
      </p>
    </div>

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

    <p
      v-if="success"
      class="px-4 py-3 text-sm"
      style="
        font-family: var(--lib-font-ui);
        border-radius: 2px;
        border: 1px solid rgba(45,90,61,0.26);
        background: rgba(45,90,61,0.08);
        color: var(--lib-accent-warm);
      "
    >
      ✓ {{ success }}
    </p>

    <div
      class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
    >
      <div
        v-for="item in [
          { key: 'all', label: 'All Records', value: summary.all },
          { key: 'active', label: 'Active Loans', value: summary.active },
          { key: 'overdue', label: 'Overdue', value: summary.overdue },
          { key: 'returned', label: 'Returned', value: summary.returned },
        ]"
        :key="item.key"
        class="p-4"
        style="
          border-radius: 3px;
          border: 1px solid var(--lib-border);
          background: var(--lib-surface-raised);
          box-shadow: var(--lib-shadow-sm);
        "
      >
        <p
          class="text-xs font-semibold uppercase"
          style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
        >
          {{ item.label }}
        </p>
        <p
          class="mt-2 text-2xl"
          style="font-family: var(--lib-font-display); font-weight: 700; color: var(--lib-ink);"
        >
          {{ item.value }}
        </p>
      </div>
    </div>

    <div
      class="flex flex-wrap gap-2"
    >
      <button
        v-for="item in [
          { key: 'active', label: 'Active' },
          { key: 'overdue', label: 'Overdue' },
          { key: 'returned', label: 'Returned' },
          { key: 'all', label: 'All' },
        ]"
        :key="item.key"
        type="button"
        class="px-3 py-1.5 text-xs font-semibold transition"
        style="
          font-family: var(--lib-font-ui);
          letter-spacing: 0.06em;
          text-transform: uppercase;
          border-radius: 2px;
          cursor: pointer;
        "
        :style="filter === item.key
          ? 'border: 1px solid var(--lib-accent); background: var(--lib-accent); color: white;'
          : 'border: 1px solid var(--lib-border-strong); background: transparent; color: var(--lib-ink-mid);'"
        @click="filter = item.key as 'active' | 'overdue' | 'returned' | 'all'"
      >
        {{ item.label }}
      </button>
    </div>

    <div
      class="overflow-hidden"
      style="
        border-radius: 3px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-raised);
        box-shadow: var(--lib-shadow);
      "
    >
      <div
        v-if="loading"
        class="p-6 text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        Loading return records...
      </div>

      <div
        v-else-if="filteredIssues.length === 0"
        class="p-6 text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        No records found for this filter.
      </div>

      <table v-else class="min-w-full border-collapse">
        <thead>
          <tr style="border-bottom: 1px solid var(--lib-rule); background: rgba(176,128,48,0.04);">
            <th
              v-for="col in ['Student', 'Book', 'Barcode', 'Issued', 'Due', 'Returned', 'Status', 'Actions']"
              :key="col"
              class="px-4 py-3 text-left lg:px-5"
              style="
                font-family: var(--lib-font-ui);
                font-size: 0.72rem;
                font-weight: 600;
                letter-spacing: 0.14em;
                text-transform: uppercase;
                color: var(--lib-ink-muted);
              "
            >
              {{ col }}
            </th>
          </tr>
        </thead>

        <tbody>
          <tr
            v-for="issue in filteredIssues"
            :key="issue.id"
            class="transition-colors"
            style="border-bottom: 1px solid var(--lib-border);"
            @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-subtle)'"
            @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'transparent'"
          >
            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-display); font-weight: 600; color: var(--lib-ink);">
              {{ issue.student.name }}
              <p class="text-xs" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
                {{ issue.student.student_id }}
              </p>
            </td>

            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-body); color: var(--lib-ink-mid);">
              {{ issue.book_copy.book.title }}
            </td>

            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
              {{ issue.book_copy.barcode }}
            </td>

            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
              {{ new Date(issue.issued_at).toLocaleDateString() }}
            </td>

            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              :style="isOverdue(issue)
                ? 'font-family: var(--lib-font-ui); color: #a93226; font-weight: 600;'
                : 'font-family: var(--lib-font-ui); color: var(--lib-ink-muted);'"
            >
              {{ new Date(issue.due_date).toLocaleDateString() }}
            </td>

            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
              {{ issue.returned_at ? new Date(issue.returned_at).toLocaleDateString() : '—' }}
            </td>

            <td class="px-4 py-3.5 text-sm lg:px-5">
              <span
                class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold"
                style="
                  font-family: var(--lib-font-ui);
                  letter-spacing: 0.08em;
                  text-transform: uppercase;
                  border-radius: 2px;
                "
                :style="issue.returned_at
                  ? 'border: 1px solid rgba(45,90,61,0.22); background: var(--lib-accent-soft); color: var(--lib-accent-warm);'
                  : isOverdue(issue)
                    ? 'border: 1px solid rgba(192,57,43,0.28); background: rgba(192,57,43,0.06); color: #a93226;'
                    : 'border: 1px solid var(--lib-gold); background: rgba(176,128,48,0.08); color: #7f5a1d;'
                "
              >
                {{ issue.returned_at ? 'Returned' : isOverdue(issue) ? 'Overdue' : 'Issued' }}
              </span>
            </td>

            <td class="px-4 py-3.5 lg:px-5">
              <button
                v-if="!issue.returned_at && canReturnIssue"
                type="button"
                :disabled="returningIssueId === issue.id"
                class="px-3 py-1.5 text-xs font-semibold transition"
                style="
                  font-family: var(--lib-font-ui);
                  letter-spacing: 0.06em;
                  text-transform: uppercase;
                  border-radius: 2px;
                  border: 1px solid var(--lib-border-strong);
                  background: transparent;
                  color: var(--lib-ink-mid);
                  cursor: pointer;
                "
                @mouseenter="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'var(--lib-accent-soft)'; el.style.borderColor = 'var(--lib-accent)'; el.style.color = 'var(--lib-accent)' }"
                @mouseleave="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'transparent'; el.style.borderColor = 'var(--lib-border-strong)'; el.style.color = 'var(--lib-ink-mid)' }"
                @click="markReturned(issue.id)"
              >
                {{ returningIssueId === issue.id ? 'Updating…' : 'Mark Returned' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
