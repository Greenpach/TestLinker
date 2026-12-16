import { useQuery } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { Application, Campaign, CampaignSummary, Category, Paginated } from '../../lib/types'

export function useCategories() {
  return useQuery({
    queryKey: ['categories'],
    queryFn: async () => (await http.get<{ data: Category[] }>('/categories')).data,
    staleTime: 5 * 60_000,
  })
}

export function useCatalog(search: string) {
  return useQuery({
    queryKey: ['catalog', search],
    queryFn: () => http.get<Paginated<CampaignSummary>>(`/campaigns${search ? `?${search}` : ''}`),
    placeholderData: (previous) => previous,
  })
}

export function useCampaign(id: string | undefined) {
  return useQuery({
    queryKey: ['campaign', id],
    queryFn: async () => (await http.get<{ data: Campaign }>(`/campaigns/${id}`)).data,
    enabled: !!id,
    retry: false,
  })
}

export function usePublicApplication(id: string | undefined) {
  return useQuery({
    queryKey: ['application', id],
    queryFn: () => http.get<{ data: Application; campaigns: CampaignSummary[] }>(`/applications/${id}`),
    enabled: !!id,
    retry: false,
  })
}
