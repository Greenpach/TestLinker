import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useParams } from 'react-router'
import { AttachmentUpload } from '../../components/Attachments'
import { Alert, AppIcon, Button, Card, SelectField, Spinner, StatusBadge, TextArea, TextField } from '../../components/ui'
import { formatDate } from '../../lib/format'
import type { Candidacy, ReportType } from '../../lib/types'
import MessageButton from '../messages/MessageButton'
import { apiErrorMessage } from '../recruitment/errors'
import DisputeBox from '../rewards/DisputeBox'
import RewardBox from '../rewards/RewardBox'
import { ANDROID_TEST_DAYS, androidCounter, testerActions } from './participation'
import ReportList from './ReportList'
import { type ReportInput, useDeclare, useMyCandidacy, useMyReports, useMyTestLink, useRewardDecision, useSubmitReport } from './queries'

/** Espace du testeur pour une campagne (§6.4, §6.5) : lien privé, début et fin déclarés, rapports. */
export default function MyTestPage() {
  const { id } = useParams()
  const { t } = useTranslation()
  const candidacy = useMyCandidacy(Number(id))
  if (candidacy.isLoading) return <Spinner label={t('common.loading')} />
  if (!candidacy.data) return <Alert>{t('errors.not_found')}</Alert>
  return <TestSpace candidacy={candidacy.data} />
}

