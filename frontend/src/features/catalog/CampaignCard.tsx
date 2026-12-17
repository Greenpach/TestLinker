import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { AppIcon, Badge, StatusBadge } from '../../components/ui'
import { formatMoney } from '../../lib/format'
import type { CampaignSummary } from '../../lib/types'

/** Les trois indicateurs restent séparés (jamais additionnés) ; deux d'entre eux sont déclaratifs. */
export function CampaignStats({ stats, capacity }: { stats: CampaignSummary['stats']; capacity: number }) {
  const { t } = useTranslation()
  const items = [
    { key: 'selected', value: `${stats.selected} / ${capacity}`, declarative: false },
    { key: 'console_added', value: stats.console_added, declarative: true },
    { key: 'started', value: stats.started, declarative: true },
  ] as const
  return (
    <dl className="grid grid-cols-3 gap-2 text-center">
      {items.map((item) => (
        <div key={item.key} className="rounded-lg bg-slate-50 px-2 py-2">
          <dt className="text-[11px] leading-tight text-slate-500">
            {t(`catalog.${item.key}`)}
            {item.declarative && <span className="block italic">({t('catalog.declarative')})</span>}
          </dt>
          <dd className="mt-1 text-sm font-semibold text-slate-800">{item.value}</dd>
        </div>
      ))}
    </dl>
  )
}

export default function CampaignCard({ campaign }: { campaign: CampaignSummary }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  return (
    <article className="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <div className="flex items-start gap-3">
        <AppIcon url={campaign.application.icon_url} name={campaign.application.name} />
        <div className="min-w-0 flex-1">
          <h2 className="text-base font-semibold leading-snug">
            <Link to={`/campaigns/${campaign.id}`} className="hover:underline">{campaign.title}</Link>
          </h2>
          <p className="truncate text-xs text-slate-500">
            {campaign.application.name} · {t('catalog.by', { username: campaign.developer.username })}
          </p>
        </div>
      </div>
      <p className="line-clamp-3 text-sm text-slate-700">{campaign.short_description}</p>
      <div className="flex flex-wrap gap-1.5">
        <StatusBadge status={campaign.status} label={t(`status.${campaign.status}`)} />
        {campaign.platforms.map((p) => <Badge key={p}>{t(`platforms.${p}`)}</Badge>)}
        <Badge>{campaign.application.category.name}</Badge>
        <Badge tone={campaign.reward ? 'bg-brand-50 text-brand-800' : undefined}>
          {campaign.reward
            ? t('catalog.reward_per_tester', { amount: formatMoney(campaign.reward.amount, campaign.reward.currency, locale) })
            : t('catalog.no_reward')}
        </Badge>
      </div>
      <div className="mt-auto">
        <CampaignStats stats={campaign.stats} capacity={campaign.capacity} />
      </div>
    </article>
  )
}
