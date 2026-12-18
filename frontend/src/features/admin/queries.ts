import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { Paginated } from '../../lib/types'
import type { AdminCategory, AdminMember, AdminPlan, PlatformSettings, AdminReport, AuditLogEntry, Dashboard, ReportStatus, StaffRole } from './types'

const qs = (params: Record<string, string | number | boolean | undefined | null>) => {
  const search = new URLSearchParams()
  for (const [k, v] of Object.entries(params)) if (v !== undefined && v !== null && v !== '' && v !== false) search.set(k, String(v === true ? 1 : v))
  const s = search.toString()
  return s ? `?${s}` : ''
}

export function useDashboard() {
  return useQuery({ queryKey: ['admin', 'dashboard'], queryFn: async () => (await http.get<{ data: Dashboard }>('/admin/dashboard')).data })
}

export function useMembers(filters: { q: string; status: string; staff: boolean; page: number }) {
  return useQuery({
    queryKey: ['admin', 'members', filters],
    queryFn: () => http.get<Paginated<AdminMember>>(`/admin/users${qs(filters)}`),
  })
}

export function useMember(id: number) {
  return useQuery({ queryKey: ['admin', 'member', id], queryFn: async () => (await http.get<{ data: AdminMember }>(`/admin/users/${id}`)).data })
}

export function useSanction(id: number) {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ action, reason, until }: { action: 'suspend' | 'ban' | 'reinstate'; reason: string; until?: string | null }) =>
      (await http.post<{ data: AdminMember }>(`/admin/users/${id}/${action}`, { reason, until: until || null })).data,
    onSuccess: (data) => {
      qc.setQueryData(['admin', 'member', id], data)
      void qc.invalidateQueries({ queryKey: ['admin', 'members'] })
      void qc.invalidateQueries({ queryKey: ['admin', 'dashboard'] })
    },
  })
}

export function useReports(status: ReportStatus, page: number) {
  return useQuery({ queryKey: ['admin', 'reports', status, page], queryFn: () => http.get<Paginated<AdminReport>>(`/admin/reports${qs({ status, page })}`) })
}

export function useReport(id: number | null) {
  return useQuery({
    queryKey: ['admin', 'report', id],
    queryFn: async () => (await http.get<{ data: AdminReport }>(`/admin/reports/${id}`)).data,
    enabled: id !== null,
  })
}

export function useHandleReport() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ id, outcome, resolution }: { id: number; outcome: 'resolve' | 'dismiss'; resolution: string }) =>
      http.post<{ data: AdminReport; meta: { reports_closed: number } }>(`/admin/reports/${id}/${outcome}`, { resolution }),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['admin', 'reports'] })
      void qc.invalidateQueries({ queryKey: ['admin', 'dashboard'] })
    },
  })
}

export function useStaff() {
  return useQuery({ queryKey: ['admin', 'staff'], queryFn: () => http.get<{ data: AdminMember[]; roles: StaffRole[] }>('/admin/staff') })
}

export function useRoleChange() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async ({ userId, role, grant }: { userId: number; role: string; grant: boolean }) =>
      grant ? http.post(`/admin/users/${userId}/roles`, { role }) : http.delete(`/admin/users/${userId}/roles/${role}`),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['admin', 'staff'] })
      void qc.invalidateQueries({ queryKey: ['admin', 'member'] })
    },
  })
}

export function useAdminPlans() {
  return useQuery({ queryKey: ['admin', 'plans'], queryFn: async () => (await http.get<{ data: AdminPlan[] }>('/admin/plans')).data })
}

export function useUpdatePlan() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (plan: AdminPlan) =>
      (await http.put<{ data: AdminPlan }>(`/admin/plans/${plan.id}`, {
        name_fr: plan.name_fr, name_en: plan.name_en, max_active_campaigns: plan.max_active_campaigns,
        price_monthly: plan.price_monthly, price_yearly: plan.price_yearly, is_active: plan.is_active,
      })).data,
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['admin', 'plans'] })
      void qc.invalidateQueries({ queryKey: ['plans'] })
    },
  })
}

export function useAuditLogs(filters: { action: string; actor: string; page: number }) {
  return useQuery({ queryKey: ['admin', 'audit', filters], queryFn: () => http.get<Paginated<AuditLogEntry>>(`/admin/audit-logs${qs(filters)}`) })
}

export function useAdminCategories() {
  return useQuery({ queryKey: ['admin', 'categories'], queryFn: async () => (await http.get<{ data: AdminCategory[] }>('/admin/categories')).data })
}

export function useSaveCategory() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (c: AdminCategory) => {
      const body = { slug: c.slug, name_fr: c.name_fr, name_en: c.name_en, sort: c.sort }
      return c.id === 0
        ? (await http.post<{ data: AdminCategory }>('/admin/categories', body)).data
        : (await http.put<{ data: AdminCategory }>(`/admin/categories/${c.id}`, body)).data
    },
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['admin', 'categories'] })
      void qc.invalidateQueries({ queryKey: ['categories'] })
    },
  })
}

export function useDeleteCategory() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (id: number) => http.delete<void>(`/admin/categories/${id}`),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['admin', 'categories'] })
      void qc.invalidateQueries({ queryKey: ['categories'] })
    },
  })
}

export function useAdminSettings() {
  return useQuery({ queryKey: ['admin', 'settings'], queryFn: async () => (await http.get<{ data: PlatformSettings }>('/admin/settings')).data })
}

export function useUpdateSettings() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: async (s: PlatformSettings) => (await http.put<{ data: PlatformSettings }>('/admin/settings', s)).data,
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['admin', 'settings'] })
      void qc.invalidateQueries({ queryKey: ['legal'] })
    },
  })
}