function TestSpace({ candidacy }: { candidacy: Candidacy }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const [revealed, setRevealed] = useState(false)
  const link = useMyTestLink(candidacy.id, candidacy.has_test_link && revealed)
  const participation = candidacy.participation
  const actions = testerActions(participation?.status)
  const reports = useMyReports(candidacy.id, (participation?.reports_count ?? 0) > 0)
  const declare = useDeclare(candidacy.id)
  const rewardDecision = useRewardDecision(candidacy.id)
  const [error, setError] = useState<string | null>(null)
  const [reportOpen, setReportOpen] = useState(false)
  const counter = androidCounter(candidacy.campaign.platforms, participation?.started_at)

  const step = async (name: 'start' | 'complete') => {
    if (name === 'complete' && !window.confirm(t('testing.complete_confirm'))) return
    setError(null)
    try {
      await declare.mutateAsync(name)
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <Link to="/candidacies" className="text-sm text-brand-700 underline">{t('testing.back')}</Link>
      <header className="flex flex-wrap items-center gap-3">
        <AppIcon url={candidacy.campaign.application.icon_url} name={candidacy.campaign.application.name} size={48} />
        <div className="min-w-0 flex-1">
          <h1 className="text-2xl font-semibold">{candidacy.campaign.title}</h1>
          <p className="text-sm text-slate-600">{candidacy.campaign.application.name}</p>
        </div>
        {participation && <StatusBadge status={`participation_${participation.status}`} label={t(`participation_status.${participation.status}`)} />}
        <MessageButton candidateId={candidacy.id} />
      </header>
      {error && <Alert>{error}</Alert>}

      <Card className="space-y-3">
        <h2 className="text-lg font-semibold">{t('testing.my_link')}</h2>
        {!candidacy.has_test_link ? (
          <p className="text-sm text-slate-600">{t(`recruitment.explain.${candidacy.status}`)}</p>
        ) : !revealed ? (
          <>
            <Alert kind="info">{t('testing.external_warning')}</Alert>
            <Button onClick={() => setRevealed(true)}>{t('testing.show_link')}</Button>
          </>
        ) : link.isLoading ? (
          <Spinner label={t('common.loading')} />
        ) : link.data ? (
          <div className="space-y-2 text-sm">
            <a href={link.data.test_url} target="_blank" rel="noopener noreferrer nofollow" referrerPolicy="no-referrer" className="break-all font-medium text-brand-700 underline">
              {link.data.test_url}
            </a>
            <p className="text-xs text-slate-500">{t('testing.link_sent_on', { date: formatDate(link.data.sent_at, locale) })}</p>
            {link.data.instructions && (
              <div>
                <p className="font-medium text-slate-800">{t('testing.instructions')}</p>
                <p className="whitespace-pre-line text-slate-700">{link.data.instructions}</p>
              </div>
            )}
            <p className="text-xs text-slate-500">{t('testing.viewed_note')}</p>
          </div>
        ) : (
          <Alert>{t('errors.generic')}</Alert>
        )}
      </Card>

      {participation && candidacy.status === 'link_sent' && (
        <Card className="space-y-3">
          <h2 className="text-lg font-semibold">{t('testing.my_participation')}</h2>
          <p className="text-sm text-slate-700">{t(`testing.explain.${participation.status}`)}</p>
          {participation.reason && (participation.status === 'disputed' || participation.status === 'rejected') && (
            <p className="whitespace-pre-line text-sm text-slate-600"><strong>{t('recruitment.reason')} :</strong> {participation.reason}</p>
          )}
          {participation.clarification && (
            <Alert kind="info">
              <strong>{t('testing.details_asked')}</strong>
              <span className="mt-1 block whitespace-pre-line">{participation.clarification.message}</span>
            </Alert>
          )}
          {participation.dispute && <DisputeBox dispute={participation.dispute} />}
          {participation.reward && (
            <RewardBox
              role="tester"
              reward={participation.reward}
              busy={rewardDecision.isPending}
              onConfirm={() => rewardDecision.mutateAsync({ action: 'received' })}
              onContest={(reason) => rewardDecision.mutateAsync({ action: 'contest', reason })}
            />
          )}
          {counter && (
            <div className="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
              <p className="font-medium">
                {counter.done
                  ? t('testing.counter_done', { days: ANDROID_TEST_DAYS })
                  : t('testing.counter', { day: counter.day, days: ANDROID_TEST_DAYS, date: formatDate(counter.endsOn.toISOString(), locale) })}
              </p>
              <p className="mt-1 text-xs text-slate-500">{t('testing.counter_note')}</p>
            </div>
          )}
          <div className="flex flex-wrap gap-2">
            {actions.includes('start') && <Button onClick={() => void step('start')} disabled={declare.isPending}>{t('testing.start')}</Button>}
            {actions.includes('report') && !reportOpen && <Button variant="secondary" onClick={() => setReportOpen(true)}>{t('testing.new_report')}</Button>}
            {actions.includes('complete') && <Button onClick={() => void step('complete')} disabled={declare.isPending}>{t('testing.complete')}</Button>}
          </div>
          <p className="text-xs text-slate-500">{t('catalog.declarative_help')}</p>
          {reportOpen && <ReportForm candidacyId={candidacy.id} onDone={() => setReportOpen(false)} />}
          {reports.data && (
            <section>
              <h3 className="mb-2 font-medium">{t('testing.my_reports')}</h3>
              <ReportList
                reports={reports.data}
                renderActions={(r) => actions.includes('report') && (
                  <AttachmentUpload path={`/me/candidacies/${candidacy.id}/reports/${r.id}/attachments`} count={r.attachments?.length ?? 0} />
                )}
              />
            </section>
          )}
        </Card>
      )}
    </div>
  )
}

const TYPES: ReportType[] = ['bug', 'suggestion', 'experience']

function ReportForm({ candidacyId, onDone }: { candidacyId: number; onDone: () => void }) {
  const { t } = useTranslation()
  const submit = useSubmitReport(candidacyId)
  const [values, setValues] = useState<ReportInput>({ type: 'bug', description: '' })
  const [error, setError] = useState<string | null>(null)
  const set = (key: keyof ReportInput) => (e: { target: { value: string } }) => setValues((v) => ({ ...v, [key]: e.target.value }))

  const send = async (e: FormEvent) => {
    e.preventDefault()
    if (!values.description.trim()) return setError(t('testing.description_required'))
    setError(null)
    const clean = Object.fromEntries(Object.entries(values).map(([k, v]) => [k, typeof v === 'string' ? v.trim() || undefined : v])) as unknown as ReportInput
    try {
      await submit.mutateAsync(clean)
      onDone()
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <form onSubmit={(e) => void send(e)} className="space-y-3 border-t border-slate-100 pt-3">
      {error && <Alert>{error}</Alert>}
      <SelectField label={t('testing.report_type')} value={values.type} onChange={set('type')}>
        {TYPES.map((type) => <option key={type} value={type}>{t(`testing.report_types.${type}`)}</option>)}
      </SelectField>
      <TextField label={`${t('testing.report_fields.features_tested')} (${t('common.optional')})`} maxLength={500} value={values.features_tested ?? ''} onChange={set('features_tested')} />
      <TextArea label={t('testing.report_fields.description')} required maxLength={5000} rows={4} value={values.description} onChange={set('description')} />
      {values.type === 'bug' && (
        <>
          <TextArea label={`${t('testing.report_fields.steps')} (${t('common.optional')})`} maxLength={5000} rows={3} value={values.steps ?? ''} onChange={set('steps')} />
          <TextArea label={`${t('testing.report_fields.expected')} (${t('common.optional')})`} maxLength={2000} rows={2} value={values.expected ?? ''} onChange={set('expected')} />
          <TextArea label={`${t('testing.report_fields.actual')} (${t('common.optional')})`} maxLength={2000} rows={2} value={values.actual ?? ''} onChange={set('actual')} />
        </>
      )}
      <TextArea label={`${t('testing.report_fields.suggestions')} (${t('common.optional')})`} maxLength={5000} rows={2} value={values.suggestions ?? ''} onChange={set('suggestions')} />
      <div className="flex gap-2">
        <Button type="submit" disabled={submit.isPending}>{t('testing.send_report')}</Button>
        <Button type="button" variant="secondary" onClick={onDone}>{t('common.cancel')}</Button>
      </div>
    </form>
  )
}
