import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { DisputeStatus, DisputeSummary, ModerationDispute, Paginated } from '../../lib/types'
import { myCandidaciesKey } from '../recruitment/queries'

/** Une partie répond au litige ou le retire : la candidature (côté testeur) et la liste des candidats (côté développeur) changent. */
export function useDisputeAction() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ dispute, action, response }: { dispute: DisputeSummary; action: 'respond' | 'withdraw'; response?: string }) =>
      (await http.post<{ data: DisputeSummary }>(`/disputes/${dispute.id}/${action}`, response ? { response } : {})).data,
    onSettled: () =>
      Promise.all([
        qc.invalidateQueries({ queryKey: myCandidaciesKey }),
        qc.invalidateQueries({ queryKey: ['candidates'] }),
        qc.invalidateQueries({ queryKey: ['campaign'] }),
      ]),
  })
}

// --- Modération -----------------------------------------------------------------

export function useModerationDisputes(status: DisputeStatus) {
  return useQuery({
    queryKey: ['moderation', 'disputes', status],
    queryFn: () => http.get<Paginated<ModerationDispute>>(`/moderation/disputes?status=${status}`),
  })
}

export function useModerationDispute(id: number | null) {
  return useQuery({
    queryKey: ['moderation', 'dispute', id],
    queryFn: async () => (await http.get<{ data: ModerationDispute }>(`/moderation/disputes/${id}`)).data,
    enabled: id !== null,
  })
}

export function useResolveDispute() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, outcome, resolution }: { id: number; outcome: 'in_favor_of_opener' | 'in_favor_of_respondent'; resolution: string }) =>
      (await http.post<{ data: ModerationDispute }>(`/moderation/disputes/${id}/resolve`, { outcome, resolution })).data,
    onSettled: () => qc.invalidateQueries({ queryKey: ['moderation'] }),
  })
}

/** E-mail de test du testeur, sur un litige uniquement : chaque affichage est journalisé. */
export function useDisputeTestingEmail() {
  return useMutation({
    mutationFn: async (id: number) => (await http.get<{ data: { testing_email: string } }>(`/moderation/disputes/${id}/testing-email`)).data.testing_email,
  })
}
