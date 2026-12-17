import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useSearchParams } from 'react-router'
import { Alert, Card, Spinner } from '../../components/ui'
import { usePaymentStatus } from './queries'

/**
 * Retour depuis la page du prestataire. On n'en déduit rien : le serveur redemande le statut au prestataire,
 * et la PWA réinterroge tant que le paiement est en attente (mobile money : validation sur le téléphone).
 */
export default function PaymentReturnPage() {
  const { t } = useTranslation()
  const [params] = useSearchParams()
  const reference = params.get('reference')
  const [startedAt] = useState(() => Date.now())
  const { data: payment, isLoading, isError } = usePaymentStatus(reference, startedAt)

  return (
    <div className="mx-auto max-w-lg space-y-4">
      <h1 className="text-2xl font-semibold">{t('billing.return_title')}</h1>
      <Card>
        {(isLoading || payment?.status === 'pending') && (
          <div className="space-y-2">
            <Spinner label={t('billing.checking')} />
            <p className="text-sm text-slate-600">{t('billing.pending_explained')}</p>
          </div>
        )}
        {(isError || !reference) && <Alert>{t('errors.not_found')}</Alert>}
        {payment?.status === 'succeeded' && <Alert kind="success">{t('billing.succeeded', { plan: payment.plan_name })}</Alert>}
        {(payment?.status === 'failed' || payment?.status === 'cancelled') && <Alert>{t('billing.failed')}</Alert>}
        <p className="mt-4 text-sm"><Link to="/billing" className="text-brand-700 underline">{t('billing.back')}</Link></p>
      </Card>
    </div>
  )
}
