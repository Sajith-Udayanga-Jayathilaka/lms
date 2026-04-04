<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { XMarkIcon } from '@heroicons/vue/24/outline'

const props = withDefaults(defineProps<{
  title: string
  description?: string
  size?: 'sm' | 'md' | 'lg' | 'xl' | 'full'
  dismissible?: boolean
}>(), {
  description: '',
  size: 'lg',
  dismissible: true,
})

const emit = defineEmits<{
  close: []
}>()

const sizeClasses: Record<NonNullable<typeof props.size>, string> = {
  sm: 'max-w-md',
  md: 'max-w-xl',
  lg: 'max-w-3xl',
  xl: 'max-w-5xl',
  full: 'max-w-[min(94vw,90rem)]',
}

const canScroll = ref(false)

const close = () => {
  if (props.dismissible) {
    emit('close')
  }
}

const handleKeydown = (event: KeyboardEvent) => {
  if (event.key === 'Escape') {
    close()
  }
}

watch(
  () => canScroll.value,
  (value) => {
    document.body.style.overflow = value ? 'hidden' : ''
  },
  { immediate: true }
)

onMounted(() => {
  canScroll.value = true
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  canScroll.value = false
  window.removeEventListener('keydown', handleKeydown)
  document.body.style.overflow = ''
})
</script>

<template>
  <Teleport to="body">
    <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto px-3 py-4 sm:px-4 sm:py-6 lg:px-6 lg:py-8">
      <button
        type="button"
        class="absolute inset-0"
        style="background: color-mix(in srgb, var(--lib-bg) 28%, #000 72%); backdrop-filter: blur(3px);"
        aria-label="Close modal backdrop"
        @click="close"
      />

      <div
        :class="sizeClasses[size]"
        class="relative z-10 my-auto w-full overflow-hidden rounded-[2px] border"
        style="border-color: var(--lib-border-strong); background: var(--lib-surface); box-shadow: var(--lib-shadow-lg);"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
      >
        <div class="relative flex items-start justify-between gap-4 border-b px-4 py-3.5 sm:px-5" style="border-color: var(--lib-border-strong); background: var(--lib-surface-raised);">
          <div class="pointer-events-none absolute inset-x-0 top-0 h-px" style="background: linear-gradient(90deg, transparent, var(--lib-gold-light), transparent);"></div>
          <div>
            <p
              v-if="description"
              class="text-[11px] font-semibold uppercase tracking-[0.22em]"
              style="font-family: var(--lib-font-ui); color: var(--lib-ink-muted);"
            >
              Dialog
            </p>
            <h2
              class="mt-1 text-3xl leading-tight"
              style="font-family: var(--lib-font-display); font-weight: 700; color: var(--lib-ink); letter-spacing: -0.02em;"
            >
              {{ title }}
            </h2>
            <p
              v-if="description"
              class="mt-1 text-sm leading-relaxed"
              style="font-family: var(--lib-font-body); color: var(--lib-ink-mid);"
            >
              {{ description }}
            </p>
          </div>

          <button
            v-if="dismissible"
            type="button"
            class="rounded-[2px] border p-2 transition"
            style="border-color: var(--lib-border-strong); background: var(--lib-surface-inset); color: var(--lib-ink-mid);"
            aria-label="Close modal"
            @click="close"
          >
            <XMarkIcon class="h-5 w-5" />
          </button>
        </div>

        <div
          class="max-h-[calc(100vh-8rem)] overflow-y-auto p-4 sm:p-5"
          style="background: color-mix(in srgb, var(--lib-surface-inset) 42%, var(--lib-surface-raised) 58%);"
        >
          <slot />
        </div>
      </div>
    </div>
  </Teleport>
</template>