export type DeviceKind = 'android' | 'ios' | 'desktop' | 'tablet'

export interface Device {
  id: number
  kind: DeviceKind
  model: string | null
  os_name: string | null
  os_version: string | null
  browser: string | null
}

export interface Me {
  id: number
  username: string
  email: string
  email_verified: boolean
  country_code: string
  locale: 'fr' | 'en'
  bio: string | null
  avatar_url: string | null
  show_country: boolean
  roles: string[]
  can_moderate: boolean
  created_at: string
}

export interface PublicProfile {
  username: string
  avatar_url: string | null
  bio: string | null
  country_code: string | null
  member_since: string
  stats: { campaigns_published: number; tests_completed: number }
}

export type Platform = 'android' | 'ios' | 'web'

export type CampaignStatus =
  | 'draft'
  | 'pending_moderation'
  | 'published'
  | 'recruitment_full'
  | 'in_progress'
  | 'completed'
  | 'suspended'
  | 'archived'

export interface Category {
  id: number
  slug: string
  name: string
}

export interface Application {
  id: number
  name: string
  description: string
  icon_url: string | null
  public_url: string | null
  platforms: Platform[]
  category?: Category
  developer?: { username: string }
  is_mine: boolean
  created_at: string
}

export interface Reward {
  amount: string
  currency: string
  per_tester: boolean
  conditions?: string
  payment_method?: string
  payment_delay_days?: number
}

export interface CampaignSummary {
  id: number
  title: string
  short_description: string
  status: CampaignStatus
  accepts_applications: boolean
  platforms: Platform[]
  application: { id: number; name: string; icon_url: string | null; category: Category }
  developer: { username: string }
  capacity: number
  stats: { selected: number; console_added: number; started: number }
  reward: Reward | null
  target_countries: string[]
  apply_deadline: string | null
  published_at: string | null
}

export interface PlatformOptions {
  track?: 'internal' | 'closed' | 'open'
  invite_mode?: 'email' | 'public_link'
  build_number?: string
  expires_on?: string
  browsers?: string[]
  operating_systems?: string[]
}

export interface Campaign extends CampaignSummary {
  instructions: string | null
  version_to_test: string | null
  duration_days: number
  target_devices: string[]
  waitlist_enabled: boolean
  platform_details: { platform: Platform; options: PlatformOptions }[]
  is_mine: boolean
  my_candidacy: { id: number; status: CandidateStatus } | null
  owner?: {
    moderation_note: string | null
    inactivity_reminder_days: number
    compliance_accepted_at: string | null
    demo_credentials: Partial<Record<Platform, string>>
    stats: {
      applications: number
      waitlisted: number
      selected: number
      console_added: number
      link_sent: number
      started: number
      completed: number
    }
  }
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number; per_page: number }
}

export interface AppNotification {
  id: string
  data: { kind: string; campaign_id?: number; campaign_title?: string; reason?: string | null }
  read: boolean
  created_at: string
}

export type CandidateStatus = 'pending' | 'waitlisted' | 'selected' | 'console_added' | 'link_sent' | 'rejected' | 'withdrawn'

export interface DeviceSummary {
  kind: DeviceKind
  model: string | null
  os_name: string | null
  os_version: string | null
  browser: string | null
}

/** Ma candidature, vue par moi (avec mon e-mail de test). */
export interface Candidacy {
  id: number
  status: CandidateStatus
  queue_position: number
  testing_email: string
  device: DeviceSummary | null
  reason: string | null
  applied_at: string
  selected_at: string | null
  rejected_at: string | null
  withdrawn_at: string | null
  campaign: {
    id: number
    title: string
    status: CampaignStatus
    application: { name: string; icon_url: string | null }
  }
}

/** Un candidat, vu par le développeur (sans e-mail de test avant le lot 4). */
export interface Candidate {
  id: number
  status: CandidateStatus
  queue_position: number
  member: { username: string | null; avatar_url: string | null; country_code: string | null }
  device: DeviceSummary | null
  consent: boolean
  reason: string | null
  applied_at: string
  selected_at: string | null
  rejected_at: string | null
  withdrawn_at: string | null
}
