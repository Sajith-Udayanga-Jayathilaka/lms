import { computed, ref } from 'vue'

export type ThemeMode = 'light' | 'dark'

const THEME_STORAGE_KEY = 'lms_theme'
const theme = ref<ThemeMode>('light')

const isBrowser = typeof window !== 'undefined'

export const resolveInitialTheme = (): ThemeMode => {
  if (!isBrowser) {
    return 'light'
  }

  const storedTheme = window.localStorage.getItem(THEME_STORAGE_KEY)

  if (storedTheme === 'light' || storedTheme === 'dark') {
    return storedTheme
  }

  return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export const applyTheme = (value: ThemeMode) => {
  theme.value = value

  if (!isBrowser) {
    return
  }

  window.localStorage.setItem(THEME_STORAGE_KEY, value)
  document.documentElement.classList.toggle('dark', value === 'dark')
  document.documentElement.style.colorScheme = value
}

export const useTheme = () => {
  const isDark = computed(() => theme.value === 'dark')

  const toggleTheme = () => {
    applyTheme(isDark.value ? 'light' : 'dark')
  }

  return {
    theme,
    isDark,
    setTheme: applyTheme,
    toggleTheme,
  }
}