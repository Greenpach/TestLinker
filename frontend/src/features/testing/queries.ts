import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { Candidacy, Candidate, ReportType, TestInvitation, TestReport } from '../../lib/types'
import { myCandidaciesKey } from '../recruitment/queries'

export interface ReportInput {
  type: ReportType
  features_tested?: string
  description: string
  steps?: string
  expected?: string
  actual?: string
  suggestions?: string
}

/** Après une action du développeur : la fiche (indicateurs), la liste des candidats et l'historique changent. */
function useInvalidateOwner(campaignId: number) {
  const qc = useQueryClient()
  return () =>
    Promise.all([
      qc.invalidateQueries({ queryKey: ['campaign', String(campaignId)] }),
      qc.invalidateQueries({ queryKey: ['candidates', campaignId] }),
      qc.invalidateQueries({ queryKey: ['testing', campaignId] }),
      qc.invalidateQueries({ queryKey: ['me', 'campaigns'] }),
    ])
}

const base = (campaignId: number, candidateId: number) => `/campaigns/${campaignId}/candidates/${candidateId}`

// --- Développeur --------------------------------------------------------------

/** Affiche l'e-mail de test à la demande : chaque affichage est journalisé côté serveur. */
export function useRevealTestingEmail(campaignId: number) {
  return useMutation({
    mutationFn: async (candidate: Candidate) =>
      (await http.get<{ data: { testing_email: string } }>(`${base(campaignId, candidate.id)}/testing-email`)).data.testing_email,
  })
}

export type OwnerAction = 'console-added' | 'test-link' | 'participation/validate' | 'participation/contest' | 'participation/request-details' | 'reward/paid'

export function useOwnerTestingAction(campaignId: number) {
  const invalidate = useInvalidateOwner(campaignId)
  return useMutation({
    mutationFn: async ({ candidate, action, body }: { candidate: Candidate; action: OwnerAction; body?: Record<string, unknown> }) =>
      (await http.post<{ data: Candidate }>(`${base(campaignId, candidate.id)}/${action}`, body ?? {})).data,
    onSettled: () => invalidate(),
  })
}

export function useTestLinks(campaignId: number, candidateId: number, enabled: boolean) {
  return useQuery({
    queryKey: ['testing', campaignId, candidateId, 'links'],
    queryFn: async () => (await http.get<{ data: TestInvitation[] }>(`${base(campaignId, candidateId)}/test-links`)).data,
    enabled,
  })
}

export function useCandidateReports(campaignId: number, candidateId: number, enabled: boolean) {
  return useQuery({
    queryKey: ['testing', campaignId, candidateId, 'reports'],
    queryFn: async () => (await http.get<{ data: TestReport[] }>(`${base(campaignId, candidateId)}/reports`)).data,
    enabled,
  })
}

export function useReplyToReport(campaignId: number, candidateId: number) {
  const invalidate = useInvalidateOwner(campaignId)
  return useMutation({
    mutationFn: async ({ report, reply }: { report: TestReport; reply: string }) =>
      (await http.post<{ data: TestReport }>(`${base(campaignId, candidateId)}/reports/${report.id}/reply`, { reply: reply || null })).data,
    onSettled: () => invalidate(),
  })
}

// --- Testeur ------------------------------------------------------------------

export function useMyCandidacy(id: number) {
  return useQuery({
    queryKey: [...myCandidaciesKey, id],
    queryFn: async () => (await http.get<{ data: Candidacy }>(`/me/candidacies/${id}`)).data,
    retry: false,
  })
}

/** Ouvre le lien de test : le serveur enregistre la première consultation. */
export function useMyTestLink(id: number, enabled: boolean) {
  return useQuery({
    queryKey: ['my-test-link', id],
    queryFn: async () => (await http.get<{ data: TestInvitation }>(`/me/candidacies/${id}/test-link`)).data,
    enabled,
    retry: false,
    staleTime: 60_000,
  })
}

export function useMyReports(id: number, enabled: boolean) {
  return useQuery({
    queryKey: ['my-reports', id],
    queryFn: async () => (await http.get<{ data: TestReport[] }>(`/me/candidacies/${id}/reports`)).data,
    enabled,
  })
}

function useInvalidateTester(id: number) {
  const qc = useQueryClient()
  return () =>
    Promise.all([
      qc.invalidateQueries({ queryKey: myCandidaciesKey }),
      qc.invalidateQueries({ queryKey: ['my-reports', id] }),
    ])
}

export function useDeclare(id: number) {
  const invalidate = useInvalidateTester(id)
  return useMutation({
    mutationFn: async (step: 'start' | 'complete') => (await http.post<{ data: Candidacy }>(`/me/candidacies/${id}/participation/${step}`)).data,
    onSettled: () => invalidate(),
  })
}

export function useSubmitReport(id: number) {
  const invalidate = useInvalidateTester(id)
  return useMutation({
    mutationFn: async (input: ReportInput) => (await http.post<{ data: TestReport }>(`/me/candidacies/${id}/reports`, input)).data,
    onSettled: () => invalidate(),
  })
}

/** Réception de la récompense confirmée ou contestée (la contestation ouvre un litige). */
export function useRewardDecision(id: number) {
  const invalidate = useInvalidateTester(id)
  return useMutation({
    mutationFn: async ({ action, reason }: { action: 'received' | 'contest'; reason?: string }) =>
      (await http.post<{ data: Candidacy }>(`/me/candidacies/${id}/reward/${action}`, reason ? { reason } : {})).data,
    onSettled: () => invalidate(),
  })
}
