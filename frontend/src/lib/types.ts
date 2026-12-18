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
  /** Modérateur ou administrateur : accès à l'espace d'administration (lot 7). */
  is_staff: boolean
  permissions: string[]
  created_at: string
}

export interface PublicProfile {
  username: string
  avatar_url: string | null
  bio: string | null
  country_code: string | null
  member_since: string
  stats: { campaigns_published: number; tests_completed: number; rewards_confirmed: number }
  reputation: Reputation
}

/** Note de réputation calculée par une formule publique (Q16) : le détail est affiché. */
export interface Reputation {
  score: number
  counts: { tests_validated: number; tests_with_reports: number; months: number; abandons: number; disputes_lost: number }
  points: { base: number; tests_validated: number; tests_with_reports: number; months: number; abandons: number; disputes_lost: number }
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
  testing_email_optional?: boolean
}

export interface Campaign extends CampaignSummary {
  instructions: string | null
  version_to_test: string | null
  duration_days: number
  target_devices: string[]
  waitlist_enabled: boolean
  /** Faux pour une campagne uniquement Web qui rend l'e-mail de test facultatif (§8.1). */
  testing_email_required: boolean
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
    /** Indicateurs complémentaires (§11.4), sur la fiche détaillée seulement. */
    details?: CampaignDetailStats
  }
}

export interface CampaignDetailStats {
  rejected: number
  withdrawn: number
  links_viewed: number
  in_progress: number
  abandoned: number
  reports: number
  rewards_due: number
  rewards_paid_declared: number
  rewards_received: number
  rewards_contested: number
}

export interface Paginated<T> {
  data: T[]
  meta: { current_page: number; last_page: number; total: number; per_page: number }
}

export interface AppNotification {
  id: string
  data: {
    kind: string
    campaign_id?: number
    campaign_title?: string
    candidate_id?: number
    reason?: string | null
    conversation_id?: number
    username?: string | null
    for_tester?: boolean
    plan_name?: string | null
    ends_at?: string | null
    reference?: string | null
  }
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
  testing_email: string | null
  device: DeviceSummary | null
  reason: string | null
  applied_at: string
  selected_at: string | null
  rejected_at: string | null
  withdrawn_at: string | null
  console_added_at: string | null
  /** Un lien de test attend sur la page dédiée (le lien lui-même n'est jamais dans la liste). */
  has_test_link: boolean
  link_sent_at: string | null
  participation: Participation | null
  campaign: {
    id: number
    title: string
    status: CampaignStatus
    platforms: Platform[]
    application: { name: string; icon_url: string | null }
  }
}

/** Un candidat, vu par le développeur. L'e-mail de test s'affiche à la demande (accès journalisé). */
export interface Candidate {
  id: number
  status: CandidateStatus
  queue_position: number
  member: { username: string | null; avatar_url: string | null; country_code: string | null }
  device: DeviceSummary | null
  consent: boolean
  has_testing_email: boolean
  reason: string | null
  applied_at: string
  selected_at: string | null
  rejected_at: string | null
  withdrawn_at: string | null
  console_added_at: string | null
  link: { sent_at: string; viewed_at: string | null } | null
  participation: Participation | null
}

export type ParticipationStatus = 'not_started' | 'started' | 'feedback_submitted' | 'completed' | 'validated' | 'disputed' | 'abandoned' | 'rejected'

/** Pièce jointe privée : téléchargeable seulement par les parties concernées (lot 9). */
export interface Attachment {
  id: number
  name: string
  mime: string
  size: number
  mine: boolean
  created_at: string
}

export interface Participation {
  status: ParticipationStatus
  started_at: string | null
  completed_at: string | null
  validated_at: string | null
  disputed_at: string | null
  abandoned_at: string | null
  reason: string | null
  reports_count: number
  /** Demande de précisions du développeur, en attente d'un nouveau rapport (§10.4). */
  clarification: { requested_at: string; message: string } | null
  reward?: RewardRecord | null
  dispute?: DisputeSummary | null
}

