<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../../stores/authStore'
import {
  archiveBook,
  downloadAllBookBarcodes,
  downloadBookAllCopiesBarcodes,
  downloadBookSelectedCopyBarcode,
  getBooks,
} from '../../api/books'
import type { Book } from '../../types/book'

const router = useRouter()
const authStore = useAuthStore()
const books = ref<Book[]>([])
const loading = ref(false)
const archivingId = ref<number | null>(null)
const printingAllBooks = ref(false)
const printingBookId = ref<number | null>(null)
const printingCopyId = ref<number | null>(null)
const error = ref('')

const loadBooks = async () => {
  loading.value = true
  error.value = ''
  try {
    books.value = await getBooks()
  } catch {
    error.value = 'Unable to load books right now.'
  } finally {
    loading.value = false
  }
}

const editBook = (bookId: number) => router.push(`/books/${bookId}/edit`)

const archive = async (bookId: number) => {
  if (!window.confirm('Archive this book? It will be removed from active lists.')) return
  archivingId.value = bookId
  error.value = ''
  try {
    await archiveBook(bookId)
    await loadBooks()
  } catch {
    error.value = 'Unable to archive this book right now.'
  } finally {
    archivingId.value = null
  }
}

const printAllBooks = async () => {
  printingAllBooks.value = true
  error.value = ''
  try {
    await downloadAllBookBarcodes()
  } catch {
    error.value = 'Unable to generate all books barcode PDF right now.'
  } finally {
    printingAllBooks.value = false
  }
}

const printBookAllCopies = async (bookId: number) => {
  printingBookId.value = bookId
  error.value = ''
  try {
    await downloadBookAllCopiesBarcodes(bookId)
  } catch {
    error.value = 'Unable to generate this book barcode PDF right now.'
  } finally {
    printingBookId.value = null
  }
}

const printBookSelectedCopy = async (book: Book) => {
  const copies = book.copies ?? []
  if (copies.length === 0) {
    error.value = 'This book has no copies available for barcode printing.'
    return
  }

  const optionsText = copies
    .map((copy) => `${copy.id}: ${copy.barcode}`)
    .join('\n')

  const selectedCopyId = window.prompt(
    `Select copy ID to print for "${book.title}"\n\nAvailable copies:\n${optionsText}`
  )

  if (!selectedCopyId) {
    return
  }

  const parsedCopyId = Number.parseInt(selectedCopyId, 10)
  const exists = copies.some((copy) => copy.id === parsedCopyId)
  if (Number.isNaN(parsedCopyId) || !exists) {
    error.value = 'Invalid copy selected. Please enter a valid copy ID from the list.'
    return
  }

  printingCopyId.value = parsedCopyId
  error.value = ''

  try {
    await downloadBookSelectedCopyBarcode(book.id, parsedCopyId)
  } catch {
    error.value = 'Unable to generate selected copy barcode PDF right now.'
  } finally {
    printingCopyId.value = null
  }
}

onMounted(loadBooks)
</script>

