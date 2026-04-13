<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { createBookIssue, getBookIssueOptions, getBookIssues, returnBookIssue } from '../../api/issues'
import { useAuthStore } from '../../stores/authStore'
import type { BookIssue, IssueCopyOption, IssueStudentOption } from '../../types/issue'

const authStore = useAuthStore()
const router = useRouter()

const loading = ref(false)
const submitting = ref(false)
const returningIssueId = ref<number | null>(null)
const issues = ref<BookIssue[]>([])
const students = ref<IssueStudentOption[]>([])
const availableCopies = ref<IssueCopyOption[]>([])
const error = ref('')
const success = ref('')

const form = ref({
  student_id: '',
  book_copy_id: '',
  due_date: '',
  notes: '',
})

const canCreateIssue = computed(() => authStore.hasPermission('issues.create'))
const canReturnIssue = computed(() => authStore.hasPermission('issues.return'))

const selectedCopyLabel = computed(() => {
  if (!form.value.book_copy_id) {
    return ''
  }

  const selectedId = Number(form.value.book_copy_id)
  const copy = availableCopies.value.find((item) => item.id === selectedId)

  if (!copy) {
    return ''
  }

  return `${copy.book.title} (${copy.barcode})`
})

const parseApiError = (fallback: string, err: unknown) => {
  const maybeMessage = (err as { response?: { data?: { message?: string } } })?.response?.data?.message
  return maybeMessage || fallback
}

const loadOptions = async () => {
  if (!canCreateIssue.value) {
    students.value = []
    availableCopies.value = []
    return
  }

  const optionData = await getBookIssueOptions()
  students.value = optionData.students
  availableCopies.value = optionData.availableCopies
}

const loadData = async () => {
  loading.value = true
  error.value = ''

  try {
    const issueData = await getBookIssues()
    issues.value = issueData
    await loadOptions()
  } catch (err) {
    error.value = parseApiError('Unable to load issuing data right now.', err)
  } finally {
    loading.value = false
  }
}

const resetForm = () => {
  form.value = {
    student_id: '',
    book_copy_id: '',
    due_date: '',
    notes: '',
  }
}

const submitIssue = async () => {
  if (!canCreateIssue.value || submitting.value) {
    return
  }

  const studentId = Number(form.value.student_id)
  const copyId = Number(form.value.book_copy_id)

  if (!studentId || !copyId || !form.value.due_date) {
    error.value = 'Please select a student, a book copy, and a due date.'
    success.value = ''
    return
  }

  submitting.value = true
  error.value = ''
  success.value = ''

  try {
    const created = await createBookIssue({
      student_id: studentId,
      book_copy_id: copyId,
      due_date: form.value.due_date,
      notes: form.value.notes || undefined,
    })

    issues.value = [created, ...issues.value]
    await loadOptions()
    resetForm()
    success.value = 'Book issued successfully.'
  } catch (err) {
    error.value = parseApiError('Unable to issue this book copy right now.', err)
  } finally {
    submitting.value = false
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

    await loadOptions()
    success.value = 'Book marked as returned.'
  } catch (err) {
    error.value = parseApiError('Unable to mark this book as returned right now.', err)
  } finally {
    returningIssueId.value = null
  }
}

onMounted(loadData)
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
        Book Issuing
      </h1>
      <p
        class="mt-1.5 max-w-xl text-sm leading-relaxed"
        style="font-family: var(--lib-font-ui); font-style: italic; color: var(--lib-ink-muted);"
      >
        Issue available copies to students and keep track of active loans.
      </p>

      <button
        type="button"
        class="mt-4 px-4 py-2 text-xs font-semibold text-white transition"
        style="
          font-family: var(--lib-font-ui);
          letter-spacing: 0.08em;
          text-transform: uppercase;
          border-radius: 2px;
          border: 1px solid var(--lib-accent);
          background: var(--lib-accent);
          box-shadow: var(--lib-shadow-sm);
          cursor: pointer;
        "
        @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-warm)'"
        @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent)'"
        @click="router.push('/issues/returns')"
      >
        Open Returns Desk
      </button>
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
      v-if="canCreateIssue"
      class="p-5 lg:p-6"
      style="
        border-radius: 3px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-raised);
        box-shadow: var(--lib-shadow);
      "
    >
      <h2 class="text-lg" style="font-family: var(--lib-font-display); font-weight: 700; color: var(--lib-ink);">
        Issue A Book Copy
      </h2>

      <div class="mt-4 grid gap-4 md:grid-cols-2">
        <div>
          <label
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Student
          </label>
          <select
            v-model="form.student_id"
            class="w-full px-3 py-2 text-sm"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-inset);
              color: var(--lib-ink);
              outline: none;
            "
          >
            <option value="" disabled>Select student</option>
            <option v-for="student in students" :key="student.id" :value="student.id">
              {{ student.name }} ({{ student.student_id }})
            </option>
          </select>
        </div>

        <div>
          <label
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Book Copy
          </label>
          <select
            v-model="form.book_copy_id"
            class="w-full px-3 py-2 text-sm"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-inset);
              color: var(--lib-ink);
              outline: none;
            "
          >
            <option value="" disabled>Select available copy</option>
            <option v-for="copy in availableCopies" :key="copy.id" :value="copy.id">
              {{ copy.book.title }} - {{ copy.barcode }}
            </option>
          </select>
        </div>

        <div>
          <label
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Due Date
          </label>
          <input
            v-model="form.due_date"
            type="date"
            class="w-full px-3 py-2 text-sm"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-inset);
              color: var(--lib-ink);
              outline: none;
            "
          />
        </div>

        <div>
          <label
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Notes
          </label>
          <input
            v-model="form.notes"
            type="text"
            placeholder="Optional issuing note"
            class="w-full px-3 py-2 text-sm"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-inset);
              color: var(--lib-ink);
              outline: none;
            "
          />
        </div>
      </div>

      <p
        v-if="selectedCopyLabel"
        class="mt-3 text-xs"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        Selected: {{ selectedCopyLabel }}
      </p>

      <div class="mt-5 flex justify-end">
        <button
          type="button"
          :disabled="submitting"
          class="px-5 py-2.5 text-xs font-semibold text-white transition"
          style="
            font-family: var(--lib-font-ui);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border-radius: 2px;
            border: 1px solid var(--lib-accent);
            background: var(--lib-accent);
            box-shadow: var(--lib-shadow-sm);
            cursor: pointer;
          "
          @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-warm)'"
          @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent)'"
          @click="submitIssue"
        >
          {{ submitting ? 'Issuing…' : 'Issue Book' }}
        </button>
      </div>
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
        Loading issue records...
      </div>

      <div
        v-else-if="issues.length === 0"
        class="p-6 text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        No book issues found.
      </div>

      <table v-else class="min-w-full border-collapse">
        <thead>
          <tr style="border-bottom: 1px solid var(--lib-rule); background: rgba(176,128,48,0.04);">
            <th
              v-for="col in ['Student', 'Book', 'Barcode', 'Issued', 'Due', 'Status', 'Actions']"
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
            v-for="issue in issues"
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

            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
              {{ new Date(issue.due_date).toLocaleDateString() }}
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
                  : 'border: 1px solid var(--lib-gold); background: rgba(176,128,48,0.08); color: #7f5a1d;'
                "
              >
                {{ issue.returned_at ? 'Returned' : 'Issued' }}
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
