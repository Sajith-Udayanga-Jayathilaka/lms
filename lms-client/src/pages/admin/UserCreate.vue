<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { createManagedUser, getAssignableRoles } from '../../api/users'
import { useAuthStore } from '../../stores/authStore'
import type { Role } from '../../types/rbac'

const router = useRouter()
const authStore = useAuthStore()

const loadingRoles = ref(false)
const submitting = ref(false)
const roles = ref<Role[]>([])
const error = ref('')
const success = ref('')

const form = ref({
  name: '',
  email: '',
  password: '',
  role_id: '',
  is_active: true,
})

const isAdmin = () => authStore.user?.roles?.includes('admin') ?? false

const loadRoles = async () => {
  loadingRoles.value = true
  error.value = ''

  try {
    roles.value = await getAssignableRoles()
  } catch {
    error.value = 'Unable to load assignable roles right now.'
  } finally {
    loadingRoles.value = false
  }
}

const submit = async () => {
  if (!isAdmin()) {
    error.value = 'Only admins can add system users.'
    return
  }

  if (!form.value.name || !form.value.email || !form.value.password || !form.value.role_id) {
    error.value = 'Please complete all required fields.'
    success.value = ''
    return
  }

  submitting.value = true
  error.value = ''
  success.value = ''

  try {
    await createManagedUser({
      name: form.value.name,
      email: form.value.email,
      password: form.value.password,
      role_id: Number(form.value.role_id),
      is_active: form.value.is_active,
    })

    success.value = 'System user created successfully.'
    form.value = {
      name: '',
      email: '',
      password: '',
      role_id: '',
      is_active: true,
    }
  } catch (err: unknown) {
    const message = (err as { response?: { data?: { message?: string } } })?.response?.data?.message
    error.value = message || 'Unable to create user right now.'
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  if (!isAdmin()) {
    error.value = 'Only admins can add system users.'
    return
  }

  await loadRoles()
})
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

      <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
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
            Add System User
          </h1>
          <p
            class="mt-1.5 max-w-xl text-sm leading-relaxed"
            style="font-family: var(--lib-font-ui); font-style: italic; color: var(--lib-ink-muted);"
          >
            Create a new system account and assign an access role. Admin only.
          </p>
        </div>

        <button
          type="button"
          class="self-start px-5 py-2.5 text-xs font-semibold text-white transition lg:self-auto"
          style="
            font-family: var(--lib-font-ui);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border-radius: 2px;
            border: 1px solid var(--lib-border-strong);
            background: var(--lib-surface-inset);
            color: var(--lib-ink);
            cursor: pointer;
          "
          @click="router.push('/admin/users')"
        >
          Back To User Roles
        </button>
      </div>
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
      class="p-5 lg:p-6"
      style="
        border-radius: 3px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-raised);
        box-shadow: var(--lib-shadow);
      "
    >
      <div
        v-if="loadingRoles"
        class="text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        Loading role options...
      </div>

      <form v-else class="grid gap-4 md:grid-cols-2" @submit.prevent="submit">
        <div>
          <label class="mb-1.5 block text-xs font-semibold uppercase" style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);">
            Name
          </label>
          <input
            v-model="form.name"
            type="text"
            class="w-full px-3 py-2 text-sm"
            style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink);"
            placeholder="User full name"
          />
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold uppercase" style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);">
            Email
          </label>
          <input
            v-model="form.email"
            type="email"
            class="w-full px-3 py-2 text-sm"
            style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink);"
            placeholder="user@example.com"
          />
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold uppercase" style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);">
            Password
          </label>
          <input
            v-model="form.password"
            type="password"
            class="w-full px-3 py-2 text-sm"
            style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink);"
            placeholder="Minimum 8 characters"
          />
        </div>

        <div>
          <label class="mb-1.5 block text-xs font-semibold uppercase" style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);">
            Role
          </label>
          <select
            v-model="form.role_id"
            class="w-full px-3 py-2 text-sm"
            style="font-family: var(--lib-font-ui); border-radius: 2px; border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink);"
          >
            <option disabled value="">Select role</option>
            <option v-for="role in roles" :key="role.id" :value="String(role.id)">
              {{ role.label }}
            </option>
          </select>
        </div>

        <label class="inline-flex items-center gap-2 text-sm md:col-span-2" style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);">
          <input v-model="form.is_active" type="checkbox" style="accent-color: var(--lib-accent);" />
          User is active
        </label>

        <div class="md:col-span-2 flex justify-end">
          <button
            type="submit"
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
          >
            {{ submitting ? 'Creating...' : 'Create User' }}
          </button>
        </div>
      </form>
    </div>
  </section>
</template>
