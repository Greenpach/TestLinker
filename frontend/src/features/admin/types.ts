/** Types de l'espace d'administration (lot 7). */
export type AccountStatus = 'active' | 'suspended' | 'banned'

export interface Sanction {
  id: number
  type: 'suspension' | 'ban'
  reason: string
  starts_at: string
  ends_at: string | null
  issued_by: string | null
  lifted_at: string | null
  lifted_by: string | null
  lift_reason: string | null
}

export interface AdminMember {
  id: number
  username: string | null
  avatar_url: string | null
  /** Présent seulement pour qui peut sanctionner (users.suspend). */
  email?: string
  email_verified: boolean
  country_code: string
  status: AccountStatus
  roles: string[]
  created_at: string
  details?: {
    bio: string | null
    stats: { applications: number; campaigns: number; candidacies: number; reports_received_open: number; reports_sent: number }
    plan: string
    plan_ends_at: string | null
    sanctions: Sanction[]
  }
}

export type ReportStatus = 'open' | 'resolved' | 'dismissed'

export type ReportTarget =
  | { type: 'user'; id: number; username: string | null; status: AccountStatus }
  | { type: 'campaign'; id: number; title: string; status: string; owner: { id: number | null; username: string | null } }
  | { type: 'message'; id: number; sender: { id: number | null; username: string | null; status: AccountStatus | null }; sent_at: string; body?: string }

export interface AdminReport {
  id: number
  reason: string
  details: string | null
  status: ReportStatus
  resolution: string | null
  created_at: string
  handled_at: string | null
  reporter: string | null
  handled_by: string | null
  open_reports_on_target?: number
  target: ReportTarget | null
}

export interface Dashboard {
  users: {
    total: number
    new_7d: number
    suspended: number
    banned: number
    active_30d: number
    developers_active: number
    testers_active: number
  }
  applications: number
  campaigns: { pending_moderation: number; public: number; suspended: number; in_progress: number; completed: number }
  recruitment: { candidacies: number; selected: number; tests_started: number; tests_completed: number }
  reports_open: number
  disputes_open: number
  billing?: { premium_active: number; revenue_30d: { currency: string; amount: string; payments: number }[] }
}

export interface AdminCategory {
  id: number
  slug: string
  name_fr: string
  name_en: string
  sort: number
  applications: number
}

export interface PlatformSettings {
  registrations_open: boolean
  contact_email: string | null
  terms_fr: string | null
  terms_en: string | null
  privacy_fr: string | null
  privacy_en: string | null
}

export interface StaffRole {
  name: string
  permissions: string[]
  grantable: boolean
}

export interface AdminPlan {
  id: number
  code: string
  name_fr: string
  name_en: string
  max_active_campaigns: number
  price_monthly: number
  price_yearly: number
  currency: string
  is_active: boolean
  is_free: boolean
}

export interface AuditLogEntry {
  id: number
  action: string
  actor: string | null
  target: { type: string; id: number } | null
  payload: Record<string, unknown> | null
  ip: string | null
  created_at: string
}
