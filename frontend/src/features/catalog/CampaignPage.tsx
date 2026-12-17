import { useTranslation } from 'react-i18next'
import { Link, useParams } from 'react-router'
import { Alert, AppIcon, Badge, Button, Card, Spinner, StatusBadge } from '../../components/ui'
import { formatDate } from '../../lib/format'
import { useMe } from '../auth/useAuth'
import { SuspendBox } from '../moderation/ModerationPage'
import { CampaignStats } from './CampaignCard'
import CampaignDetails from './CampaignDetails'
import { useCampaign } from './queries'

export default function CampaignPage() {
  const { id } = useParams()
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const { data: campaign, isLoading, isError } = useCampaign(id)
  const { data: me } = useMe()

  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !campaign) {
    return (
      <div className="space-y-4">
        <Alert>{t('campaign.not_found')}</Alert>
        <Link to="/" className="text-sm text-brand-700 underline">{t('common.back_home')}</Link>
      </div>
    )
  }

  return (
    <div className="grid gap-6 lg:grid-cols-3">
      <div className="space-y-6 lg:col-span-2">
        <header className="flex items-start gap-4">
          <AppIcon url={campaign.application.icon_url} name={campaign.application.name} size={64} />
          <div className="min-w-0">
            <h1 className="text-2xl font-semibold">{campaign.title}</h1>
            <p className="text-sm text-slate-600">
              <Link to={`/apps/${campaign.application.id}`} className="underline">{campaign.application.name}</Link>
              {' · '}
              <Link to={`/u/${campaign.developer.username}`} className="underline">{t('catalog.by', { username: campaign.developer.username })}</Link>
            </p>
            <div className="mt-2 flex flex-wrap gap-1.5">
              <StatusBadge status={campaign.status} label={t(`status.${campaign.status}`)} />
              {campaign.platforms.map((p) => <Badge key={p}>{t(`platforms.${p}`)}</Badge>)}
              <Badge>{campaign.application.category.name}</Badge>
            </div>
          </div>
        </header>
        <p className="text-slate-700">{campaign.short_description}</p>
        <CampaignDetails campaign={campaign} />
      </div>

      <aside className="space-y-4">
        <Card className="space-y-4">
          {campaign.is_mine ? (
            <Link to={`/dev/campaigns/${campaign.id}`} className="block rounded-lg bg-brand-700 px-4 py-2 text-center text-sm font-medium text-white hover:bg-brand-800">
              {t('dev.manage')}
            </Link>
          ) : campaign.accepts_applications ? (
            <>
              <Button className="w-full" disabled>{t('campaign.apply')}</Button>
              <p className="text-xs text-slate-500">{t('campaign.apply_soon')}</p>
            </>
          ) : (
            <p className="text-sm text-slate-600">{t('campaign.closed')}</p>
          )}
          <CampaignStats stats={campaign.stats} capacity={campaign.capacity} />
          <p className="text-xs text-slate-500">{t('catalog.declarative_help')}</p>
          {campaign.published_at && <p className="text-xs text-slate-500">{t('catalog.published_on', { date: formatDate(campaign.published_at, locale) })}</p>}
        </Card>
        {me?.can_moderate && ['published', 'recruitment_full', 'in_progress'].includes(campaign.status) && <SuspendBox campaign={campaign} />}
      </aside>
    </div>
  )
}

