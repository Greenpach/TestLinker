import type { Campaign, Platform } from '../../lib/types'
import type { CampaignInput } from './queries'

export const BROWSERS = ['chrome', 'firefox', 'safari', 'edge', 'samsung', 'other'] as const
export const SYSTEMS = ['windows', 'macos', 'linux', 'android', 'ios', 'other'] as const
export const CURRENCIES = ['EUR', 'USD', 'GBP', 'XOF'] as const

/** Valeurs du formulaire : une section par plateforme, activée ou non. */
export interface CampaignFormValues {
  application_id: string
  title: string
  short_description: string
  instructions: string
  version_to_test: string
  capacity: number
  duration_days: number
  apply_deadline: string
  target_countries: string[]
  target_devices: string
  waitlist_enabled: boolean
  inactivity_reminder_days: number
  android: { enabled: boolean; track: string }
  ios: { enabled: boolean; invite_mode: string; build_number: string; expires_on: string }
  web: { enabled: boolean; browsers: string[]; operating_systems: string[]; demo_credentials: string; testing_email_optional: boolean }
  reward_enabled: boolean
  reward_amount: string
  reward_currency: string
  reward_conditions: string
  reward_payment_method: string
  reward_payment_delay_days: number
}

export function toFormValues(campaign?: Campaign, applicationId?: number): CampaignFormValues {
  const opts = (p: Platform) => campaign?.platform_details.find((d) => d.platform === p)
  const android = opts('android')
  const ios = opts('ios')
  const web = opts('web')
  return {
    application_id: String(campaign?.application.id ?? applicationId ?? ''),
    title: campaign?.title ?? '',
    short_description: campaign?.short_description ?? '',
    instructions: campaign?.instructions ?? '',
    version_to_test: campaign?.version_to_test ?? '',
    capacity: campaign?.capacity ?? 12,
    duration_days: campaign?.duration_days ?? 14,
    apply_deadline: campaign?.apply_deadline ?? '',
    target_countries: campaign?.target_countries ?? [],
    target_devices: (campaign?.target_devices ?? []).join('\n'),
    waitlist_enabled: campaign?.waitlist_enabled ?? true,
    inactivity_reminder_days: campaign?.owner?.inactivity_reminder_days ?? 7,
    android: { enabled: !!android, track: android?.options.track ?? 'closed' },
    ios: {
      enabled: !!ios,
      invite_mode: ios?.options.invite_mode ?? '',
      build_number: ios?.options.build_number ?? '',
      expires_on: ios?.options.expires_on ?? '',
    },
    web: {
      enabled: !!web,
      browsers: web?.options.browsers ?? [],
      operating_systems: web?.options.operating_systems ?? [],
      demo_credentials: campaign?.owner?.demo_credentials.web ?? '',
      testing_email_optional: !!web?.options.testing_email_optional,
    },
    reward_enabled: !!campaign?.reward,
    reward_amount: campaign?.reward?.amount ?? '',
    reward_currency: campaign?.reward?.currency ?? 'EUR',
    reward_conditions: campaign?.reward?.conditions ?? '',
    reward_payment_method: campaign?.reward?.payment_method ?? '',
    reward_payment_delay_days: campaign?.reward?.payment_delay_days ?? 7,
  }
}

const blank = (v: string) => (v.trim() === '' ? undefined : v.trim())

/** Construit la requête envoyée à l'API, et l'ordre des plateformes pour relier les erreurs « platforms.N ». */
export function toPayload(v: CampaignFormValues, creating: boolean): { input: CampaignInput; order: Platform[] } {
  const platforms: CampaignInput['platforms'] = []
  if (v.android.enabled) platforms.push({ platform: 'android', options: { track: v.android.track } })
  if (v.ios.enabled) {
    platforms.push({
      platform: 'ios',
      options: { invite_mode: blank(v.ios.invite_mode), build_number: blank(v.ios.build_number), expires_on: blank(v.ios.expires_on) },
    })
  }
  if (v.web.enabled) {
    platforms.push({
      platform: 'web',
      options: {
        browsers: v.web.browsers,
        operating_systems: v.web.operating_systems,
        // Seulement pour une campagne uniquement Web (§8.1).
        testing_email_optional: v.web.testing_email_optional && !v.android.enabled && !v.ios.enabled,
      },
      demo_credentials: blank(v.web.demo_credentials) ?? null,
    })
  }
  const reward = v.reward_enabled
  const input: CampaignInput = {
    ...(creating ? { application_id: Number(v.application_id) } : {}),
    title: v.title,
    short_description: v.short_description,
    instructions: v.instructions,
    version_to_test: v.version_to_test,
    capacity: Number(v.capacity),
    duration_days: Number(v.duration_days),
    apply_deadline: v.apply_deadline,
    target_countries: v.target_countries,
    target_devices: v.target_devices.split('\n').map((d) => d.trim()).filter(Boolean),
    waitlist_enabled: v.waitlist_enabled,
    inactivity_reminder_days: Number(v.inactivity_reminder_days),
    platforms,
    reward_enabled: reward,
    reward_amount: reward ? v.reward_amount : null,
    reward_currency: reward ? v.reward_currency : null,
    reward_conditions: reward ? v.reward_conditions : null,
    reward_payment_method: reward ? v.reward_payment_method : null,
    reward_payment_delay_days: reward ? Number(v.reward_payment_delay_days) : null,
  }
  return { input, order: platforms.map((p) => p.platform) }
}

/** Relie une clé d'erreur Laravel à un champ du formulaire. */
export function errorField(key: string, order: Platform[]): string {
  const platform = key.match(/^platforms\.(\d+)\.(.+)$/)
  if (platform) {
    const name = order[Number(platform[1])]
    const rest = platform[2]
    if (!name) return 'platforms'
    if (rest === 'demo_credentials') return `${name}.demo_credentials`
    const option = rest.match(/^options\.([a-z_]+)/)
    return option ? `${name}.${option[1]}` : `${name}.enabled`
  }
  if (key.startsWith('target_countries')) return 'target_countries'
  if (key.startsWith('target_devices')) return 'target_devices'
  return key
}
