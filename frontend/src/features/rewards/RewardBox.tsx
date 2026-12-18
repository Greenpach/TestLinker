import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, StatusBadge, TextArea, TextField } from '../../components/ui'
import { AttachmentList, AttachmentUpload } from '../../components/Attachments'
import { formatDate, formatMoney } from '../../lib/format'
import type { RewardRecord } from '../../lib/types'
import { apiErrorMessage } from '../recruitment/errors'
import { type RewardRole, rewardActions } from './reward'

interface Props {
  role: RewardRole
  reward: RewardRecord
  busy?: boolean
  onDeclarePaid?: (note: string | null) => Promise<unknown>
  onConfirm?: () => Promise<unknown>
  onContest?: (reason: string) => Promise<unknown>
  /** Adresse d'envoi d'une preuve de paiement (développeur seulement). */
  proofUploadPath?: string
}

/**
 * Récompense d'une participation, pour le testeur ou le développeur. Le paiement se fait hors de la plateforme :
 * on n'enregistre que les déclarations des deux parties. Aucune coordonnée bancaire n'est demandée.
 */
export default function RewardBox({ role, reward, busy, onDeclarePaid, onConfirm, onContest, proofUploadPath }: Props) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const actions = rewardActions(role, reward)
  const [form, setForm] = useState<'paid' | 'contest' | null>(null)
  const [text, setText] = useState('')
  const [error, setError] = useState<string | null>(null)

  const run = async (fn: () => Promise<unknown>) => {
    setError(null)
    try {
      await fn()
      setForm(null)
      setText('')
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  const submit = (e: FormEvent) => {
    e.preventDefault()
    if (form === 'paid' && onDeclarePaid) return void run(() => onDeclarePaid(text.trim() || null))
    if (form === 'contest' && onContest) {
      if (!text.trim()) return setError(t('recruitment.reason_required'))
      return void run(() => onContest(text.trim()))
    }
  }

  const confirm = () => {
    if (onConfirm && window.confirm(t('rewards.confirm_received_prompt'))) void run(onConfirm)
  }

  return (
    <section className="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm" aria-label={t('rewards.title')}>
      <div className="flex flex-wrap items-center gap-2">
        <p className="font-medium text-slate-800">{t('rewards.title')} : {formatMoney(reward.amount, reward.currency, locale)}</p>
        <StatusBadge status={`reward_${reward.status}`} label={t(`rewards.status.${reward.status}`)} />
      </div>
      <p className="text-slate-700">{t(`rewards.explain_${role}.${reward.status}`)}</p>
      {reward.paid_declared_at && (
        <p className="text-xs text-slate-500">
          {t('rewards.paid_declared_on', { date: formatDate(reward.paid_declared_at, locale) })}
          {reward.payment_note && ` · ${reward.payment_note}`}
        </p>
      )}
      {reward.received_at && <p className="text-xs text-slate-500">{t('rewards.received_on', { date: formatDate(reward.received_at, locale) })}</p>}
      {error && <Alert>{error}</Alert>}
      {!form && actions.length > 0 && (
        <div className="flex flex-wrap gap-2">
          {actions.includes('declare_paid') && <Button onClick={() => setForm('paid')} disabled={busy}>{t('rewards.declare_paid')}</Button>}
          {actions.includes('confirm_received') && <Button onClick={confirm} disabled={busy}>{t('rewards.confirm_received')}</Button>}
          {actions.includes('contest') && <Button variant="danger" onClick={() => setForm('contest')} disabled={busy}>{t('rewards.contest')}</Button>}
        </div>
      )}
      {form && (
        <form onSubmit={submit} className="space-y-2">
          {form === 'paid' ? (
            <TextField label={`${t('rewards.payment_note')} (${t('common.optional')})`} maxLength={500} value={text} onChange={(e) => setText(e.target.value)} help={t('rewards.payment_note_help')} />
          ) : (
            <TextArea label={t('recruitment.reason_label')} maxLength={2000} rows={3} value={text} onChange={(e) => setText(e.target.value)} help={t('rewards.contest_help')} />
          )}
          <div className="flex gap-2">
            <Button type="submit" variant={form === 'contest' ? 'danger' : 'primary'} disabled={busy}>{t(form === 'paid' ? 'rewards.declare_paid' : 'rewards.contest')}</Button>
            <Button type="button" variant="secondary" onClick={() => setForm(null)}>{t('common.cancel')}</Button>
          </div>
        </form>
      )}
      <p className="text-xs text-slate-500">{t('rewards.offplatform_note')}</p>
      <AttachmentList attachments={reward.proofs ?? []} />
      {proofUploadPath && ['paid_declared', 'received', 'contested'].includes(reward.status) && (
        <AttachmentUpload path={proofUploadPath} count={reward.proofs?.length ?? 0} help={t('attachments.proof_help')} />
      )}
    </section>
  )
}
