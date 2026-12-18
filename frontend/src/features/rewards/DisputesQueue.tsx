import { useState } from 'react'
import { AttachmentList } from '../../components/Attachments'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Button, Card, Spinner, StatusBadge, TextArea } from '../../components/ui'
import { formatDate, formatMoney } from '../../lib/format'
import type { DisputeStatus, ModerationDispute } from '../../lib/types'
import { apiErrorMessage } from '../recruitment/errors'
import ReportList from '../testing/ReportList'
import { useDisputeTestingEmail, useModerationDispute, useModerationDisputes, useResolveDispute } from './queries'

const STATUSES: DisputeStatus[] = ['open', 'resolved', 'withdrawn']

/** File des litiges pour les modérateurs (permission disputes.handle) : les plus anciens d'abord. */
export default function DisputesQueue() {
  const { t } = useTranslation()
  const [status, setStatus] = useState<DisputeStatus>('open')
  const [selected, setSelected] = useState<number | null>(null)
  const list = useModerationDisputes(status)

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">{t('disputes.moderation_help')}</p>
      <div className="flex flex-wrap gap-2">
        {STATUSES.map((s) => (
          <Button key={s} variant={status === s ? 'primary' : 'secondary'} onClick={() => { setStatus(s); setSelected(null) }}>
            {t(`disputes.status.${s}`)}
          </Button>
        ))}
      </div>
      {list.isLoading && <Spinner label={t('common.loading')} />}
      {list.isError && <Alert>{t('errors.generic')}</Alert>}
      {list.data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('disputes.empty')}</p></Card>}
      <ul className="space-y-3">
        {list.data?.data.map((d) => (
          <li key={d.id}>
            <Card className="space-y-2">
              <DisputeHeader dispute={d} />
              {selected === d.id ? (
                <DisputeDetail id={d.id} onClose={() => setSelected(null)} />
              ) : (
                <Button variant="secondary" onClick={() => setSelected(d.id)}>{t('disputes.examine')}</Button>
              )}
            </Card>
          </li>
        ))}
      </ul>
    </div>
  )
}

function DisputeHeader({ dispute }: { dispute: ModerationDispute }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  return (
    <div className="space-y-1 text-sm">
      <div className="flex flex-wrap items-center gap-2">
        <p className="font-medium text-slate-900">{t(`disputes.kind.${dispute.kind}`)} · <Link to={`/campaigns/${dispute.campaign.id}`} className="underline">{dispute.campaign.title}</Link></p>
        <StatusBadge status={`dispute_${dispute.status}`} label={t(`disputes.status.${dispute.status}`)} />
      </div>
      <p className="text-xs text-slate-500">
        {t('disputes.parties', { developer: dispute.developer.username ?? '—', tester: dispute.tester.username ?? '—' })}
        {' · '}{t('disputes.opened_on', { date: formatDate(dispute.opened_at, locale) })}
        {' · '}{t(`disputes.opened_by.${dispute.opened_by}`)}
      </p>
    </div>
  )
}

function DisputeDetail({ id, onClose }: { id: number; onClose: () => void }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const detail = useModerationDispute(id)
  const resolve = useResolveDispute()
  const reveal = useDisputeTestingEmail()
  const [email, setEmail] = useState<string | null>(null)
  const [resolution, setResolution] = useState('')
  const [error, setError] = useState<string | null>(null)

  if (detail.isLoading) return <Spinner label={t('common.loading')} />
  const d = detail.data
  if (!d) return <Alert>{t('errors.generic')}</Alert>
  const p = d.participation
  const openerRole = d.opened_by
  const respondentRole = openerRole === 'tester' ? 'developer' : 'tester'

  const decide = async (e: { preventDefault: () => void }, outcome: 'in_favor_of_opener' | 'in_favor_of_respondent') => {
    e.preventDefault()
    if (!resolution.trim()) return setError(t('disputes.resolution_required'))
    setError(null)
    try {
      await resolve.mutateAsync({ id, outcome, resolution: resolution.trim() })
      onClose()
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  const showEmail = async () => {
    try {
      setEmail(await reveal.mutateAsync(id))
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <div className="space-y-3 border-t border-slate-100 pt-3 text-sm">
      <p className="whitespace-pre-line"><strong>{t(`disputes.version_of.${openerRole}`)} :</strong> {d.reason}</p>
      <p className="whitespace-pre-line"><strong>{t(`disputes.version_of.${respondentRole}`)} :</strong> {d.response ?? t('disputes.no_response')}</p>
      <dl className="grid gap-1 text-xs text-slate-600 sm:grid-cols-2">
        <div><dt className="inline">{t('testing.step_participation')} : </dt><dd className="inline">{t(`participation_status.${p.status}`)}</dd></div>
        <div><dt className="inline">{t('disputes.dates')} : </dt><dd className="inline">{formatDate(p.started_at, locale) || '—'} → {formatDate(p.completed_at, locale) || '—'}</dd></div>
        {d.reward && (
          <div><dt className="inline">{t('rewards.title')} : </dt><dd className="inline">{formatMoney(d.reward.amount, d.reward.currency, locale)} · {t(`rewards.status.${d.reward.status}`)}{d.reward.payment_note && ` · ${d.reward.payment_note}`}</dd></div>
        )}
      </dl>
      <AttachmentList attachments={[...(d.attachments ?? []), ...(d.reward?.proofs ?? [])]} />
      <div>
        {email ? (
          <p><span className="text-slate-600">{t('recruitment.testing_email')} :</span> <code className="select-all rounded bg-slate-100 px-1">{email}</code></p>
        ) : (
          <Button variant="secondary" onClick={() => void showEmail()} disabled={reveal.isPending}>{t('testing.show_email')}</Button>
        )}
        <p className="mt-1 text-xs text-slate-500">{t('testing.email_logged')}</p>
      </div>
      {d.reports && d.reports.length > 0 ? (
        <section>
          <h3 className="mb-2 font-medium">{t('disputes.tester_reports')}</h3>
          <ReportList reports={d.reports} />
        </section>
      ) : (
        <p className="text-xs text-slate-500">{t('disputes.no_reports')}</p>
      )}
      {d.status === 'open' ? (
        <form className="space-y-2" onSubmit={(e) => void decide(e, 'in_favor_of_respondent')}>
          {error && <Alert>{error}</Alert>}
          <TextArea label={t('disputes.resolution_label')} maxLength={2000} rows={3} value={resolution} onChange={(e) => setResolution(e.target.value)} help={t('disputes.resolution_help')} />
          <div className="flex flex-wrap gap-2">
            <Button type="button" onClick={(e) => void decide(e, 'in_favor_of_opener')} disabled={resolve.isPending}>{t(`disputes.decide_for.${openerRole}`)}</Button>
            <Button type="submit" disabled={resolve.isPending}>{t(`disputes.decide_for.${respondentRole}`)}</Button>
            <Button type="button" variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
          </div>
          <p className="text-xs text-slate-500">{t(`disputes.effects.${d.kind}`)}</p>
        </form>
      ) : (
        <>
          {d.resolution && <p className="whitespace-pre-line"><strong>{t('disputes.decision')} :</strong> {d.resolution}</p>}
          {d.resolved_by && <p className="text-xs text-slate-500">{t('disputes.resolved_by', { username: d.resolved_by, date: formatDate(d.resolved_at, locale) })}</p>}
        </>
      )}
    </div>
  )
}
