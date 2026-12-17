import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Button, Card, Spinner, StatusBadge, TextArea } from '../../components/ui'
import { formatDate } from '../../lib/format'
import { useMe } from '../auth/useAuth'
import { apiErrorMessage } from '../recruitment/errors'
import Pager from './Pager'
import { useHandleReport, useReport, useReports } from './queries'
import { can } from './sections'
import type { AdminReport, ReportStatus } from './types'

const STATUSES: ReportStatus[] = ['open', 'resolved', 'dismissed']

/** File des signalements : les plus anciens d'abord. */
export default function ReportsPage() {
  const { t } = useTranslation()
  const [status, setStatus] = useState<ReportStatus>('open')
  const [page, setPage] = useState(1)
  const [selected, setSelected] = useState<number | null>(null)
  const list = useReports(status, page)

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">{t('admin.reports.help')}</p>
      <div className="flex flex-wrap gap-2">
        {STATUSES.map((s) => (
          <Button key={s} variant={status === s ? 'primary' : 'secondary'} onClick={() => { setStatus(s); setPage(1); setSelected(null) }}>
            {t(`admin.reports.status.${s}`)}
          </Button>
        ))}
      </div>
      {list.isLoading && <Spinner label={t('common.loading')} />}
      {list.isError && <Alert>{t('errors.generic')}</Alert>}
      {list.data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('admin.reports.empty')}</p></Card>}
      <ul className="space-y-3">
        {list.data?.data.map((r) => (
          <li key={r.id}>
            <Card className="space-y-2">
              <ReportSummary report={r} />
              {selected === r.id ? (
                <ReportDetail id={r.id} onClose={() => setSelected(null)} />
              ) : (
                <Button variant="secondary" onClick={() => setSelected(r.id)}>{t('admin.reports.examine')}</Button>
              )}
            </Card>
          </li>
        ))}
      </ul>
      {list.data && <Pager page={list.data.meta.current_page} lastPage={list.data.meta.last_page} onChange={setPage} />}
    </div>
  )
}

export function ReportSummary({ report }: { report: AdminReport }) {
  const { t, i18n } = useTranslation()
  const { data: me } = useMe()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const memberLink = (id: number | null, username: string | null) =>
    id && can(me?.permissions, 'users.view') ? <Link to={`/admin/members/${id}`} className="underline">{username}</Link> : <span>{username}</span>
  const target = report.target

  return (
    <div className="space-y-1 text-sm">
      <div className="flex flex-wrap items-center gap-2">
        <p className="font-medium text-slate-900">{t(`admin.reports.type.${target?.type ?? 'deleted'}`)} · {t(`reports.reasons.${report.reason}`, { defaultValue: report.reason })}</p>
        <StatusBadge status={`report_${report.status}`} label={t(`admin.reports.status.${report.status}`)} />
        {report.open_reports_on_target !== undefined && report.open_reports_on_target > 1 && (
          <span className="text-xs font-semibold text-red-700">{t('admin.reports.same_target', { count: report.open_reports_on_target })}</span>
        )}
      </div>
      <p className="text-slate-700">
        {target?.type === 'user' && <>{t('admin.reports.member')} : {memberLink(target.id, target.username)} ({t(`admin.account_status.${target.status}`)})</>}
        {target?.type === 'campaign' && <>{t('admin.reports.campaign')} : <Link to={`/campaigns/${target.id}`} className="underline">{target.title}</Link> ({t(`status.${target.status}`, { defaultValue: target.status })}) · {memberLink(target.owner.id, target.owner.username)}</>}
        {target?.type === 'message' && <>{t('admin.reports.message_from')} {memberLink(target.sender.id, target.sender.username)} · {formatDate(target.sent_at, locale)}</>}
        {!target && t('admin.reports.target_deleted')}
      </p>
      {report.details && <p className="whitespace-pre-line text-slate-600">« {report.details} »</p>}
      <p className="text-xs text-slate-500">{t('admin.reports.reported_by', { username: report.reporter ?? '—', date: formatDate(report.created_at, locale) })}</p>
      {report.resolution && (
        <p className="text-xs text-slate-600">{t('admin.reports.decision', { username: report.handled_by ?? '—', date: formatDate(report.handled_at, locale) })} : {report.resolution}</p>
      )}
    </div>
  )
}

function ReportDetail({ id, onClose }: { id: number; onClose: () => void }) {
  const { t } = useTranslation()
  const { data: report, isLoading } = useReport(id)
  const handle = useHandleReport()
  const [resolution, setResolution] = useState('')
  const [error, setError] = useState<string | null>(null)
  if (isLoading || !report) return <Spinner label={t('common.loading')} />

  const run = async (outcome: 'resolve' | 'dismiss') => {
    setError(null)
    if (!resolution.trim()) return setError(t('admin.reports.resolution_required'))
    try {
      await handle.mutateAsync({ id, outcome, resolution: resolution.trim() })
      onClose()
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  return (
    <div className="space-y-3 border-t border-slate-200 pt-3">
      {report.target?.type === 'message' && report.target.body !== undefined && (
        <div className="space-y-1">
          <p className="text-xs text-slate-500">{t('admin.reports.message_logged')}</p>
          {/* Texte brut : jamais interprété comme du HTML. */}
          <p className="whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm text-slate-800">{report.target.body}</p>
        </div>
      )}
      {report.status === 'open' ? (
        <>
          <p className="text-sm text-slate-600">{t('admin.reports.actions_help')}</p>
          {error && <Alert>{error}</Alert>}
          <TextArea label={t('admin.reports.resolution')} rows={2} maxLength={2000} value={resolution} onChange={(e) => setResolution(e.target.value)} />
          <div className="flex flex-wrap gap-2">
            <Button disabled={handle.isPending} onClick={() => void run('resolve')}>{t('admin.reports.resolve')}</Button>
            <Button variant="secondary" disabled={handle.isPending} onClick={() => void run('dismiss')}>{t('admin.reports.dismiss')}</Button>
            <Button variant="secondary" onClick={onClose}>{t('common.cancel')}</Button>
          </div>
        </>
      ) : (
        <Button variant="secondary" onClick={onClose}>{t('admin.reports.close')}</Button>
      )}
    </div>
  )
}
