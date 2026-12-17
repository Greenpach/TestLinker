import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { AppNotification } from '../../lib/types'

interface NotificationPage {
  data: AppNotification[]
  unread_count: number
  meta: { current_page: number; last_page: number; total: number }
}

export const notificationsKey = ['me', 'notifications'] as const

export function useNotifications(enabled = true) {
  return useQuery({
    queryKey: notificationsKey,
    queryFn: () => http.get<NotificationPage>('/notifications'),
    enabled,
    refetchInterval: 60_000,
    refetchIntervalInBackground: false,
  })
}

export function useMarkRead() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: (id: string | 'all') => (id === 'all' ? http.patch('/notifications/read-all') : http.patch(`/notifications/${id}/read`)),
    onSuccess: () => void qc.invalidateQueries({ queryKey: notificationsKey }),
  })
}
