import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Badge, Button, Card } from '../../components/ui'
import { ApiError } from '../../lib/api'
import { formatMoney } from '../../lib/format'
import type { BillingPeriod, Plan } from '../../lib/types'
import { isSafeCheckoutUrl, yearlySavingPercent } from './billing'
import { useCheckout } from './queries'

/**
 * Cartes des offres. Un clic sur « Payer » prépare le paiement puis ouvre la page du prestataire.
 * Le Premium n'est activé qu'après confirmation du prestataire, jamais au retour sur la PWA.
 */
export default function PlanCards({ plans, currentCode, loggedIn }: { plans: Plan[]; currentCode?: string; loggedIn: boolean }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const checkout = useCheckout()
  const [error, setError] = useState<string | null>(null)

  const pay = (plan: string, period: BillingPeriod) => {
    setError(null)
    checkout.mutate({ plan, period }, {
      onSuccess: ({ checkout_url }) => {
        if (isSafeCheckoutUrl(checkout_url)) window.location.assign(checkout_url)
        else setError(t('errors.generic'))
      },
      onError: (e) => setError(e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? e.message) : t('errors.generic')),
    })
  }

  return (
    <div className="space-y-4">
      {error && <Alert>{error}</Alert>}
      <div className="grid gap-4 sm:grid-cols-2">
        {plans.map((plan) => {
          const free = Number(plan.price_monthly) === 0
          const saving = yearlySavingPercent(plan)
          return (
            <Card key={plan.code} className={plan.code === currentCode ? 'ring-2 ring-brand-600' : ''}>
              <div className="flex items-center justify-between gap-2">
                <h2 className="text-xl font-semibold">{plan.name}</h2>
                {plan.code === currentCode && <Badge tone="bg-brand-50 text-brand-800">{t('billing.current')}</Badge>}
              </div>
              <p className="mt-2 text-2xl font-bold">
                {free ? t('billing.free_price') : formatMoney(plan.price_monthly, plan.currency, locale)}
                {!free && <span className="text-sm font-normal text-slate-600"> {t('billing.per_month')}</span>}
              </p>
              {!free && (
                <p className="text-sm text-slate-600">
                  {t('billing.or_yearly', { price: formatMoney(plan.price_yearly, plan.currency, locale) })}
                  {saving > 0 && <> · {t('billing.saving', { percent: saving })}</>}
                </p>
              )}
              <ul className="mt-4 space-y-1 text-sm text-slate-700">
                <li>✓ {t('billing.max_campaigns', { count: plan.max_active_campaigns })}</li>
                {plan.features.filter((f) => f !== 'more_campaigns').map((f) => (
                  <li key={f}>✓ {t(`billing.features.${f}`, { defaultValue: f })}</li>
                ))}
              </ul>
              {!free && (
                <div className="mt-5 flex flex-wrap gap-2">
                  {loggedIn ? (
                    <>
                      <Button onClick={() => pay(plan.code, 'monthly')} disabled={checkout.isPending}>
                        {plan.code === currentCode ? t('billing.extend_month') : t('billing.pay_month')}
                      </Button>
                      <Button variant="secondary" onClick={() => pay(plan.code, 'yearly')} disabled={checkout.isPending}>
                        {plan.code === currentCode ? t('billing.extend_year') : t('billing.pay_year')}
                      </Button>
                    </>
                  ) : (
                    <Link to="/login?redirect=/premium" className="text-sm text-brand-700 underline">{t('billing.login_to_subscribe')}</Link>
                  )}
                </div>
              )}
            </Card>
          )
        })}
      </div>
      <p className="text-xs text-slate-500">{t('billing.no_auto_renew')}</p>
    </div>
  )
}
