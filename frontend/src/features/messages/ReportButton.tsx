import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, SelectField, TextArea } from '../../components/ui'
import { apiErrorMessage } from '../recruitment/errors'
import { REPORT_REASONS, type ReportReason, useReportContent } from './queries'

/** Signaler un membre, une campagne ou un message aux modérateurs. */
export default function ReportButton({ type, id, small = false }: { type: 'user' | 'campaign' | 'message'; id: string; small?: boolean }) {
  const { t } = useTranslation()
  const report = useReportContent()
  const [open, setOpen] = useState(false)
  const [reason, setReason] = useState<ReportReason>('spam')
  const [details, setDetails] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [sent, setSent] = useState(false)

  if (sent) return <span className="text-xs text-slate-500">{t('reports.sent')}</span>
  if (!open) {
    return small ? (
      <button type="button" className="text-xs text-slate-500 underline hover:text-red-700" onClick={() => setOpen(true)}>{t(`reports.open.${type}`)}</button>
    ) : (
      <Button variant="secondary" onClick={() => setOpen(true)}>{t(`reports.open.${type}`)}</Button>
    )
  }

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    setError(null)
    try {
      await report.mutateAsync({ type, id, reason, details: details.trim() || undefined })
      setSent(true)
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <form onSubmit={(e) => void submit(e)} className="w-full space-y-2 rounded-lg border border-slate-200 bg-white p-3">
      {error && <Alert>{error}</Alert>}
      <SelectField label={t('reports.reason')} value={reason} onChange={(e) => setReason(e.target.value as ReportReason)}>
        {REPORT_REASONS.map((r) => <option key={r} value={r}>{t(`reports.reasons.${r}`)}</option>)}
      </SelectField>
      <TextArea label={`${t('reports.details')} (${t('common.optional')})`} maxLength={2000} rows={2} value={details} onChange={(e) => setDetails(e.target.value)} />
      <div className="flex gap-2">
        <Button type="submit" variant="danger" disabled={report.isPending}>{t('reports.send')}</Button>
        <Button type="button" variant="secondary" onClick={() => setOpen(false)}>{t('common.cancel')}</Button>
      </div>
    </form>
  )
}
