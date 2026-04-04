<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getStudents, archiveStudent, downloadStudentIdCard, downloadAllIdCards } from '../../api/students'
import type { Student } from '../../types/student'

const router = useRouter()
const students = ref<Student[]>([])
const loading = ref(false)
const error = ref('')
const downloadingIds = ref<Set<number>>(new Set())

const loadStudents = async () => {
  loading.value = true
  error.value = ''

  try {
    students.value = await getStudents()
  } catch {
    error.value = 'Unable to load students right now.'
  } finally {
    loading.value = false
  }
}

const editStudent = (id: number) => {
  router.push(`/students/${id}/edit`)
}

const archiveWithConfirmation = async (student: Student) => {
  if (!confirm(`Are you sure you want to archive "${student.name}"? This action can be undone.`)) {
    return
  }

  try {
    await archiveStudent(student.id)
    students.value = students.value.filter((s) => s.id !== student.id)
  } catch {
    error.value = 'Unable to archive student.'
  }
}

const downloadIdCard = async (studentId: number) => {
  downloadingIds.value.add(studentId)
  try {
    await downloadStudentIdCard(studentId)
  } catch {
    error.value = 'Unable to download ID card.'
  } finally {
    downloadingIds.value.delete(studentId)
  }
}

const downloadAllCards = async () => {
  if (!confirm('Download ID cards for all students?')) {
    return
  }
  try {
    await downloadAllIdCards()
  } catch {
    error.value = 'Unable to download ID cards.'
  }
}

onMounted(loadStudents)
</script>

<template>
  <section class="space-y-5 p-4 sm:p-6 lg:p-8" style="font-family: var(--lib-font-body);">
    <div
      class="relative flex flex-col gap-4 overflow-hidden p-5 lg:flex-row lg:items-end lg:justify-between lg:p-6"
      style="border-radius: 3px; border: 1px solid var(--lib-border); background: var(--lib-surface-raised); box-shadow: var(--lib-shadow);"
    >
      <div class="absolute inset-x-0 top-0 h-0.5" style="background: linear-gradient(90deg, transparent, var(--lib-gold), transparent);"></div>
      <div>
        <p class="text-xs font-semibold uppercase tracking-[0.24em]" style="font-family: var(--lib-font-ui); color: var(--lib-gold);">Registry</p>
        <h1 class="mt-2 text-3xl font-extrabold tracking-tight" style="font-family: var(--lib-font-display); color: var(--lib-ink);">Students</h1>
        <p class="mt-2 max-w-2xl text-sm" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">View and manage registered members in a polished, responsive table.</p>
      </div>
      <div class="flex gap-2">
        <button
          @click="downloadAllCards"
          class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold transition"
          style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink-mid);"
        >
          📄 Export All IDs
        </button>
        <button
          @click="router.push('/students/create')"
          class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white transition"
          style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-accent); background: var(--lib-accent);"
        >
          ➕ Register Student
        </button>
      </div>
    </div>

    <div
      class="overflow-hidden"
      style="border-radius: 3px; border: 1px solid var(--lib-border); background: var(--lib-surface-raised); box-shadow: var(--lib-shadow);"
    >
      <div v-if="loading" class="p-5 text-sm" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Loading students...</div>
      <div v-else-if="error" class="p-5 text-sm text-red-600 dark:text-red-300">{{ error }}</div>
      <div v-else-if="students.length === 0" class="p-5 text-sm" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">No students found.</div>

      <table v-else class="min-w-full border-collapse">
        <thead style="background: color-mix(in srgb, var(--lib-gold-faint) 35%, transparent);">
          <tr>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">ID</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Name</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Email</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Phone</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Department</th>
            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Status</th>
            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-[0.18em] lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr
            v-for="student in students"
            :key="student.id"
            class="transition-colors"
            style="border-top: 1px solid var(--lib-border);"
            @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-subtle)'"
            @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'transparent'"
          >
            <td class="px-4 py-3.5 text-sm font-semibold lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-accent-warm);">{{ student.student_id }}</td>
            <td class="px-4 py-3.5 text-sm font-semibold lg:px-5" style="font-family: var(--lib-font-display); color: var(--lib-ink);">{{ student.name }}</td>
            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);">{{ student.email }}</td>
            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">{{ student.phone || '—' }}</td>
            <td class="px-4 py-3.5 text-sm lg:px-5" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">{{ student.department || '—' }}</td>
            <td class="px-4 py-3.5 text-sm lg:px-5">
              <span
                :class="[
                  'inline-flex items-center px-2.5 py-1 text-xs font-semibold uppercase tracking-[0.06em]',
                  student.is_active ? 'border border-[color:rgba(45,90,61,0.22)] bg-[color:var(--lib-accent-soft)] text-[color:var(--lib-accent-warm)]' : 'border border-[color:var(--lib-border-strong)] bg-[color:var(--lib-surface-inset)] text-[color:var(--lib-ink-muted)]',
                ]"
                style="font-family: var(--lib-font-ui); border-radius: 2px;"
              >
                {{ student.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td class="px-4 py-3.5 text-right text-sm font-medium lg:px-5">
              <div class="flex items-center justify-end gap-2">
                <button
                  @click="downloadIdCard(student.id)"
                  :disabled="downloadingIds.has(student.id)"
                  class="px-3 py-1.5 text-xs font-semibold transition disabled:opacity-50"
                  style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); color: var(--lib-ink-mid);"
                  title="Download ID Card"
                >
                  {{ downloadingIds.has(student.id) ? '⏳' : '📥' }}
                </button>
                <button
                  @click="editStudent(student.id)"
                  class="px-3 py-1.5 text-xs font-semibold transition"
                  style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); color: var(--lib-ink-mid);"
                  title="Edit"
                >
                  ✏️
                </button>
                <button
                  @click="archiveWithConfirmation(student)"
                  class="px-3 py-1.5 text-xs font-semibold transition"
                  style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid rgba(192,57,43,0.30); color: #a93226;"
                  title="Archive"
                >
                  🗑️
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

