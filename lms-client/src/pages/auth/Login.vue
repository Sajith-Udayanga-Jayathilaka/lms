<script setup lang="ts">
import { ref } from "vue"
import { useRouter } from "vue-router"
import { useAuthStore } from "../../stores/authStore"
import { useTheme } from '../../composables/useTheme'

const router = useRouter()
const authStore = useAuthStore()
const { isDark, toggleTheme } = useTheme()

const email = ref("")
const password = ref("")
const loading = ref(false)
const error = ref("")

const handleLogin = async () => {
  error.value = ""
  loading.value = true
  try {
    await authStore.signIn({ email: email.value, password: password.value })
    router.push("/dashboard")
  } catch (e) {
    error.value = "Invalid login details"
  }
  loading.value = false
}
</script>

<template>
  <div class="relative min-h-screen overflow-hidden bg-[var(--lib-bg)] font-[var(--lib-font-body)] text-[var(--lib-ink)]">

    <!-- Parchment glow blobs -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
      <div class="absolute -left-24 -top-24 h-96 w-96 rounded-full opacity-40 bg-[radial-gradient(circle,var(--lib-gold-faint),transparent_70%)]"></div>
      <div class="absolute -bottom-24 -right-24 h-96 w-96 rounded-full opacity-30 bg-[radial-gradient(circle,var(--lib-accent-soft),transparent_70%)]"></div>
    </div>

    <!-- Theme toggle -->
    <button
      type="button"
      class="absolute right-6 top-6 z-20 inline-flex items-center gap-2 rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-raised)] px-4 py-2 text-xs font-semibold uppercase tracking-[0.08em] text-[var(--lib-ink-muted)] shadow-[var(--lib-shadow-sm)] transition hover:opacity-80 font-[var(--lib-font-ui)]"
      @click="toggleTheme"
    >
      <span>{{ isDark ? '☀' : '☽' }}</span>
      {{ isDark ? 'Light mode' : 'Dark mode' }}
    </button>

    <div class="relative mx-auto flex min-h-screen max-w-6xl items-center px-4 py-16 sm:px-6 lg:px-8">
      <div class="w-full overflow-hidden rounded-sm border border-[var(--lib-border)] shadow-[var(--lib-shadow-lg)] lg:grid lg:grid-cols-2">

        <!-- Left panel — library character -->
        <section class="hidden flex-col justify-between border-r border-[var(--lib-border)] bg-[linear-gradient(160deg,var(--lib-accent)_0%,#1a3528_60%,#0e1f16_100%)] p-10 lg:flex">

          <!-- Top ornament row -->
          <div>
            <div class="inline-flex items-center gap-2 rounded-sm border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.14em] text-white/85 font-[var(--lib-font-ui)]">
              ✦ Athenaeum Library System
            </div>

            <h1 class="mt-8 max-w-sm text-3xl leading-tight text-white font-[var(--lib-font-display)] font-bold tracking-[-0.02em]">
              Welcome back to your<br />
              <em class="italic text-[var(--lib-gold-light)]">reading room.</em>
            </h1>

            <p class="mt-4 max-w-xs text-sm leading-relaxed text-white/65 font-[var(--lib-font-ui)]">
              Manage your collection, patrons, and lending records — all from a single, unhurried desk.
            </p>

            <!-- Decorative rule -->
            <div class="mt-8 flex items-center gap-3 text-[var(--lib-gold)]">
              <div class="h-px flex-1 bg-[rgba(176,128,48,0.35)]"></div>
              <span class="text-[0.6rem] uppercase tracking-[0.4em] opacity-70 font-[var(--lib-font-ui)]">Est. MMXXIV</span>
              <div class="h-px flex-1 bg-[rgba(176,128,48,0.35)]"></div>
            </div>
          </div>

          <!-- Stats card -->
          <div class="rounded-sm border border-white/15 bg-white/10 p-5">
            <p class="text-xs font-semibold uppercase tracking-[0.14em] text-white/55 font-[var(--lib-font-ui)]">
              Today at a glance
            </p>
            <div class="mt-4 grid grid-cols-2 gap-4">
              <div>
                <p class="text-xs text-white/55 font-[var(--lib-font-ui)]">Volumes catalogued</p>
                <p class="mt-1 text-2xl text-white font-[var(--lib-font-display)] font-bold">12,480</p>
              </div>
              <div>
                <p class="text-xs text-white/55 font-[var(--lib-font-ui)]">Active members</p>
                <p class="mt-1 text-2xl text-white font-[var(--lib-font-display)] font-bold">1,932</p>
              </div>
            </div>
          </div>
        </section>

        <!-- Right panel — form -->
        <section class="flex items-center justify-center bg-[var(--lib-surface-raised)] p-8 sm:p-12">
          <div class="w-full max-w-sm">

            <!-- Logo mark -->
            <div class="mb-10 flex flex-col items-center gap-3 text-center">
              <div class="flex h-14 w-14 items-center justify-center rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-inset)] text-2xl font-bold text-[var(--lib-accent)] shadow-[var(--lib-shadow-book)] font-[var(--lib-font-display)]">
                𝔸
              </div>
              <div>
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[var(--lib-ink-muted)] font-[var(--lib-font-ui)]">
                  LMS Portal
                </p>
                <p class="mt-0.5 text-xl font-bold text-[var(--lib-ink)] font-[var(--lib-font-display)]">
                  Sign in
                </p>
              </div>
            </div>

            <form @submit.prevent="handleLogin" class="space-y-5">
              <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-[var(--lib-ink-mid)] font-[var(--lib-font-ui)]">
                  Email address
                </label>
                <input
                  id="email"
                  v-model="email"
                  type="email"
                  placeholder="librarian@campus.edu"
                  required
                  class="w-full rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-raised)] px-4 py-3 text-sm text-[var(--lib-ink)] outline-none transition placeholder:italic placeholder:text-[var(--lib-ink-faint)] shadow-[var(--lib-shadow-sm),inset_0_1px_3px_rgba(28,19,9,0.04)] font-[var(--lib-font-body)] focus:border-[var(--lib-accent)] focus:shadow-[var(--lib-shadow-sm),0_0_0_3px_var(--lib-accent-soft)]"
                />
              </div>

              <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-[var(--lib-ink-mid)] font-[var(--lib-font-ui)]">
                  Password
                </label>
                <input
                  id="password"
                  v-model="password"
                  type="password"
                  placeholder="Enter your password"
                  required
                  class="w-full rounded-sm border border-[var(--lib-border-strong)] bg-[var(--lib-surface-raised)] px-4 py-3 text-sm text-[var(--lib-ink)] outline-none transition placeholder:italic placeholder:text-[var(--lib-ink-faint)] shadow-[var(--lib-shadow-sm),inset_0_1px_3px_rgba(28,19,9,0.04)] font-[var(--lib-font-body)] focus:border-[var(--lib-accent)] focus:shadow-[var(--lib-shadow-sm),0_0_0_3px_var(--lib-accent-soft)]"
                />
              </div>

              <!-- Ornate divider before button -->
              <div class="my-1 flex items-center gap-3 text-[var(--lib-gold)]">
                <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
                <div class="h-[5px] w-[5px] rotate-45 bg-[var(--lib-gold-light)] opacity-60"></div>
                <div class="h-px flex-1 bg-[var(--lib-rule)]"></div>
              </div>

              <button
                :disabled="loading"
                class="w-full rounded-sm border border-[var(--lib-accent)] bg-[var(--lib-accent)] px-4 py-3 text-sm text-white shadow-[var(--lib-shadow-sm),inset_0_1px_0_rgba(255,255,255,0.08)] transition hover:-translate-y-px hover:bg-[var(--lib-accent-warm)] disabled:cursor-not-allowed disabled:opacity-60 uppercase tracking-[0.08em] font-semibold font-[var(--lib-font-ui)]"
              >
                {{ loading ? "Opening the doors…" : "Enter the library" }}
              </button>

              <p v-if="error" class="rounded-sm border border-[rgba(192,57,43,0.30)] bg-[rgba(192,57,43,0.06)] px-4 py-3 text-sm text-[#c0392b] font-[var(--lib-font-ui)]">
                ✗ {{ error }}
              </p>
            </form>

          </div>
        </section>

      </div>
    </div>
  </div>
</template>