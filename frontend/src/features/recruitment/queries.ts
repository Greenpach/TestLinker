import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { Candidacy, Candidate, Device, Paginated } from '../../lib/types'
import type { CandidateAction } from './candidacy'

export const myCandidaciesKey = ['me', 'candidacies'] as const

export interface ApplyInput {
  testing_email: string | null
  consent: boolean
  device_id: number | null
}

export function useMyDevices(enabled = true) {
  return useQuery({
    queryKey: ['devices'],
    queryFn: async () => (await http.get<{ data: Device[] }>('/me/devices')).data,
    enabled,
  })
}

export function useMyCandidacies() {
  return useQuery({
    queryKey: myCandidaciesKey,
    queryFn: () => http.get<Paginated<Candidacy>>('/me/candidacies'),
  })
}

/** Après une candidature ou un retrait : la fiche, le catalogue et mes candidatures changent. */
function useInvalidateRecruitment() {
  const qc = useQueryClient()
  // Renvoie une promesse : la mutation ne se termine qu'une fois les listes rechargées.
  return (campaignId?: number) =>
    Promise.all([
      qc.invalidateQueries({ queryKey: myCandidaciesKey }),
      qc.invalidateQueries({ queryKey: ['catalog'] }),
      qc.invalidateQueries({ queryKey: ['me', 'campaigns'] }),
      ...(campaignId
        ? [
            qc.invalidateQueries({ queryKey: ['campaign', String(campaignId)] }),
            qc.invalidateQueries({ queryKey: ['candidates', campaignId] }),
          ]
        : []),
    ])
}

export function useApply(campaignId: number) {
  const invalidate = useInvalidateRecruitment()
  return useMutation({
    mutationFn: async (input: ApplyInput) => (await http.post<{ data: Candidacy }>(`/campaigns/${campaignId}/candidacies`, input)).data,
    onSuccess: () => invalidate(campaignId),
  })
}

export function useWithdraw() {
  const invalidate = useInvalidateRecruitment()
  return useMutation({
    mutationFn: async (candidacy: Candidacy) => (await http.post<{ data: Candidacy }>(`/me/candidacies/${candidacy.id}/withdraw`)).data,
    onSuccess: (candidacy) => invalidate(candidacy.campaign.id),
  })
}

export function useCandidates(campaignId: number, status: string) {
  return useQuery({
    queryKey: ['candidates', campaignId, status],
    queryFn: () =>
      http.get<Paginated<Candidate> & { meta: { capacity: number; active: number } }>(
        `/campaigns/${campaignId}/candidates${status ? `?status=${status}` : ''}`,
      ),
    placeholderData: (previous) => previous,
  })
}

export function useCandidateAction(campaignId: number) {
  const invalidate = useInvalidateRecruitment()
  return useMutation({
    mutationFn: async ({ candidate, action, reason }: { candidate: Candidate; action: CandidateAction; reason?: string }) =>
      (await http.post<{ data: Candidate }>(`/campaigns/${campaignId}/candidates/${candidate.id}/${action}`, reason ? { reason } : {})).data,
    onSettled: () => invalidate(campaignId),
  })
}
