<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { createBook, getBook, updateBook } from '../../api/books'
import BaseModal from '../../components/ui/BaseModal.vue'

const route = useRoute()
const router = useRouter()
const bookId = computed(() => Number(route.params.id))
const isEditMode = computed(() => Number.isFinite(bookId.value) && bookId.value > 0)

const form = reactive({
  title: '',
  author: '',
  isbn: '',
  published_year: '',
  quantity: '1',
  is_active: true
})

const loading = ref(false)
const loadingBook = ref(false)
const error = ref('')

const loadBookForEdit = async () => {
  if (!isEditMode.value) return
  loadingBook.value = true
  error.value = ''
  try {
    const book = await getBook(bookId.value)
    form.title = book.title
    form.author = book.author
    form.isbn = book.isbn ?? ''
    form.published_year = book.published_year ? String(book.published_year) : ''
    form.quantity = String(book.quantity ?? 0)
    form.is_active = book.is_active
  } catch {
    error.value = 'Unable to load book details.'
  } finally {
    loadingBook.value = false
  }
}

loadBookForEdit()

const submit = async () => {
  error.value = ''
  loading.value = true
  try {
    const payload = {
      title: form.title,
      author: form.author,
      isbn: form.isbn || null,
      published_year: form.published_year ? Number(form.published_year) : null,
      quantity: Number(form.quantity || 0),
      is_active: form.is_active
    }
    if (isEditMode.value) {
      await updateBook(bookId.value, payload)
    } else {
      await createBook(payload)
    }
    await router.push('/books')
  } catch {
    error.value = isEditMode.value
      ? 'Failed to update book. Please check your data and try again.'
      : 'Failed to register book. Please check your data and try again.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <BaseModal
    :title="isEditMode ? 'Edit Book' : 'Register New Book'"
    :description="isEditMode ? 'Update book details in your catalogue.' : 'Add a new volume to your library catalogue.'"
    size="md"
    @close="router.push('/books')"
  >
    <!-- Loading skeleton -->
    <div
      v-if="loadingBook"
      class="p-5 text-sm italic"
      style="
        font-family: var(--lib-font-ui);
        border-radius: 2px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-inset);
        color: var(--lib-ink-muted);
      "
    >
      Retrieving book details…
    </div>

    <form v-else class="space-y-5" @submit.prevent="submit">

      <!-- ── Ornate rule ───────────────────────────── -->
      <div class="flex items-center gap-3">
        <div class="h-px flex-1" style="background: var(--lib-rule);"></div>
        <div style="width:5px;height:5px;background:var(--lib-gold-light);transform:rotate(45deg);opacity:0.6;"></div>
        <div class="h-px flex-1" style="background: var(--lib-rule);"></div>
      </div>

      <!-- ── Fields grid ───────────────────────────── -->
      <div class="grid gap-4 sm:grid-cols-2">

        <!-- Title — full width -->
        <div class="sm:col-span-2">
          <label
            for="title"
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Title
          </label>
          <input
            id="title"
            v-model="form.title"
            type="text"
            required
            placeholder="e.g. Atomic Habits"
            class="w-full px-4 py-2.5 text-sm outline-none transition-all"
            style="
              font-family: var(--lib-font-body);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-raised);
              color: var(--lib-ink);
              box-shadow: var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04);
            "
            @focus="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-accent)'; el.style.boxShadow='var(--lib-shadow-sm), 0 0 0 3px var(--lib-accent-soft)' }"
            @blur="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-border-strong)'; el.style.boxShadow='var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04)' }"
          />
        </div>

        <!-- Author -->
        <div>
          <label
            for="author"
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Author
          </label>
          <input
            id="author"
            v-model="form.author"
            type="text"
            required
            placeholder="e.g. James Clear"
            class="w-full px-4 py-2.5 text-sm outline-none transition-all"
            style="
              font-family: var(--lib-font-body);
              font-style: italic;
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-raised);
              color: var(--lib-ink);
              box-shadow: var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04);
            "
            @focus="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-accent)'; el.style.boxShadow='var(--lib-shadow-sm), 0 0 0 3px var(--lib-accent-soft)' }"
            @blur="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-border-strong)'; el.style.boxShadow='var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04)' }"
          />
        </div>

        <!-- ISBN -->
        <div>
          <label
            for="isbn"
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            ISBN
            <span class="ml-1 normal-case" style="font-weight: 400; letter-spacing: 0; color: var(--lib-ink-faint);">optional</span>
          </label>
          <input
            id="isbn"
            v-model="form.isbn"
            type="text"
            placeholder="978-0735211292"
            class="w-full px-4 py-2.5 text-sm outline-none transition-all"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-raised);
              color: var(--lib-ink);
              box-shadow: var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04);
            "
            @focus="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-accent)'; el.style.boxShadow='var(--lib-shadow-sm), 0 0 0 3px var(--lib-accent-soft)' }"
            @blur="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-border-strong)'; el.style.boxShadow='var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04)' }"
          />
        </div>

        <!-- Published Year -->
        <div>
          <label
            for="published_year"
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Published Year
          </label>
          <input
            id="published_year"
            v-model="form.published_year"
            type="number"
            min="1000"
            max="9999"
            placeholder="2018"
            class="w-full px-4 py-2.5 text-sm outline-none transition-all"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-raised);
              color: var(--lib-ink);
              box-shadow: var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04);
            "
            @focus="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-accent)'; el.style.boxShadow='var(--lib-shadow-sm), 0 0 0 3px var(--lib-accent-soft)' }"
            @blur="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-border-strong)'; el.style.boxShadow='var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04)' }"
          />
        </div>

        <!-- Quantity -->
        <div>
          <label
            for="quantity"
            class="mb-1.5 block text-xs font-semibold uppercase"
            style="font-family: var(--lib-font-ui); letter-spacing: 0.12em; color: var(--lib-ink-muted);"
          >
            Quantity
          </label>
          <input
            id="quantity"
            v-model="form.quantity"
            type="number"
            min="0"
            placeholder="1"
            class="w-full px-4 py-2.5 text-sm outline-none transition-all"
            style="
              font-family: var(--lib-font-ui);
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              background: var(--lib-surface-raised);
              color: var(--lib-ink);
              box-shadow: var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04);
            "
            @focus="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-accent)'; el.style.boxShadow='var(--lib-shadow-sm), 0 0 0 3px var(--lib-accent-soft)' }"
            @blur="(e) => { const el = e.target as HTMLElement; el.style.borderColor='var(--lib-border-strong)'; el.style.boxShadow='var(--lib-shadow-sm), inset 0 1px 3px rgba(28,19,9,0.04)' }"
          />
        </div>

        <!-- Active toggle -->
        <div class="flex items-center gap-3 pt-6">
          <!-- Custom checkbox -->
          <button
            type="button"
            class="relative flex h-5 w-5 flex-shrink-0 items-center justify-center transition-all"
            style="
              border-radius: 2px;
              border: 1px solid var(--lib-border-strong);
              cursor: pointer;
            "
            :style="form.is_active
              ? 'background: var(--lib-accent); border-color: var(--lib-accent);'
              : 'background: var(--lib-surface-raised);'"
            @click="form.is_active = !form.is_active"
          >
            <svg
              v-if="form.is_active"
              class="h-3 w-3 text-white"
              viewBox="0 0 12 12"
              fill="none"
              stroke="currentColor"
              stroke-width="2"
              stroke-linecap="round"
              stroke-linejoin="round"
            >
              <polyline points="2,6 5,9 10,3" />
            </svg>
          </button>
          <label
            class="text-sm cursor-pointer select-none"
            style="font-family: var(--lib-font-ui); color: var(--lib-ink-mid);"
            @click="form.is_active = !form.is_active"
          >
            Mark as Active
          </label>
        </div>
      </div>

      <!-- ── Error message ─────────────────────────── -->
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

      <!-- ── Footer actions ────────────────────────── -->
      <div
        class="flex justify-end gap-3 pt-4"
        style="border-top: 1px solid var(--lib-border);"
      >
        <!-- Cancel -->
        <button
          type="button"
          class="px-4 py-2.5 text-xs font-semibold transition"
          style="
            font-family: var(--lib-font-ui);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border-radius: 2px;
            border: 1px solid var(--lib-border-strong);
            background: transparent;
            color: var(--lib-ink-muted);
            cursor: pointer;
          "
          @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-surface-inset)'"
          @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'transparent'"
          @click="router.push('/books')"
        >
          Cancel
        </button>

        <!-- Submit -->
        <button
          type="submit"
          :disabled="loading"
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
          @mouseenter="(e) => { if (!loading) (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-warm)' }"
          @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent)'"
        >
          {{ loading ? 'Saving…' : (isEditMode ? 'Update Book' : 'Register Book') }}
        </button>
      </div>

    </form>
  </BaseModal>
</template>