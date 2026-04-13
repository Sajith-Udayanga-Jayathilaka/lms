<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { getPermissions, getRoles, syncRolePermissions } from '../../api/roles'
import type { Permission, RoleWithPermissions } from '../../types/rbac'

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
        Role Permissions
      </h1>
      <p
        class="mt-1.5 max-w-xl text-sm leading-relaxed"
        style="font-family: var(--lib-font-ui); font-style: italic; color: var(--lib-ink-muted);"
      >
        Configure what each role can access across the library system.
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
        Loading roles and permissions...
      </div>

      <div v-else class="p-4 sm:p-6">
        <div class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          <label
            class="text-sm font-semibold"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.06em; text-transform: uppercase; color: var(--lib-ink-muted);"
          >
            Select Role
          </label>
          <select
            class="w-full max-w-xs px-3 py-2 text-sm transition"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-inset);
              color: var(--lib-ink);
              outline: none;
            "
            :value="selectedRoleId || ''"
            @change="onRoleSelect($event)"
          >
            <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.label }}</option>
          </select>
        </div>

        <div class="mb-4 h-px" style="background: var(--lib-rule);"></div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          <label
            v-for="permission in permissions"
            :key="permission.id"
            class="flex items-start gap-3 p-4 transition"
            style="
              border-radius: 2px;
              border: 1px solid var(--lib-border);
              background: var(--lib-surface-inset);
            "
            @mouseenter="(e) => (e.currentTarget as HTMLElement).style.borderColor = 'var(--lib-accent)'"
            @mouseleave="(e) => (e.currentTarget as HTMLElement).style.borderColor = 'var(--lib-border)'"
          >
            <input
              v-model="selectedPermissionIds"
              type="checkbox"
              :value="permission.id"
              class="mt-0.5 h-4 w-4"
              style="accent-color: var(--lib-accent);"
            />
            <div>
              <p
                class="text-sm"
                style="font-family: var(--lib-font-display); font-weight: 600; color: var(--lib-ink);"
              >
                {{ permission.label }}
              </p>
              <p
                class="text-xs"
                style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
              >
                {{ permission.name }}
              </p>
            </div>
          </label>
        </div>

        <p
          v-if="success"
          class="mt-4 px-4 py-3 text-sm"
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

        <div class="mt-6 flex justify-end">
          <button
            type="button"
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
            :disabled="saving"
            @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-warm)'"
            @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent)'"
            @click="savePermissions"
          >
            {{ saving ? 'Saving...' : 'Save Permissions' }}
          </button>
        </div>
      </div>
    </div>
  </section>
</template>
