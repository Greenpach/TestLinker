import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, AppIcon, Badge, Card, Spinner, StatusBadge } from '../../components/ui'
import { useMe } from '../auth/useAuth'
import { billingEnabled } from '../billing/flags'
import { useMySubscription } from '../billing/queries'
import { useMyApplications, useMyCampaigns } from './queries'

const linkButton = 'inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-medium text-white hover:bg-brand-800'

export default function DevDashboardPage() {
  const { t } = useTranslation()
  const { data: me } = useMe()
  const apps = useMyApplications()
  const campaigns = useMyCampaigns()
  const subscription = useMySubscription()
  const usage = subscription.data?.usage
  // Paiement désactivé (tout est gratuit) : ni offre ni lien vers l'abonnement.
  const billing = billingEnabled && !!subscription.data?.billing_enabled

  return (
    <div className="space-y-8">
      <h1 className="text-2xl font-semibold">{t('dev.title')}</h1>
      {me && !me.email_verified && <Alert kind="info">{t('dev.verify_first')}</Alert>}

      <section className="space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-lg font-semibold">{t('dev.my_apps')}</h2>
          <Link to="/dev/apps/new" className={linkButton}>{t('dev.new_app')}</Link>
        </div>
        {apps.isLoading && <Spinner label={t('common.loading')} />}
        {apps.data?.length === 0 && <Card><p className="text-sm text-slate-600">{t('dev.no_apps')}</p></Card>}
        <ul className="grid gap-3 sm:grid-cols-2">
          {apps.data?.map((app) => (
            <li key={app.id} className="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4">
              <AppIcon url={app.icon_url} name={app.name} />
              <div className="min-w-0 flex-1">
                <p className="truncate font-medium">{app.name}</p>
                <div className="mt-1 flex flex-wrap gap-1">{app.platforms.map((p) => <Badge key={p}>{t(`platforms.${p}`)}</Badge>)}</div>
              </div>
              <Link to={`/dev/apps/${app.id}`} className="text-sm text-brand-700 underline">{t('dev.edit')}</Link>
            </li>
          ))}
        </ul>
      </section>

      <section className="space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-lg font-semibold">{t('dev.my_campaigns')}</h2>
          {!!apps.data?.length && <Link to="/dev/campaigns/new" className={linkButton}>{t('dev.new_campaign')}</Link>}
        </div>
        {usage && (
          <p className="text-xs text-slate-500">
            {billing
              ? t('dev.quota', { plan: subscription.data?.plan?.name ?? '', used: usage.active_campaigns, max: usage.max_active_campaigns })
              : t('dev.quota_free', { used: usage.active_campaigns, max: usage.max_active_campaigns })}
            {billing && (
              <>
                {' '}
                <Link to="/billing" className="text-brand-700 underline">
                  {usage.active_campaigns >= usage.max_active_campaigns ? t('dev.quota_upgrade') : t('dev.quota_details')}
                </Link>
              </>
            )}
          </p>
        )}
        {campaigns.isLoading && <Spinner label={t('common.loading')} />}
        {campaigns.data?.length === 0 && <Card><p className="text-sm text-slate-600">{t('dev.no_campaigns')}</p></Card>}
        {!!campaigns.data?.length && (
        <ul className="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
          {campaigns.data.map((c) => (
            <li key={c.id} className="flex flex-wrap items-center gap-3 p-4">
              <AppIcon url={c.application.icon_url} name={c.application.name} size={40} />
              <div className="min-w-0 flex-1">
                <p className="truncate font-medium">{c.title}</p>
                <p className="truncate text-xs text-slate-500">{c.application.name}</p>
              </div>
              <StatusBadge status={c.status} label={t(`status.${c.status}`)} />
              <Link to={`/dev/campaigns/${c.id}`} className="text-sm text-brand-700 underline">{t('dev.manage')}</Link>
            </li>
          ))}
        </ul>
        )}
      </section>
    </div>
  )
}
