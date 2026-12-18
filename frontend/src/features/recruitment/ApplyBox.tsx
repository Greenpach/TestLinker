import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useLocation } from 'react-router'
import { Alert, Button, Checkbox, SelectField, StatusBadge, TextField } from '../../components/ui'
import { ApiError } from '../../lib/api'
import type { Campaign } from '../../lib/types'
import { useMe } from '../auth/useAuth'
import { apiErrorMessage } from './errors'
import { useApply, useMyDevices } from './queries'

/**
 * Bloc « Candidater » de la fiche campagne (§6.2) : e-mail de test (celui du compte par défaut),
 * appareil facultatif et consentement explicite au partage de l'adresse avec ce développeur.
 */
export default function ApplyBox({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const location = useLocation()
  const { data: me } = useMe()

  if (campaign.my_candidacy) {
    return (
      <div className="space-y-2">
        <p className="text-sm text-slate-700">{t('recruitment.already_applied')}</p>
        <StatusBadge status={`candidate_${campaign.my_candidacy.status}`} label={t(`candidate_status.${campaign.my_candidacy.status}`)} />
        <Link to="/candidacies" className="block text-sm text-brand-700 underline">{t('recruitment.see_mine')}</Link>
      </div>
    )
  }
  if (!campaign.accepts_applications) return <p className="text-sm text-slate-600">{t('campaign.closed')}</p>
  if (!me) {
    const redirect = encodeURIComponent(location.pathname)
    return (
      <Link to={`/login?redirect=${redirect}`} className="block rounded-lg bg-brand-700 px-4 py-2 text-center text-sm font-medium text-white hover:bg-brand-800">
        {t('recruitment.login_to_apply')}
      </Link>
    )
  }
  if (!me.email_verified) return <Alert kind="info">{t('recruitment.verify_first')}</Alert>

  return <ApplyForm campaign={campaign} defaultEmail={me.email} />
}

function ApplyForm({ campaign, defaultEmail }: { campaign: Campaign; defaultEmail: string }) {
  const { t } = useTranslation()
  const [open, setOpen] = useState(false)
  const required = campaign.testing_email_required
  const [email, setEmail] = useState(required ? defaultEmail : '')
  const [deviceId, setDeviceId] = useState('')
  const [consent, setConsent] = useState(false)
  const [errors, setErrors] = useState<Record<string, string[]>>({})
  const [error, setError] = useState<string | null>(null)
  const { data: devices = [] } = useMyDevices(open)
  const apply = useApply(campaign.id)

  if (!open) return <Button className="w-full" onClick={() => setOpen(true)}>{t('campaign.apply')}</Button>

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    setErrors({})
    setError(null)
    try {
      await apply.mutateAsync({ testing_email: email.trim() || null, consent, device_id: deviceId ? Number(deviceId) : null })
    } catch (err) {
      if (err instanceof ApiError && err.status === 422 && !err.errors.candidacy) setErrors(err.errors)
      else setError(apiErrorMessage(err, t))
    }
  }

  return (
    <form onSubmit={(e) => void submit(e)} className="space-y-3" noValidate>
      <h2 className="text-base font-semibold">{t('recruitment.form_title')}</h2>
      {error && <Alert>{error}</Alert>}
      <TextField
        label={required ? t('recruitment.testing_email') : `${t('recruitment.testing_email')} (${t('common.optional')})`}
        type="email"
        autoComplete="email"
        required={required}
        value={email}
        onChange={(e) => setEmail(e.target.value)}
        help={required ? t('recruitment.testing_email_help') : t('recruitment.testing_email_optional_help')}
        error={errors.testing_email?.[0]}
      />
      <SelectField label={`${t('recruitment.device')} (${t('common.optional')})`} value={deviceId} onChange={(e) => setDeviceId(e.target.value)} error={errors.device_id?.[0]}>
        <option value="">{t('recruitment.no_device')}</option>
        {devices.map((d) => (
          <option key={d.id} value={d.id}>{[t(`devices.kinds.${d.kind}`, { defaultValue: d.kind }), d.model, d.os_name, d.os_version].filter(Boolean).join(' · ')}</option>
        ))}
      </SelectField>
      {(required || email.trim() !== '') && (
        <Checkbox
          label={t('recruitment.consent', { developer: campaign.developer.username })}
          checked={consent}
          onChange={(e) => setConsent(e.target.checked)}
          error={errors.consent?.[0]}
        />
      )}
      <div className="flex gap-2">
        <Button type="submit" disabled={(required || email.trim() !== '' ? !consent : false) || (required && !email.trim()) || apply.isPending}>{t('recruitment.submit')}</Button>
        <Button type="button" variant="secondary" onClick={() => setOpen(false)}>{t('common.cancel')}</Button>
      </div>
      <p className="text-xs text-slate-500">{t('recruitment.no_auto')}</p>
    </form>
  )
}
