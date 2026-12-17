import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { Application, Campaign, Platform } from '../../lib/types'

export const myAppsKey = ['me', 'applications'] as const
export const myCampaignsKey = ['me', 'campaigns'] as const

export function useMyApplications() {
  return useQuery({
    queryKey: myAppsKey,
    queryFn: async () => (await http.get<{ data: Application[] }>('/me/applications')).data,
  })
}

export function useMyCampaigns() {
  return useQuery({
    queryKey: myCampaignsKey,
    queryFn: async () => (await http.get<{ data: Campaign[] }>('/me/campaigns')).data,
  })
}

export interface ApplicationInput {
  name: string
  description: string
  category_id: number | string
  public_url: string
  platforms: Platform[]
}

export interface CampaignPlatformInput {
  platform: Platform
  options: Record<string, unknown>
  demo_credentials?: string | null
}

export interface CampaignInput {
  application_id?: number
  title: string
  short_description: string
  instructions: string
  version_to_test: string
  capacity: number
  duration_days: number
  apply_deadline: string
  target_countries: string[]
  target_devices: string[]
  waitlist_enabled: boolean
  inactivity_reminder_days: number
  platforms: CampaignPlatformInput[]
  reward_enabled: boolean
  reward_amount: string | null
  reward_currency: string | null
  reward_conditions: string | null
  reward_payment_method: string | null
  reward_payment_delay_days: number | null
}

/** Après toute modification, on invalide les listes du développeur et le catalogue public. */
function useInvalidateDev() {
  const qc = useQueryClient()
  return (campaign?: Campaign) => {
    void qc.invalidateQueries({ queryKey: ['me'] })
    void qc.invalidateQueries({ queryKey: ['catalog'] })
    if (campaign) qc.setQueryData(['campaign', String(campaign.id)], campaign)
  }
}

export function useSaveApplication(id?: number) {
  const invalidate = useInvalidateDev()
  return useMutation({
    mutationFn: async (input: ApplicationInput) =>
      (id
        ? await http.put<{ data: Application }>(`/applications/${id}`, input)
        : await http.post<{ data: Application }>('/applications', input)
      ).data,
    onSuccess: () => invalidate(),
  })
}

export function useUploadIcon(id: number) {
  const invalidate = useInvalidateDev()
  return useMutation({
    mutationFn: (file: File) => {
      const form = new FormData()
      form.append('icon', file)
      return http.upload<{ data: Application }>(`/applications/${id}/icon`, form)
    },
    onSuccess: () => invalidate(),
  })
}

export function useDeleteApplication(id: number) {
  const invalidate = useInvalidateDev()
  return useMutation({ mutationFn: () => http.delete(`/applications/${id}`), onSuccess: () => invalidate() })
}

export function useSaveCampaign(id?: number) {
  const invalidate = useInvalidateDev()
  return useMutation({
    mutationFn: async (input: CampaignInput) =>
      (id
        ? await http.put<{ data: Campaign }>(`/campaigns/${id}`, input)
        : await http.post<{ data: Campaign }>('/campaigns', input)
      ).data,
    onSuccess: (campaign) => invalidate(campaign),
  })
}

export type CampaignAction = 'publish' | 'withdraw' | 'close' | 'complete' | 'archive'

export function useCampaignAction(id: number) {
  const invalidate = useInvalidateDev()
  return useMutation({
    mutationFn: async ({ action, body }: { action: CampaignAction; body?: Record<string, unknown> }) =>
      (await http.post<{ data: Campaign }>(`/campaigns/${id}/${action}`, body)).data,
    onSuccess: (campaign) => invalidate(campaign),
  })
}
