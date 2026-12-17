import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { ChatMessage, Conversation, Paginated } from '../../lib/types'

export const conversationsKey = ['conversations'] as const

/** Nouveaux messages : la PWA interroge le serveur régulièrement (pas de temps réel en V1). */
const POLL_MS = 15_000

export function useConversations() {
  return useQuery({
    queryKey: [...conversationsKey, 'list'],
    queryFn: () => http.get<Paginated<Conversation>>('/me/conversations'),
    refetchInterval: POLL_MS,
  })
}

export function useUnreadConversations(enabled: boolean) {
  return useQuery({
    queryKey: [...conversationsKey, 'unread'],
    queryFn: async () => (await http.get<{ data: { count: number } }>('/me/conversations/unread-count')).data.count,
    enabled,
    refetchInterval: 60_000,
  })
}

export interface ConversationPage {
  data: Conversation
  messages: ChatMessage[]
  meta: { has_more: boolean }
}

export function useConversation(id: number) {
  const qc = useQueryClient()
  return useQuery({
    queryKey: [...conversationsKey, id],
    queryFn: async () => {
      const page = await http.get<ConversationPage>(`/conversations/${id}`)
      // Ouvrir la conversation la marque comme lue : la pastille du menu change.
      void qc.invalidateQueries({ queryKey: [...conversationsKey, 'unread'] })
      return page
    },
    refetchInterval: POLL_MS,
    retry: false,
  })
}

/** Messages plus anciens (avant le premier affiché). */
export function useOlderMessages(id: number) {
  return useMutation({
    mutationFn: (before: number) => http.get<ConversationPage>(`/conversations/${id}?before=${before}`),
  })
}

export function useOpenConversation() {
  return useMutation({
    mutationFn: async (candidateId: number) => (await http.post<{ data: Conversation }>('/conversations', { candidate_id: candidateId })).data,
  })
}

export function useSendMessage(id: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (body: string) => (await http.post<{ data: ChatMessage }>(`/conversations/${id}/messages`, { body })).data,
    onSettled: () => qc.invalidateQueries({ queryKey: conversationsKey }),
  })
}

// --- Blocage et signalement ------------------------------------------------------

export interface BlockedMember {
  username: string | null
  avatar_url: string | null
  blocked_at: string | null
}

export const blocksKey = ['me', 'blocks'] as const

export function useBlocks(enabled = true) {
  return useQuery({
    queryKey: blocksKey,
    queryFn: async () => (await http.get<{ data: BlockedMember[] }>('/me/blocks')).data,
    enabled,
  })
}

export function useToggleBlock() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: ({ username, block }: { username: string; block: boolean }) =>
      block ? http.post('/me/blocks', { username }) : http.delete(`/me/blocks/${encodeURIComponent(username)}`),
    onSettled: () => Promise.all([qc.invalidateQueries({ queryKey: blocksKey }), qc.invalidateQueries({ queryKey: conversationsKey })]),
  })
}

export type ReportReason = 'spam' | 'scam' | 'abuse' | 'inappropriate' | 'other'
export const REPORT_REASONS: ReportReason[] = ['spam', 'scam', 'abuse', 'inappropriate', 'other']

export function useReportContent() {
  return useMutation({
    mutationFn: (input: { type: 'user' | 'campaign' | 'message'; id: string; reason: ReportReason; details?: string }) => http.post('/reports', input),
  })
}