<template>
  <section class="space-y-6 p-4 sm:p-6 lg:p-8" style="font-family: var(--lib-font-body);">

    <!-- ── Page header ───────────────────────────────── -->
    <div
      class="relative overflow-hidden p-5 lg:p-6"
      style="
        border-radius: 3px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-raised);
        box-shadow: var(--lib-shadow);
      "
    >
      <!-- Gold top-edge accent -->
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
            ✦ Catalogue
          </p>
          <h1
            class="mt-2 text-3xl sm:text-4xl"
            style="font-family: var(--lib-font-display); font-weight: 700; color: var(--lib-ink); letter-spacing: -0.02em;"
          >
            Books
          </h1>
          <p
            class="mt-1.5 max-w-xl text-sm leading-relaxed"
            style="font-family: var(--lib-font-ui); font-style: italic; color: var(--lib-ink-muted);"
          >
            Browse and manage every volume in your collection.
          </p>
        </div>

        <button
          v-if="authStore.hasAnyPermission(['issues.view', 'issues.create', 'issues.return'])"
          type="button"
          class="self-start px-5 py-2.5 text-xs font-semibold text-white transition lg:self-auto"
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
          @click="router.push('/books/create')"
        >
          + Register Book
        </button>

        <button
          type="button"
          class="self-start px-5 py-2.5 text-xs font-semibold text-white transition lg:self-auto"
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
          @click="router.push('/issues')"
        >
          Issue Book
        </button>

        <button
          type="button"
          :disabled="printingAllBooks"
          class="self-start px-5 py-2.5 text-xs font-semibold text-white transition lg:self-auto"
          style="
            font-family: var(--lib-font-ui);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border-radius: 2px;
            border: 1px solid var(--lib-gold);
            background: var(--lib-gold);
            box-shadow: var(--lib-shadow-sm);
            cursor: pointer;
          "
          @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = '#8f651e'"
          @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-gold)'"
          @click="printAllBooks"
        >
          {{ printingAllBooks ? 'Generating…' : 'Print All Barcodes' }}
        </button>
      </div>
    </div>

    <!-- ── Error ─────────────────────────────────────── -->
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

    <!-- ── Table card ─────────────────────────────────── -->
    <div
      class="overflow-hidden"
      style="
        border-radius: 3px;
        border: 1px solid var(--lib-border);
        background: var(--lib-surface-raised);
        box-shadow: var(--lib-shadow);
      "
    >
      <!-- Loading -->
      <div
        v-if="loading"
        class="p-6 text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        Consulting the catalogue…
      </div>

      <!-- Empty -->
      <div
        v-else-if="books.length === 0"
        class="p-6 text-sm italic"
        style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
      >
        No books found in the collection.
      </div>

      <!-- Table -->
      <table v-else class="min-w-full border-collapse">
        <thead>
          <tr style="border-bottom: 1px solid var(--lib-rule); background: rgba(176,128,48,0.04);">
            <th
              v-for="col in ['ID','Title','Author','ISBN','Year','Qty','Status','Actions']"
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
            v-for="book in books"
            :key="book.id"
            class="transition-colors"
            style="border-bottom: 1px solid var(--lib-border);"
            @mouseenter="(e) => (e.currentTarget as HTMLElement).style.background = 'var(--lib-accent-subtle)'"
            @mouseleave="(e) => (e.currentTarget as HTMLElement).style.background = 'transparent'"
          >
            <!-- ID -->
            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-ui); color: var(--lib-ink-faint);"
            >
              {{ book.id }}
            </td>

            <!-- Title -->
            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-display); font-weight: 600; color: var(--lib-ink);"
            >
              {{ book.title }}
            </td>

            <!-- Author -->
            <td
              class="px-4 py-3.5 text-sm italic lg:px-5"
              style="font-family: var(--lib-font-body); color: var(--lib-ink-mid);"
            >
              {{ book.author }}
            </td>

            <!-- ISBN -->
            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
            >
              {{ book.isbn || '—' }}
            </td>

            <!-- Year -->
            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
            >
              {{ book.published_year || '—' }}
            </td>

            <!-- Qty -->
            <td
              class="px-4 py-3.5 text-sm lg:px-5"
              style="font-family: var(--lib-font-display); font-weight: 600; color: var(--lib-ink);"
            >
              {{ book.quantity ?? 0 }}
            </td>

            <!-- Status badge -->
            <td class="px-4 py-3.5 text-sm lg:px-5">
              <span
                class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold"
                style="
                  font-family: var(--lib-font-ui);
                  letter-spacing: 0.08em;
                  text-transform: uppercase;
                  border-radius: 2px;
                "
                :style="book.is_active
                  ? 'border: 1px solid rgba(45,90,61,0.22); background: var(--lib-accent-soft); color: var(--lib-accent-warm);'
                  : 'border: 1px solid var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink-muted);'
                "
              >
                {{ book.is_active ? 'Active' : 'Inactive' }}
              </span>
            </td>

            <!-- Actions -->
            <td class="px-4 py-3.5 lg:px-5">
              <div class="flex flex-wrap items-center gap-2">
                <!-- Edit -->
                <button
                  type="button"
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
                  @click="editBook(book.id)"
                >
                  Edit
                </button>

                <button
                  type="button"
                  :disabled="printingBookId === book.id"
                  class="px-3 py-1.5 text-xs font-semibold transition"
                  style="
                    font-family: var(--lib-font-ui);
                    letter-spacing: 0.06em;
                    text-transform: uppercase;
                    border-radius: 2px;
                    border: 1px solid var(--lib-gold);
                    background: rgba(176,128,48,0.08);
                    color: #7f5a1d;
                    cursor: pointer;
                  "
                  @mouseenter="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'rgba(176,128,48,0.16)' }"
                  @mouseleave="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'rgba(176,128,48,0.08)' }"
                  @click="printBookAllCopies(book.id)"
                >
                  {{ printingBookId === book.id ? 'Generating…' : 'Print All Copies' }}
                </button>

                <button
                  type="button"
                  :disabled="printingCopyId !== null"
                  class="px-3 py-1.5 text-xs font-semibold transition"
                  style="
                    font-family: var(--lib-font-ui);
                    letter-spacing: 0.06em;
                    text-transform: uppercase;
                    border-radius: 2px;
                    border: 1px solid var(--lib-border-strong);
                    background: var(--lib-surface-inset);
                    color: var(--lib-ink-mid);
                    cursor: pointer;
                  "
                  @mouseenter="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'var(--lib-accent-subtle)' }"
                  @mouseleave="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'var(--lib-surface-inset)' }"
                  @click="printBookSelectedCopy(book)"
                >
                  {{ printingCopyId !== null ? 'Generating…' : 'Print Selected Copy' }}
                </button>

                <!-- Archive -->
                <button
                  type="button"
                  :disabled="archivingId === book.id"
                  class="px-3 py-1.5 text-xs font-semibold transition"
                  style="
                    font-family: var(--lib-font-ui);
                    letter-spacing: 0.06em;
                    text-transform: uppercase;
                    border-radius: 2px;
                    border: 1px solid rgba(192,57,43,0.28);
                    background: transparent;
                    color: #a93226;
                    cursor: pointer;
                  "
                  @mouseenter="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'rgba(192,57,43,0.06)' }"
                  @mouseleave="(e) => { const el = e.currentTarget as HTMLElement; el.style.background = 'transparent' }"
                  @click="archive(book.id)"
                >
                  {{ archivingId === book.id ? 'Archiving…' : 'Archive' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

  </section>
</template>