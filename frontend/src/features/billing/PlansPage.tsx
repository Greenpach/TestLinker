import { useTranslation } from 'react-i18next'
import { Alert, Spinner } from '../../components/ui'
import { useMe } from '../auth/useAuth'
import PlanCards from './PlanCards'
import { useMySubscription, usePlans } from './queries'

/** Page publique des offres (§15). */
export default function PlansPage() {
  const { t } = useTranslation()
  const { data: me } = useMe()
  const plans = usePlans()
  const mine = useMySubscription(!!me)

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div>
        <h1 className="text-2xl font-semibold">{t('billing.plans_title')}</h1>
        <p className="mt-1 text-sm text-slate-600">{t('billing.plans_intro')}</p>
      </div>
      {plans.isLoading && <Spinner label={t('common.loading')} />}
      {plans.isError && <Alert>{t('errors.generic')}</Alert>}
      {plans.data && <PlanCards plans={plans.data} currentCode={mine.data?.plan?.code} loggedIn={!!me} />}
    </div>
  )
}
