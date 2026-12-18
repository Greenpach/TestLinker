import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import MessageButton from '../messages/MessageButton'
import { Alert, AppIcon, Button, Card, Spinner, StatusBadge } from '../../components/ui'
import { formatDate } from '../../lib/format'
import type { Candidacy } from '../../lib/types'
import { ACTIVE_STATUSES, canWithdraw } from './candidacy'
import { apiErrorMessage } from './errors'
import { useMyCandidacies, useWithdraw } from './queries'

/** « Mes candidatures » : statut, position, motif éventuel et retrait. */
export default function MyCandidaciesPage() {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const { data, isLoading, isError } = useMyCandidacies()
  const withdraw = useWithdraw()
  const [error, setError] = useState<string | null>(null)

  const onWithdraw = async (candidacy: Candidacy) => {
    const key = ACTIVE_STATUSES.includes(candidacy.status) ? 'recruitment.withdraw_confirm_selected' : 'recruitment.withdraw_confirm'
    if (!window.confirm(t(key))) return
    setError(null)
    try {
      await withdraw.mutateAsync(candidacy)
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <h1 className="text-2xl font-semibold">{t('recruitment.mine_title')}</h1>
      {isLoading && <Spinner label={t('common.loading')} />}
      {isError && <Alert>{t('errors.generic')}</Alert>}
      {error && <Alert>{error}</Alert>}
      {data?.data.length === 0 && (
        <Card className="space-y-2">
          <p className="text-sm text-slate-600">{t('recruitment.mine_empty')}</p>
          <Link to="/" className="text-sm text-brand-700 underline">{t('recruitment.browse')}</Link>
        </Card>
      )}
      <ul className="space-y-3">
        {data?.data.map((c) => (
          <li key={c.id}>
            <Card className="space-y-3">
              <div className="flex flex-wrap items-start gap-3">
                <AppIcon url={c.campaign.application.icon_url} name={c.campaign.application.name} size={40} />
                <div className="min-w-0 flex-1">
                  <Link to={`/campaigns/${c.campaign.id}`} className="font-medium text-slate-900 underline">{c.campaign.title}</Link>
                  <p className="text-xs text-slate-500">
                    {c.campaign.application.name} · {t('recruitment.applied_on', { date: formatDate(c.applied_at, locale) })}
                  </p>
                </div>
                <StatusBadge status={`candidate_${c.status}`} label={t(`candidate_status.${c.status}`)} />
              </div>
              <p className="text-sm text-slate-700">{t(`recruitment.explain.${c.status}`)}</p>
              {c.reason && (c.status === 'rejected' || c.status === 'waitlisted') && (
                <p className="whitespace-pre-line text-sm text-slate-600"><strong>{t('recruitment.reason')} :</strong> {c.reason}</p>
              )}
              <dl className="grid gap-1 text-xs text-slate-500 sm:grid-cols-2">
                {c.testing_email && <div><dt className="inline">{t('recruitment.testing_email')} : </dt><dd className="inline">{c.testing_email}</dd></div>}
                <div><dt className="inline">{t('recruitment.position')} : </dt><dd className="inline">{c.queue_position}</dd></div>
              </dl>
              {c.participation && c.status === 'link_sent' && (
                <p className="text-sm"><span className="text-slate-600">{t('testing.step_participation')} :</span> <StatusBadge status={`participation_${c.participation.status}`} label={t(`participation_status.${c.participation.status}`)} /></p>
              )}
              {c.has_test_link && (
                <Link to={`/candidacies/${c.id}/test`} className="inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-medium text-white hover:bg-brand-800">{t('testing.open_space')}</Link>
              )}
              <div><MessageButton candidateId={c.id} /></div>
              {canWithdraw(c.status, c.campaign.status, c.participation?.status) && (
                <Button variant="secondary" onClick={() => void onWithdraw(c)} disabled={withdraw.isPending}>{t('recruitment.withdraw')}</Button>
              )}
            </Card>
          </li>
        ))}
      </ul>
    </div>
  )
}
