import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Card, Spinner } from '../../components/ui'
import { formatMoney } from '../../lib/format'
import { useMe } from '../auth/useAuth'
import { useDashboard } from './queries'
import { can } from './sections'

function Stat({ label, value, to }: { label: string; value: number | string; to?: string }) {
  const body = (
    <Card className="h-full">
      <p className="text-2xl font-semibold text-slate-900">{value}</p>
      <p className="text-sm text-slate-600">{label}</p>
    </Card>
  )
  return to ? <Link to={to} className="block rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-600">{body}</Link> : body
}

export default function AdminDashboardPage() {
  const { t, i18n } = useTranslation()
  const { data: me } = useMe()
  const { data, isLoading, isError } = useDashboard()
  const perms = me?.permissions
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !data) return <Alert>{t('errors.generic')}</Alert>

  return (
    <div className="space-y-6">
      <section className="space-y-2">
        <h2 className="font-semibold">{t('admin.dashboard.to_handle')}</h2>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <Stat label={t('admin.dashboard.pending_moderation')} value={data.campaigns.pending_moderation} to={can(perms, 'campaigns.moderate') ? '/moderation' : undefined} />
          <Stat label={t('admin.dashboard.reports_open')} value={data.reports_open} to={can(perms, 'reports.handle') ? '/admin/reports' : undefined} />
          <Stat label={t('admin.dashboard.disputes_open')} value={data.disputes_open} to={can(perms, 'disputes.handle') ? '/moderation' : undefined} />
        </div>
      </section>
      <section className="space-y-2">
        <h2 className="font-semibold">{t('admin.dashboard.members')}</h2>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <Stat label={t('admin.dashboard.users_total')} value={data.users.total} />
          <Stat label={t('admin.dashboard.users_new')} value={data.users.new_7d} />
          <Stat label={t('admin.dashboard.users_suspended')} value={data.users.suspended} />
          <Stat label={t('admin.dashboard.users_banned')} value={data.users.banned} />
          <Stat label={t('admin.dashboard.users_active')} value={data.users.active_30d} />
          <Stat label={t('admin.dashboard.developers_active')} value={data.users.developers_active} />
          <Stat label={t('admin.dashboard.testers_active')} value={data.users.testers_active} />
        </div>
      </section>
      <section className="space-y-2">
        <h2 className="font-semibold">{t('admin.dashboard.campaigns')}</h2>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <Stat label={t('admin.dashboard.campaigns_public')} value={data.campaigns.public} />
          <Stat label={t('admin.dashboard.campaigns_in_progress')} value={data.campaigns.in_progress} />
          <Stat label={t('admin.dashboard.campaigns_completed')} value={data.campaigns.completed} />
          <Stat label={t('admin.dashboard.campaigns_suspended')} value={data.campaigns.suspended} />
          <Stat label={t('admin.dashboard.applications')} value={data.applications} />
        </div>
      </section>
      <section className="space-y-2">
        <h2 className="font-semibold">{t('admin.dashboard.recruitment')}</h2>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
          <Stat label={t('admin.dashboard.candidacies')} value={data.recruitment.candidacies} />
          <Stat label={t('admin.dashboard.selected')} value={data.recruitment.selected} />
          <Stat label={t('admin.dashboard.tests_started')} value={data.recruitment.tests_started} />
          <Stat label={t('admin.dashboard.tests_completed')} value={data.recruitment.tests_completed} />
        </div>
        <p className="text-xs text-slate-500">{t('admin.dashboard.declarative')}</p>
      </section>
      {data.billing && (
        <section className="space-y-2">
          <h2 className="font-semibold">{t('admin.dashboard.billing')}</h2>
          <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <Stat label={t('admin.dashboard.premium_active')} value={data.billing.premium_active} />
            {data.billing.revenue_30d.length === 0 && <Stat label={t('admin.dashboard.revenue_30d')} value={0} />}
            {data.billing.revenue_30d.map((r) => (
              <Stat key={r.currency} label={t('admin.dashboard.revenue_30d_count', { count: r.payments })} value={formatMoney(r.amount, r.currency, i18n.resolvedLanguage ?? 'fr')} />
            ))}
          </div>
        </section>
      )}
    </div>
  )
}
