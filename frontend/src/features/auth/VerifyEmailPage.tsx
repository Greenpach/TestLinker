import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, Navigate, useSearchParams } from 'react-router'
import { Alert, Button, Card } from '../../components/ui'
import { http } from '../../lib/api'
import { meKey, useMe } from './useAuth'

/**
 * /verify-email                       : rappel + bouton « renvoyer »
 * /verify-email?id=…&hash=…&expires=…&signature=… : lien reçu par e-mail, transmis à l'API
 */
export default function VerifyEmailPage() {
  const { t } = useTranslation()
  const [params] = useSearchParams()
  const qc = useQueryClient()
  const { data: me, isLoading } = useMe()
  const [status, setStatus] = useState<'idle' | 'verified' | 'failed'>('idle')
  const started = useRef(false)

  const resend = useMutation({ mutationFn: () => http.post('/auth/email/verification-notification') })

  useEffect(() => {
    const id = params.get('id')
    if (!id || started.current || !me) return
    started.current = true
    const query = new URLSearchParams({
      expires: params.get('expires') ?? '',
      signature: params.get('signature') ?? '',
    })
    http
      .post(`/auth/email/verify/${encodeURIComponent(id)}/${encodeURIComponent(params.get('hash') ?? '')}?${query}`)
      .then(async () => {
        setStatus('verified')
        await qc.invalidateQueries({ queryKey: meKey })
      })
      .catch(() => setStatus('failed'))
  }, [params, me, qc])

  if (isLoading) return null
  if (!me) return <Navigate to={`/login?redirect=${encodeURIComponent('/verify-email?' + params.toString())}`} replace />

  return (
    <div className="mx-auto max-w-md">
      <Card>
        <h1 className="mb-4 text-2xl font-semibold">{t('auth.verify_title')}</h1>
        {status === 'verified' || me.email_verified ? (
          <>
            <Alert kind="success">{t('auth.verified')}</Alert>
            <Link to="/account" className="mt-4 inline-block text-brand-700 hover:underline">{t('nav.account')}</Link>
          </>
        ) : (
          <div className="space-y-4">
            {status === 'failed' && <Alert>{t('auth.verify_failed')}</Alert>}
            <p className="text-sm text-slate-600">{t('auth.verify_body', { email: me.email })}</p>
            {resend.isSuccess && <Alert kind="success">{t('auth.verify_resent')}</Alert>}
            {resend.isError && <Alert>{t('errors.too_many_requests')}</Alert>}
            <Button variant="secondary" onClick={() => resend.mutate()} disabled={resend.isPending}>{t('auth.verify_resend')}</Button>
          </div>
        )}
      </Card>
    </div>
  )
}
