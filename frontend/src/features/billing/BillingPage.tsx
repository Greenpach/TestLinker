import { useTranslation } from 'react-i18next'
import { Alert, Badge, Card, Spinner } from '../../components/ui'
import { formatDate, formatMoney } from '../../lib/format'
import type { PaymentStatus } from '../../lib/types'
import PlanCards from './PlanCards'
import { useMySubscription, usePlans } from './queries'

const statusTone: Record<PaymentStatus, string> = {
  pending: 'bg-amber-50 text-amber-800',
  succeeded: 'bg-emerald-50 text-emerald-800',
  failed: 'bg-red-50 text-red-800',
  cancelled: 'bg-slate-100 text-slate-700',
}

/** Mon abonnement : offre en vigueur, quota de campagnes, échéance, paiements. */
export default function BillingPage() {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const mine = useMySubscription()
  const plans = usePlans()
  const data = mine.data

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-2xl font-semibold">{t('billing.title')}</h1>
      {mine.isLoading && <Spinner label={t('common.loading')} />}
      {mine.isError && <Alert>{t('errors.generic')}</Alert>}

      {data && (
        <Card>
          <p className="text-sm text-slate-600">{t('billing.your_plan')}</p>
          <p className="text-xl font-semibold">{data.plan?.name}</p>
          <p className="mt-2 text-sm">
            {t('billing.usage', { used: data.usage.active_campaigns, max: data.usage.max_active_campaigns })}
          </p>
          {data.subscription ? (
            <p className="mt-1 text-sm text-slate-600">
              {t('billing.ends_on', { date: formatDate(data.subscription.ends_at, locale) })}
            </p>
          ) : (
            <p className="mt-1 text-sm text-slate-600">{t('billing.free_explained')}</p>
          )}
          {data.usage.active_campaigns > data.usage.max_active_campaigns && (
            <div className="mt-3"><Alert kind="info">{t('billing.over_quota')}</Alert></div>
          )}
        </Card>
      )}

      {plans.data && data && (
        <section className="space-y-3">
          <h2 className="text-lg font-semibold">{t('billing.plans_title')}</h2>
          <PlanCards plans={plans.data} currentCode={data.plan?.code} loggedIn />
        </section>
      )}

      {!!data?.payments.length && (
        <section className="space-y-3">
          <h2 className="text-lg font-semibold">{t('billing.history')}</h2>
          <ul className="divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white">
            {data.payments.map((p) => (
              <li key={p.reference} className="flex flex-wrap items-center gap-3 p-4 text-sm">
                <span className="flex-1">
                  {p.plan_name} · {t(`billing.periods.${p.period}`)} · {formatMoney(p.amount, p.currency, locale)}
                  <span className="block text-xs text-slate-500">{formatDate(p.created_at, locale)} · {p.reference}</span>
                </span>
                <Badge tone={statusTone[p.status]}>{t(`billing.payment_status.${p.status}`)}</Badge>
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  )
}
