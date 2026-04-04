<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getPermissions, getRoles, syncRolePermissions } from '../../api/roles'
import type { Permission, RoleWithPermissions } from '../../types/rbac'
import BaseModal from '../../components/ui/BaseModal.vue'

const router = useRouter()
const roles = ref<RoleWithPermissions[]>([])
const permissions = ref<Permission[]>([])
const selectedRoleId = ref<number | null>(null)
const selectedPermissionIds = ref<number[]>([])
const loading = ref(false)
const saving = ref(false)
const error = ref('')
const success = ref('')

const selectedRole = () => roles.value.find((role) => role.id === selectedRoleId.value) ?? null

const initializeSelection = () => {
  if (!roles.value.length) {
    selectedRoleId.value = null
    selectedPermissionIds.value = []
    return
  }

  if (!selectedRoleId.value) {
    selectedRoleId.value = roles.value[0].id
  }

  const role = selectedRole()
  selectedPermissionIds.value = role ? role.permissions.map((permission) => permission.id) : []
}

const loadData = async () => {
  loading.value = true
  error.value = ''

  try {
    const [rolesData, permissionsData] = await Promise.all([getRoles(), getPermissions()])
    roles.value = rolesData
    permissions.value = permissionsData
    initializeSelection()
  } catch {
    error.value = 'Unable to load role permission data.'
  } finally {
    loading.value = false
  }
}

const changeRole = (roleId: number) => {
  selectedRoleId.value = roleId
  const role = selectedRole()
  selectedPermissionIds.value = role ? role.permissions.map((permission) => permission.id) : []
  success.value = ''
}

const onRoleSelect = (event: Event) => {
  const target = event.target as HTMLSelectElement
  const roleId = Number(target.value)

  if (!roleId) {
    return
  }

  changeRole(roleId)
}

const savePermissions = async () => {
  if (!selectedRoleId.value) {
    return
  }

  saving.value = true
  error.value = ''
  success.value = ''

  try {
    const updated = await syncRolePermissions(selectedRoleId.value, selectedPermissionIds.value)
    const index = roles.value.findIndex((role) => role.id === updated.id)

    if (index >= 0) {
      roles.value[index] = updated
    }

    success.value = 'Role permissions updated successfully.'
  } catch {
    error.value = 'Failed to update role permissions.'
  } finally {
    saving.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <BaseModal
    title="Role Permissions"
    description="Configure what each role can access in the system."
    size="xl"
    @close="router.push('/dashboard')"
  >
    <div v-if="loading" class="text-sm text-[color:var(--app-muted)]">Loading roles and permissions...</div>
      <div v-else>
        <div class="mb-5">
          <label class="mb-1.5 block text-sm font-semibold text-[color:var(--app-text)]">Select role</label>
          <select
            class="w-full max-w-xs rounded-2xl border border-[color:var(--app-border)] bg-[color:var(--app-surface-strong)]/80 px-3 py-2 text-sm text-[color:var(--app-text)] outline-none transition focus:border-[color:var(--app-accent)] focus:ring-4 focus:ring-teal-500/15 dark:bg-slate-950/40"
            :value="selectedRoleId || ''"
            @change="onRoleSelect($event)"
          >
            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.label }}</option>
          </select>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          <label
            v-for="permission in permissions"
            :key="permission.id"
            class="flex items-start gap-3 rounded-2xl border border-[color:var(--app-border)] bg-[color:var(--app-surface-strong)]/70 p-4 transition hover:border-[color:var(--app-accent)] dark:bg-slate-950/35"
          >
            <input
              v-model="selectedPermissionIds"
              type="checkbox"
              :value="permission.id"
              class="mt-0.5 h-4 w-4 rounded border-[color:var(--app-border)] text-[color:var(--app-accent)] focus:ring-[color:var(--app-accent)]"
            />
            <div>
              <p class="text-sm font-semibold text-[color:var(--app-text)]">{{ permission.label }}</p>
              <p class="text-xs text-[color:var(--app-muted)]">{{ permission.name }}</p>
            </div>
          </label>
        </div>

        <p v-if="error" class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-950/30 dark:text-red-300">{{ error }}</p>
        <p v-if="success" class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-900/40 dark:bg-emerald-950/30 dark:text-emerald-300">{{ success }}</p>

        <div class="mt-6 flex justify-end">
          <button
            type="button"
            class="rounded-2xl bg-[color:var(--app-accent)] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[color:var(--app-accent-strong)] disabled:cursor-not-allowed disabled:opacity-60"
            :disabled="saving"
            @click="savePermissions"
          >
            {{ saving ? 'Saving...' : 'Save Permissions' }}
          </button>
        </div>
      </div>
  </BaseModal>
</template>
