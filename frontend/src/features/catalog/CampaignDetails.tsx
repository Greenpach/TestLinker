import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Badge } from '../../components/ui'
import { countryName } from '../../lib/countries'
import { formatDate, formatMoney } from '../../lib/format'
import type { Campaign } from '../../lib/types'

function Row({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div className="grid gap-1 py-2 sm:grid-cols-3">
      <dt className="text-sm text-slate-500">{label}</dt>
      <dd className="text-sm text-slate-800 sm:col-span-2">{children}</dd>
    </div>
  )
}

/** Détails publics d'une campagne, partagés entre la page publique et l'espace du développeur. */
export default function CampaignDetails({ campaign }: { campaign: Campaign }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const hasAndroid = campaign.platforms.includes('android')

  return (
    <div className="space-y-6">
      {campaign.instructions && (
        <section>
          <h2 className="text-lg font-semibold">{t('campaign.instructions')}</h2>
          <p className="mt-2 whitespace-pre-line text-sm text-slate-700">{campaign.instructions}</p>
        </section>
      )}

      <section>
        <h2 className="text-lg font-semibold">{t('campaign.details')}</h2>
        <dl className="mt-2 divide-y divide-slate-100">
          {campaign.version_to_test && <Row label={t('campaign.version')}>{campaign.version_to_test}</Row>}
          <Row label={t('campaign.capacity')}>{campaign.capacity}</Row>
          <Row label={t('campaign.duration')}>{t('campaign.duration_days', { count: campaign.duration_days })}</Row>
          {campaign.apply_deadline && <Row label={t('campaign_form.deadline')}>{formatDate(campaign.apply_deadline, locale)}</Row>}
          <Row label={t('campaign.target_countries')}>
            {campaign.target_countries.length === 0
              ? t('campaign.all_countries')
              : campaign.target_countries.map((c) => countryName(c, locale)).join(', ')}
          </Row>
          {campaign.target_devices.length > 0 && (
            <Row label={t('campaign.target_devices')}>
              <ul className="list-inside list-disc">{campaign.target_devices.map((d) => <li key={d}>{d}</li>)}</ul>
            </Row>
          )}
          <Row label={t('campaign.waitlist')}>{campaign.waitlist_enabled ? t('campaign.waitlist_on') : t('campaign.waitlist_off')}</Row>
        </dl>
      </section>

      <section>
        <h2 className="text-lg font-semibold">{t('campaign.platform_details')}</h2>
        <div className="mt-2 space-y-3">
          {campaign.platform_details.map(({ platform, options }) => (
            <div key={platform} className="rounded-xl border border-slate-200 p-4">
              <Badge>{t(`platforms.${platform}`)}</Badge>
              <dl className="mt-2">
                {options.track && <Row label={t('campaign.track')}>{t(`campaign.tracks.${options.track}`)}</Row>}
                {options.invite_mode && <Row label={t('campaign.invite_mode')}>{t(`campaign.invite_modes.${options.invite_mode}`)}</Row>}
                {options.build_number && <Row label={t('campaign.build')}>{options.build_number}</Row>}
                {options.expires_on && <Row label={t('campaign.expires_on')}>{formatDate(options.expires_on, locale)}</Row>}
                {options.browsers?.length ? <Row label={t('campaign.browsers')}>{options.browsers.join(', ')}</Row> : null}
                {options.operating_systems?.length ? <Row label={t('campaign.operating_systems')}>{options.operating_systems.join(', ')}</Row> : null}
              </dl>
            </div>
          ))}
        </div>
        {hasAndroid && <p className="mt-3 text-xs text-slate-500">{t('campaign.google_play_note')}</p>}
      </section>

      {campaign.reward && (
        <section>
          <h2 className="text-lg font-semibold">{t('campaign.reward')}</h2>
          <dl className="mt-2 divide-y divide-slate-100">
            <Row label={t('campaign_form.reward_amount')}>{formatMoney(campaign.reward.amount, campaign.reward.currency, locale)}</Row>
            {campaign.reward.conditions && <Row label={t('campaign.reward_conditions')}><span className="whitespace-pre-line">{campaign.reward.conditions}</span></Row>}
            {campaign.reward.payment_method && (
              <Row label={t('campaign.reward_payment')}>
                {t('campaign.reward_payment_value', { method: campaign.reward.payment_method, days: campaign.reward.payment_delay_days ?? 0 })}
              </Row>
            )}
          </dl>
          <p className="mt-2 text-xs text-slate-500">{t('campaign.reward_external')}</p>
        </section>
      )}
    </div>
  )
}
