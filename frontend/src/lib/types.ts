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
