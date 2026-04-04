<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getAssignableRoles, getManagedUsers, updateUserRole } from '../../api/users'
import type { ManagedUser, Role } from '../../types/rbac'
import BaseModal from '../../components/ui/BaseModal.vue'

const router = useRouter()
const users = ref<ManagedUser[]>([])
const roles = ref<Role[]>([])
const loading = ref(false)
const updatingUserId = ref<number | null>(null)
const error = ref('')

const loadData = async () => {
  loading.value = true
  error.value = ''

  try {
    const [usersData, rolesData] = await Promise.all([getManagedUsers(), getAssignableRoles()])
    users.value = usersData
    roles.value = rolesData
  } catch {
    error.value = 'Unable to load user role management data.'
  } finally {
    loading.value = false
  }
}

const assignRole = async (userId: number, roleId: number) => {
  updatingUserId.value = userId
  error.value = ''

  try {
    const updated = await updateUserRole(userId, roleId)
    const index = users.value.findIndex((u) => u.id === userId)

    if (index >= 0) {
      users.value[index] = updated
    }
  } catch {
    error.value = 'Role update failed. Please try again.'
  } finally {
    updatingUserId.value = null
  }
}

const onRoleChange = (userId: number, event: Event) => {
  const target = event.target as HTMLSelectElement
  const selectedRoleId = Number(target.value)

  if (!selectedRoleId) {
    return
  }

  assignRole(userId, selectedRoleId)
}

onMounted(loadData)
</script>

<template>
  <BaseModal
    title="User Role Management"
    description="Assign a role to each user in your organization."
    size="xl"
    @close="router.push('/dashboard')"
  >
    <div v-if="loading" class="p-2 text-sm text-[color:var(--app-muted)]">Loading users...</div>
    <div v-else-if="error" class="p-2 text-sm text-red-600 dark:text-red-300">{{ error }}</div>
    <div v-else-if="users.length === 0" class="p-2 text-sm text-[color:var(--app-muted)]">No users found.</div>

    <div v-else class="overflow-hidden rounded-[1.5rem] border border-[color:var(--app-border)] bg-[color:var(--app-surface-strong)]/70">
      <table class="min-w-full divide-y divide-[color:var(--app-border)]">
        <thead class="bg-black/5 dark:bg-white/5">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-muted)]">User</th>
            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-muted)]">Email</th>
            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-muted)]">Status</th>
            <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-[color:var(--app-muted)]">Role</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[color:var(--app-border)] bg-transparent">
          <tr v-for="user in users" :key="user.id" class="transition hover:bg-black/5 dark:hover:bg-white/5">
            <td class="px-6 py-4 text-sm font-semibold text-[color:var(--app-text)]">{{ user.name }}</td>
            <td class="px-6 py-4 text-sm text-[color:var(--app-muted)]">{{ user.email }}</td>
            <td class="px-6 py-4 text-sm">
              <span
                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                :class="user.is_active ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-slate-500/10 text-slate-600 dark:text-slate-300'"
              >
                {{ user.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>
            <td class="px-6 py-4 text-sm text-[color:var(--app-muted)]">
              <select
                class="w-52 rounded-2xl border border-[color:var(--app-border)] bg-[color:var(--app-surface-strong)]/80 px-3 py-2 text-sm text-[color:var(--app-text)] outline-none transition focus:border-[color:var(--app-accent)] focus:ring-4 focus:ring-teal-500/15 dark:bg-slate-950/40"
                :disabled="updatingUserId === user.id"
                :value="user.roles[0]?.id || ''"
                @change="onRoleChange(user.id, $event)"
              >
                <option disabled value="">Select role</option>
                <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.label }}</option>
              </select>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </BaseModal>
</template>
