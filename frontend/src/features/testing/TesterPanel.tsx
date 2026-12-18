import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, StatusBadge, TextArea, TextField } from '../../components/ui'
import { formatDate } from '../../lib/format'
import type { Campaign, Candidate, TestReport } from '../../lib/types'
import { apiErrorMessage } from '../recruitment/errors'
import DisputeBox from '../rewards/DisputeBox'
import RewardBox from '../rewards/RewardBox'
import { canReview } from './participation'
import ReportList from './ReportList'
import { type OwnerAction, useCandidateReports, useOwnerTestingAction, useReplyToReport, useRevealTestingEmail, useTestLinks } from './queries'

/**
 * Suivi d'un testeur sélectionné, côté développeur (§6.4, §6.5) : e-mail de test (affichage journalisé),
 * guide de la plateforme, ajout déclaré dans la console, envoi du lien, participation et rapports.
 */
export default function TesterPanel({ campaign, candidate }: { campaign: Campaign; candidate: Candidate }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const reveal = useRevealTestingEmail(campaign.id)
  const action = useOwnerTestingAction(campaign.id)
  const [email, setEmail] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [done, setDone] = useState<string | null>(null)
  const [linkForm, setLinkForm] = useState(false)
  const [url, setUrl] = useState('')
  const [instructions, setInstructions] = useState('')
  const [contest, setContest] = useState(false)
  const [reason, setReason] = useState('')
  const [askForm, setAskForm] = useState(false)
  const [question, setQuestion] = useState('')
  const [showHistory, setShowHistory] = useState(false)
  const [showReports, setShowReports] = useState(false)
  const links = useTestLinks(campaign.id, candidate.id, showHistory)
  const reports = useCandidateReports(campaign.id, candidate.id, showReports)
  const participation = candidate.participation
  const busy = action.isPending

  const run = async (name: OwnerAction, body?: Record<string, unknown>, success?: string) => {
    setError(null)
    setDone(null)
    try {
      await action.mutateAsync({ candidate, action: name, body })
      if (success) setDone(success)
      return true
    } catch (e) {
      setError(apiErrorMessage(e, t))
      return false
    }
  }

  const showEmail = async () => {
    setError(null)
    try {
      setEmail(await reveal.mutateAsync(candidate))
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  const sendLink = async (e: FormEvent) => {
    e.preventDefault()
    if (!/^https:\/\/\S+\.\S+/i.test(url.trim())) return setError(t('testing.url_invalid'))
    if (await run('test-link', { test_url: url.trim(), instructions: instructions.trim() || null }, t('testing.done.link_sent'))) {
      setLinkForm(false)
      setUrl('')
      setInstructions('')
    }
  }

  const sendQuestion = async (e: FormEvent) => {
    e.preventDefault()
    if (!question.trim()) return
    if (await run('participation/request-details', { message: question.trim() }, t('testing.done.details_requested'))) {
      setAskForm(false)
      setQuestion('')
    }
  }

  const sendContest = async (e: FormEvent) => {
    e.preventDefault()
    if (!reason.trim()) return setError(t('recruitment.reason_required'))
    if (await run('participation/contest', { reason: reason.trim() }, t('testing.done.contested'))) {
      setContest(false)
      setReason('')
    }
  }

  return (
    <div className="mt-3 space-y-3 border-t border-slate-100 pt-3 text-sm">
      {error && <Alert>{error}</Alert>}
      {done && <Alert kind="success">{done}</Alert>}

      {/* 1. E-mail de test et guide de la plateforme */}
      <div className="space-y-1">
        <p className="font-medium text-slate-800">{t('testing.step_console')}</p>
        {!candidate.has_testing_email ? (
          <p className="text-slate-600">{t('testing.no_testing_email')}</p>
        ) : email ? (
          <p><span className="text-slate-600">{t('recruitment.testing_email')} :</span> <code className="select-all rounded bg-slate-100 px-1">{email}</code></p>
        ) : (
          <Button variant="secondary" onClick={() => void showEmail()} disabled={reveal.isPending}>{t('testing.show_email')}</Button>
        )}
        <p className="text-xs text-slate-500">{t('testing.email_logged')}</p>
        <ul className="list-disc space-y-0.5 pl-5 text-xs text-slate-600">
          {campaign.platforms.map((p) => <li key={p}>{t(`testing.guide.${p}`)}</li>)}
        </ul>
        {candidate.status === 'selected' && (
          <Button onClick={() => void run('console-added', undefined, t('testing.done.console_added'))} disabled={busy}>{t('testing.confirm_console')}</Button>
        )}
        {candidate.console_added_at && (
          <p className="text-xs text-slate-500">{t('testing.console_declared', { date: formatDate(candidate.console_added_at, locale) })}</p>
        )}
      </div>

      {/* 2. Lien de test */}
      {(candidate.status === 'console_added' || candidate.status === 'link_sent') && (
        <div className="space-y-1">
          <p className="font-medium text-slate-800">{t('testing.step_link')}</p>
          {candidate.link && (
            <p className="text-xs text-slate-600">
              {t('testing.link_sent_on', { date: formatDate(candidate.link.sent_at, locale) })} ·{' '}
              {candidate.link.viewed_at ? t('testing.link_viewed_on', { date: formatDate(candidate.link.viewed_at, locale) }) : t('testing.link_not_viewed')}
            </p>
          )}
          {!linkForm ? (
            <div className="flex flex-wrap gap-2">
              <Button variant={candidate.link ? 'secondary' : 'primary'} onClick={() => setLinkForm(true)}>{t(candidate.link ? 'testing.resend_link' : 'testing.send_link')}</Button>
              {candidate.link && (
                <Button variant="secondary" onClick={() => setShowHistory((v) => !v)}>{t('testing.history')}</Button>
              )}
            </div>
          ) : (
            <form onSubmit={(e) => void sendLink(e)} className="space-y-2">
              <TextField label={t('testing.url')} type="url" inputMode="url" required maxLength={2048} value={url} onChange={(e) => setUrl(e.target.value)} help={t('testing.url_help')} />
              <TextArea label={`${t('testing.instructions')} (${t('common.optional')})`} maxLength={5000} rows={3} value={instructions} onChange={(e) => setInstructions(e.target.value)} />
              {candidate.link && <p className="text-xs text-slate-500">{t('testing.resend_help')}</p>}
              <div className="flex gap-2">
                <Button type="submit" disabled={busy}>{t(candidate.link ? 'testing.resend_link' : 'testing.send_link')}</Button>
                <Button type="button" variant="secondary" onClick={() => setLinkForm(false)}>{t('common.cancel')}</Button>
              </div>
            </form>
          )}
          {showHistory && links.data && (
            <ul className="space-y-1 text-xs text-slate-600">
              {links.data.map((l) => (
                <li key={l.id} className={l.superseded_at ? 'line-through' : ''}>
                  {formatDate(l.sent_at, locale)} · <span className="break-all">{l.test_url}</span>
                  {l.viewed_at && ` · ${t('testing.link_viewed_on', { date: formatDate(l.viewed_at, locale) })}`}
                </li>
              ))}
            </ul>
          )}
        </div>
      )}

      {/* 3. Participation */}
      {participation && (
        <div className="space-y-2">
          <div className="flex flex-wrap items-center gap-2">
            <p className="font-medium text-slate-800">{t('testing.step_participation')}</p>
            <StatusBadge status={`participation_${participation.status}`} label={t(`participation_status.${participation.status}`)} />
          </div>
          <p className="text-xs text-slate-500">
            {participation.started_at && t('testing.started_on', { date: formatDate(participation.started_at, locale) })}
            {participation.completed_at && ` · ${t('testing.completed_on', { date: formatDate(participation.completed_at, locale) })}`}
            {` · ${t('testing.reports_count', { count: participation.reports_count })}`}
          </p>
          {participation.reason && (participation.status === 'disputed' || participation.status === 'rejected') && (
            <p className="whitespace-pre-line text-xs text-slate-600"><strong>{t('recruitment.reason')} :</strong> {participation.reason}</p>
          )}
          {participation.clarification && (
            <p className="whitespace-pre-line text-xs text-slate-600">
              <strong>{t('testing.details_pending', { date: formatDate(participation.clarification.requested_at, locale) })}</strong> {participation.clarification.message}
            </p>
          )}
          <div className="flex flex-wrap gap-2">
            {['started', 'feedback_submitted', 'completed'].includes(participation.status) && !askForm && (
              <Button variant="secondary" onClick={() => setAskForm(true)} disabled={busy}>{t('testing.request_details')}</Button>
            )}
            {participation.reports_count > 0 && (
              <Button variant="secondary" onClick={() => setShowReports((v) => !v)}>{t('testing.see_reports')}</Button>
            )}
            {canReview(participation) && !contest && (
              <>
                <Button onClick={() => void run('participation/validate', undefined, t('testing.done.validated'))} disabled={busy}>{t('testing.validate')}</Button>
                <Button variant="danger" onClick={() => setContest(true)} disabled={busy}>{t('testing.contest')}</Button>
              </>
            )}
          </div>
          {askForm && (
            <form onSubmit={(e) => void sendQuestion(e)} className="space-y-2">
              <TextArea label={t('testing.request_details_label')} required maxLength={2000} rows={3} value={question} onChange={(e) => setQuestion(e.target.value)} help={t('testing.request_details_help')} />
              <div className="flex gap-2">
                <Button type="submit" disabled={busy || !question.trim()}>{t('testing.request_details_send')}</Button>
                <Button type="button" variant="secondary" onClick={() => setAskForm(false)}>{t('common.cancel')}</Button>
              </div>
            </form>
          )}
          {contest && (
            <form onSubmit={(e) => void sendContest(e)} className="space-y-2">
              <TextArea label={t('recruitment.reason_label')} maxLength={2000} value={reason} onChange={(e) => setReason(e.target.value)} help={t('testing.contest_help')} />
              <div className="flex gap-2">
                <Button type="submit" variant="danger" disabled={busy}>{t('testing.contest')}</Button>
                <Button type="button" variant="secondary" onClick={() => setContest(false)}>{t('common.cancel')}</Button>
              </div>
            </form>
          )}
          {showReports && reports.data && (
            <ReportList reports={reports.data} renderActions={(r) => <ReplyForm campaignId={campaign.id} candidateId={candidate.id} report={r} />} />
          )}
          {participation.dispute && <DisputeBox dispute={participation.dispute} />}
          {participation.reward && (
            <RewardBox
              role="developer"
              reward={participation.reward}
              busy={busy}
              onDeclarePaid={(note) => action.mutateAsync({ candidate, action: 'reward/paid', body: { note } })}
              proofUploadPath={`/campaigns/${campaign.id}/candidates/${candidate.id}/reward/proof`}
            />
          )}
        </div>
      )}
    </div>
  )
}

function ReplyForm({ campaignId, candidateId, report }: { campaignId: number; candidateId: number; report: TestReport }) {
  const { t } = useTranslation()
  const reply = useReplyToReport(campaignId, candidateId)
  const [open, setOpen] = useState(false)
  const [text, setText] = useState(report.developer_reply ?? '')
  const [error, setError] = useState<string | null>(null)

  if (!open) {
    return <Button variant="secondary" className="mt-2" onClick={() => setOpen(true)}>{t(report.handled_at ? 'testing.edit_reply' : 'testing.reply')}</Button>
  }
  const submit = async (e: FormEvent) => {
    e.preventDefault()
    setError(null)
    try {
      await reply.mutateAsync({ report, reply: text.trim() })
      setOpen(false)
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }
  return (
    <form onSubmit={(e) => void submit(e)} className="mt-2 space-y-2">
      {error && <Alert>{error}</Alert>}
      <TextArea label={`${t('testing.reply_label')} (${t('common.optional')})`} maxLength={2000} rows={2} value={text} onChange={(e) => setText(e.target.value)} />
      <div className="flex gap-2">
        <Button type="submit" disabled={reply.isPending}>{t('testing.mark_handled')}</Button>
        <Button type="button" variant="secondary" onClick={() => setOpen(false)}>{t('common.cancel')}</Button>
      </div>
    </form>
  )
}
