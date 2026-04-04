import { ref } from 'vue'
import { defineStore } from 'pinia'
import { getUser, login, logout, type LoginData } from '../api/auth'
import { AUTH_TOKEN_KEY } from '../api/http'
import type { AuthUser } from '../types/auth'

const AUTH_STORAGE_KEY = 'lms_authenticated'

export const useAuthStore = defineStore('auth', () => {
  const authToken = ref(localStorage.getItem(AUTH_TOKEN_KEY))
  const user = ref<AuthUser | null>(null)
  const isAuthenticated = ref(!!authToken.value || localStorage.getItem(AUTH_STORAGE_KEY) === 'true')
  const isLoadingUser = ref(false)

  const setAuthenticated = (value: boolean) => {
    isAuthenticated.value = value
    localStorage.setItem(AUTH_STORAGE_KEY, value ? 'true' : 'false')
  }

  const setToken = (token: string | null) => {
    authToken.value = token

    if (token) {
      localStorage.setItem(AUTH_TOKEN_KEY, token)
      return
    }

    localStorage.removeItem(AUTH_TOKEN_KEY)
  }

  const clearSession = () => {
    user.value = null
    setToken(null)
    setAuthenticated(false)
  }

  const fetchUser = async () => {
    isLoadingUser.value = true

    try {
      const response = await getUser()
      const payload = response.data?.data ?? response.data

      user.value = payload as AuthUser
      setAuthenticated(true)
      return user.value
    } catch {
      clearSession()
      return null
    } finally {
      isLoadingUser.value = false
    }
  }

  const signIn = async (credentials: LoginData) => {
    const response = await login(credentials)
    const payload = response.data.data

    setToken(payload.token)
    user.value = payload.user
    setAuthenticated(true)
    await fetchUser()
  }

  const signOut = async () => {
    try {
      await logout()
    } finally {
      clearSession()
    }
  }

  const hasPermission = (permissionName: string) => {
    return user.value?.permissions?.includes(permissionName) ?? false
  }

  const hasAnyPermission = (permissionNames: string[]) => {
    return permissionNames.some((permissionName) => hasPermission(permissionName))
  }

  return {
    user,
    isAuthenticated,
    isLoadingUser,
    fetchUser,
    signIn,
    signOut,
    clearSession,
    authToken,
    hasPermission,
    hasAnyPermission
  }
})