export type RewardStatus = 'announced' | 'due' | 'paid_declared' | 'received' | 'contested' | 'cancelled'

/** Récompense d'un testeur : la plateforme enregistre seulement les déclarations des deux parties. */
export interface RewardRecord {
  status: RewardStatus
  amount: string
  currency: string
  due_at: string | null
  paid_declared_at: string | null
  payment_note: string | null
  received_at: string | null
  contested_at: string | null
  cancelled_at: string | null
  reason: string | null
  /** Preuves de paiement jointes par le développeur (déclaratives). */
  proofs: Attachment[]
}

export type DisputeStatus = 'open' | 'resolved' | 'withdrawn'
export type DisputeOutcome = 'in_favor_of_opener' | 'in_favor_of_respondent' | 'withdrawn'

/** Un litige vu par l'une des deux parties. */
export interface DisputeSummary {
  id: number
  kind: 'participation' | 'reward'
  status: DisputeStatus
  outcome: DisputeOutcome | null
  reason: string
  response: string | null
  resolution: string | null
  opened_at: string
  responded_at: string | null
  resolved_at: string | null
  opened_by_me: boolean
  can_respond: boolean
  can_withdraw: boolean
  attachments: Attachment[]
  can_attach: boolean
}

/** Un litige vu par un modérateur. */
export interface ModerationDispute {
  id: number
  kind: 'participation' | 'reward'
  status: DisputeStatus
  outcome: DisputeOutcome | null
  opened_by: 'tester' | 'developer'
  reason: string
  response: string | null
  resolution: string | null
  opened_at: string
  responded_at: string | null
  resolved_at: string | null
  resolved_by: string | null
  campaign: { id: number; title: string }
  tester: { username: string | null }
  developer: { username: string | null }
  participation: Participation
  reward: RewardRecord | null
  reports?: TestReport[]
  attachments: Attachment[]
}

export interface Conversation {
  id: number
  my_role: 'tester' | 'developer'
  candidate_id: number
  candidate_status: CandidateStatus
  campaign: { id: number; title: string }
  other: { username: string | null; avatar_url: string | null }
  blocked: boolean
  last_message: { excerpt: string; mine: boolean; sent_at: string } | null
  unread_count: number
  last_message_at: string | null
}

export interface ChatMessage {
  id: number
  body: string
  mine: boolean
  sent_at: string
}

/** Lien de test : visible du seul testeur concerné et du développeur. */
export interface TestInvitation {
  id: number
  test_url: string
  instructions: string | null
  sent_at: string
  viewed_at: string | null
  superseded_at: string | null
}

export type ReportType = 'bug' | 'suggestion' | 'experience'

export interface TestReport {
  id: number
  type: ReportType
  features_tested: string | null
  description: string
  steps: string | null
  expected: string | null
  actual: string | null
  suggestions: string | null
  handled_at: string | null
  developer_reply: string | null
  created_at: string
  attachments: Attachment[]
}

// --- Abonnements (lot 6) ---------------------------------------------------------

export type BillingPeriod = 'monthly' | 'yearly'
export type PaymentStatus = 'pending' | 'succeeded' | 'failed' | 'cancelled'

export interface Plan {
  code: string
  name: string
  max_active_campaigns: number
  features: string[]
  price_monthly: string
  price_yearly: string
  currency: string
}

export interface Payment {
  reference: string
  plan: string
  plan_name: string
  period: BillingPeriod
  amount: string
  currency: string
  status: PaymentStatus
  provider: string
  failure_reason: string | null
  confirmed_at: string | null
  created_at: string
}

export interface MySubscription {
  billing_enabled: boolean
  plan: Plan | null
  subscription: { period: BillingPeriod; starts_at: string; ends_at: string; renews: boolean } | null
  usage: { active_campaigns: number; max_active_campaigns: number }
  payments: Payment[]
}
