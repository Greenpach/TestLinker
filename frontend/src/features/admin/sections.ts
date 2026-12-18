/** Rubriques de l'administration, chacune réservée à une permission (le serveur vérifie de toute façon). */
export interface AdminSection {
  key: 'dashboard' | 'members' | 'reports' | 'moderation' | 'staff' | 'plans' | 'categories' | 'settings' | 'audit'
  to: string
  permission: string | null
}

export const ADMIN_SECTIONS: AdminSection[] = [
  { key: 'dashboard', to: '/admin', permission: null },
  { key: 'reports', to: '/admin/reports', permission: 'reports.handle' },
  { key: 'moderation', to: '/moderation', permission: 'campaigns.moderate' },
  { key: 'members', to: '/admin/members', permission: 'users.view' },
  { key: 'staff', to: '/admin/staff', permission: 'roles.manage' },
  { key: 'plans', to: '/admin/plans', permission: 'plans.manage' },
  { key: 'categories', to: '/admin/categories', permission: 'categories.manage' },
  { key: 'settings', to: '/admin/settings', permission: 'settings.manage' },
  { key: 'audit', to: '/admin/audit', permission: 'audit.view' },
]

export function visibleSections(permissions: string[]): AdminSection[] {
  return ADMIN_SECTIONS.filter((s) => s.permission === null || permissions.includes(s.permission))
}

export function can(permissions: string[] | undefined, permission: string): boolean {
  return !!permissions?.includes(permission)
}
