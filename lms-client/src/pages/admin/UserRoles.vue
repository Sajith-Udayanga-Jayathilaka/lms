<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getAssignableRoles, getManagedUsers, updateUserRole } from '../../api/users'
import { useAuthStore } from '../../stores/authStore'
import type { ManagedUser, Role } from '../../types/rbac'

const router = useRouter()
const authStore = useAuthStore()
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
        ✦ Administration
      </p>
      <h1
        class="mt-2 text-3xl sm:text-4xl"
        style="font-family: var(--lib-font-display); font-weight: 700; color: var(--lib-ink); letter-spacing: -0.02em;"
      >
        User Roles
      </h1>
      <p
        class="mt-1.5 max-w-xl text-sm leading-relaxed"
        style="font-family: var(--lib-font-ui); font-style: italic; color: var(--lib-ink-muted);"
      >
        Assign and maintain role access for staff members.
      </p>

      <button
        v-if="authStore.user?.roles?.includes('admin')"
        type="button"
        class="mt-4 px-5 py-2.5 text-xs font-semibold text-white transition"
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
        @click="router.push('/admin/users/create')"
      >
        + Add System User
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
        Loading users and role assignments...
      </div>

      <div
        v-else-if="users.length === 0"
        class="p-6 text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        No users found in the system.
      </div>

      <table v-else class="min-w-full border-collapse">
        <thead>
          <tr style="border-bottom: 1px solid var(--lib-rule); background: rgba(176,128,48,0.04);">
            <th
              v-for="col in ['User', 'Email', 'Status', 'Role']"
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
            v-for="user in users"
            :key="user.id"
            class="transition-colors"
            style="border-bottom: 1px solid var(--lib-border);"
            @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-subtle)'"
            @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'transparent'"
          >
            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-display); font-weight: 600; color: var(--lib-ink);"
            >
              {{ user.name }}
            </td>

            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
            >
              {{ user.email }}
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
                :style="user.is_active
                  ? 'border: 1px solid rgba(45,90,61,0.22); background: var(--lib-accent-soft); color: var(--lib-accent-warm);'
                  : 'border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink-muted);'
                "
              >
                {{ user.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>

            <td class="px-4 py-3.5 text-sm lg:px-5">
              <select
                class="w-52 px-3 py-2 text-sm transition"
                style="
                  font-family: var(--lib-font-ui);
                  border-radius: 2px;
                  border: 1px solid var(--lib-border-strong);
                  background: var(--lib-surface-inset);
                  color: var(--lib-ink);
                  outline: none;
                "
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
  </section>
</template>
