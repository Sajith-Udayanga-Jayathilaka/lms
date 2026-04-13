import { fetchEventSource } from '@microsoft/fetch-event-source'
import http, { AUTH_TOKEN_KEY } from './http'
import type { DashboardMetrics } from '../types/dashboard'

type ApiResponse<T> = {
  data: T
}

const apiBaseUrl = (import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api').replace(/\/$/, '')

export const getDashboardMetrics = async () => {
  const response = await http.get<ApiResponse<DashboardMetrics> | DashboardMetrics>('/dashboard/metrics')
  return (response.data as ApiResponse<DashboardMetrics>).data ?? (response.data as DashboardMetrics)
}

export const subscribeDashboardStream = (handlers: {
  onData: (payload: DashboardMetrics) => void
  onError: () => void
  onOpen: () => void
}) => {
  const token = localStorage.getItem(AUTH_TOKEN_KEY)
  const controller = new AbortController()

  if (!token) {
    handlers.onError()
    return () => controller.abort()
  }

  fetchEventSource(`${apiBaseUrl}/dashboard/stream`, {
    method: 'GET',
    headers: {
      Accept: 'text/event-stream',
      Authorization: `Bearer ${token}`,
    },
    signal: controller.signal,
    openWhenHidden: true,
    async onopen(response) {
      if (!response.ok) {
        throw new Error('Unable to open dashboard stream.')
      }

      handlers.onOpen()
    },
    onmessage(event) {
      if (!event.data || event.event !== 'dashboard-update') {
        return
      }

      handlers.onData(JSON.parse(event.data) as DashboardMetrics)
    },
    onerror() {
      handlers.onError()
      throw new Error('Dashboard stream interrupted.')
    },
  }).catch(() => {
    handlers.onError()
  })

  return () => controller.abort()
}
