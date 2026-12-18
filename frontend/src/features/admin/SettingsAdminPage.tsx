import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, Card, Checkbox, Spinner, TextArea, TextField } from '../../components/ui'
import { apiErrorMessage } from '../recruitment/errors'
import { useAdminSettings, useUpdateSettings } from './queries'
import type { PlatformSettings } from './types'

const TEXTS = ['terms_fr', 'terms_en', 'privacy_fr', 'privacy_en'] as const

/** Paramètres de la plateforme : inscriptions, contact et textes des pages légales. */
export default function SettingsAdminPage() {
  const { t } = useTranslation()
  const { data, isLoading, isError } = useAdminSettings()
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !data) return <Alert>{t('errors.generic')}</Alert>
  return <SettingsForm settings={data} />
}

function SettingsForm({ settings }: { settings: PlatformSettings }) {
  const { t } = useTranslation()
  const update = useUpdateSettings()
  const [form, setForm] = useState(settings)
  const [error, setError] = useState<string | null>(null)
  const [saved, setSaved] = useState(false)

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setSaved(false)
    try {
      setForm(await update.mutateAsync(form))
      setSaved(true)
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <Card>
      <form className="space-y-4" onSubmit={(e) => void submit(e)}>
        {error && <Alert>{error}</Alert>}
        {saved && <Alert kind="success">{t('common.saved')}</Alert>}
        <Checkbox label={t('admin.settings.registrations_open')} checked={form.registrations_open} onChange={(e) => setForm({ ...form, registrations_open: e.target.checked })} />
        <TextField
          label={`${t('admin.settings.contact_email')} (${t('common.optional')})`}
          help={t('admin.settings.contact_email_help')}
          type="email"
          value={form.contact_email ?? ''}
          onChange={(e) => setForm({ ...form, contact_email: e.target.value || null })}
        />
        <p className="text-sm text-slate-600">{t('admin.settings.legal_help')}</p>
        {TEXTS.map((key) => (
          <TextArea
            key={key}
            label={t(`admin.settings.${key}`)}
            rows={6}
            maxLength={60000}
            value={form[key] ?? ''}
            onChange={(e) => setForm({ ...form, [key]: e.target.value || null })}
          />
        ))}
        <Button type="submit" disabled={update.isPending}>{t('common.save')}</Button>
      </form>
    </Card>
  )
}
