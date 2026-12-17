import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, Spinner, StatusBadge, TextArea } from '../../components/ui'
import { formatDate } from '../../lib/format'
import type { Campaign, Candidate } from '../../lib/types'
import MessageButton from '../messages/MessageButton'
import TesterPanel from '../testing/TesterPanel'
import { ACTIVE_STATUSES, type CandidateAction, REASON_REQUIRED, candidateActions } from './candidacy'
import { apiErrorMessage } from './errors'
import { useCandidateAction, useCandidates } from './queries'

const FILTERS = ['', 'pending', 'waitlisted', 'active', 'rejected', 'withdrawn'] as const

/**
 * Candidats d'une campagne, côté développeur. Il choisit lui-même ses testeurs :
 * aucune sélection ni promotion automatique (§2, Q1).
 */
export default function CandidatesSection({ campaign }: { campaign: Campaign }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const [filter, setFilter] = useState<(typeof FILTERS)[number]>('')
  const { data, isLoading, isError } = useCandidates(campaign.id, filter)
  const action = useCandidateAction(campaign.id)
  const [pending, setPending] = useState<{ candidate: Candidate; action: CandidateAction } | null>(null)
  const [reason, setReason] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [done, setDone] = useState<string | null>(null)

  const capacity = data?.meta.capacity ?? campaign.capacity
  const active = data?.meta.active ?? 0
  const full = active >= capacity

  const run = async (candidate: Candidate, name: CandidateAction, why?: string) => {
    setError(null)
    setDone(null)
    try {
      await action.mutateAsync({ candidate, action: name, reason: why })
      setPending(null)
      setReason('')
      setDone(t(`recruitment.done.${name}`, { username: candidate.member.username ?? '' }))
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  const onClick = (candidate: Candidate, name: CandidateAction) => {
    if (name === 'select') return void run(candidate, name)
    setPending({ candidate, action: name })
    setReason('')
  }

  const confirm = (e: FormEvent) => {
    e.preventDefault()
    if (!pending) return
    if (REASON_REQUIRED.includes(pending.action) && !reason.trim()) return setError(t('recruitment.reason_required'))
    void run(pending.candidate, pending.action, reason.trim() || undefined)
  }

  return (
    <section className="space-y-3" aria-labelledby="candidates-title">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h2 id="candidates-title" className="text-lg font-semibold">{t('recruitment.candidates')}</h2>
        <p className="text-sm text-slate-600">{t('recruitment.places', { active, capacity })}</p>
      </div>
      <p className="text-xs text-slate-500">{t('recruitment.manual_help')}</p>

      <div role="group" aria-label={t('recruitment.filter')} className="flex flex-wrap gap-1.5">
        {FILTERS.map((f) => (
          <button
            key={f || 'all'}
            type="button"
            aria-pressed={filter === f}
            onClick={() => setFilter(f)}
            className={`rounded-full border px-3 py-1 text-xs font-medium ${filter === f ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'}`}
          >
            {t(`recruitment.filters.${f || 'all'}`)}
          </button>
        ))}
      </div>

      {error && <Alert>{error}</Alert>}
      {done && <Alert kind="success">{done}</Alert>}
      {isLoading && <Spinner label={t('common.loading')} />}
      {isError && <Alert>{t('errors.generic')}</Alert>}
      {data?.data.length === 0 && <p className="text-sm text-slate-600">{t('recruitment.no_candidates')}</p>}

      <ul className="space-y-2">
        {data?.data.map((c) => (
          <li key={c.id} className="rounded-xl border border-slate-200 bg-white p-4">
            <div className="flex flex-wrap items-center gap-3">
              <span className="w-8 text-xs text-slate-500" title={t('recruitment.position')}>#{c.queue_position}</span>
              <div className="min-w-0 flex-1">
                <p className="font-medium text-slate-900">{c.member.username ?? t('recruitment.deleted_member')}</p>
                <p className="text-xs text-slate-500">
                  {t('recruitment.applied_on', { date: formatDate(c.applied_at, locale) })}
                  {c.member.country_code && ` · ${c.member.country_code}`}
                  {c.device && ` · ${[t(`devices.kinds.${c.device.kind}`, { defaultValue: c.device.kind }), c.device.model, c.device.os_name, c.device.os_version].filter(Boolean).join(' ')}`}
                </p>
              </div>
              <StatusBadge status={`candidate_${c.status}`} label={t(`candidate_status.${c.status}`)} />
            </div>
            {c.reason && <p className="mt-2 whitespace-pre-line text-xs text-slate-600"><strong>{t('recruitment.reason')} :</strong> {c.reason}</p>}
            <div className="mt-3 flex flex-wrap gap-2">
              {candidateActions(c.status, campaign.status, full, c.participation?.status).map((name) => (
                <Button key={name} variant={name === 'select' ? 'primary' : 'secondary'} onClick={() => onClick(c, name)} disabled={action.isPending}>
                  {t(`recruitment.actions.${name}`)}
                </Button>
              ))}
              {c.member.username && <MessageButton candidateId={c.id} />}
            </div>
            {ACTIVE_STATUSES.includes(c.status) && <TesterPanel campaign={campaign} candidate={c} />}
            {pending?.candidate.id === c.id && (
              <form onSubmit={confirm} className="mt-3 space-y-2 border-t border-slate-100 pt-3">
                <TextArea
                  label={REASON_REQUIRED.includes(pending.action) ? t('recruitment.reason_label') : `${t('recruitment.reason_label')} (${t('common.optional')})`}
                  value={reason}
                  maxLength={2000}
                  onChange={(e) => setReason(e.target.value)}
                  help={t(`recruitment.reason_help.${pending.action}`)}
                />
                <div className="flex gap-2">
                  <Button type="submit" variant={pending.action === 'restore' ? 'primary' : 'danger'} disabled={action.isPending}>
                    {t(`recruitment.actions.${pending.action}`)}
                  </Button>
                  <Button type="button" variant="secondary" onClick={() => setPending(null)}>{t('common.cancel')}</Button>
                </div>
              </form>
            )}
          </li>
        ))}
      </ul>
    </section>
  )
}
