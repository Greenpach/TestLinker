import { type FormEvent, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, StatusBadge, TextArea } from '../../components/ui'
import { AttachmentList, AttachmentUpload } from '../../components/Attachments'
import { formatDate } from '../../lib/format'
import type { DisputeSummary } from '../../lib/types'
import { apiErrorMessage } from '../recruitment/errors'
import { useDisputeAction } from './queries'
import { disputeWonByMe } from './reward'

/** Un litige, vu par l'une des deux parties : les deux versions, la décision, et répondre ou retirer. */
export default function DisputeBox({ dispute }: { dispute: DisputeSummary }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const action = useDisputeAction()
  const [open, setOpen] = useState(false)
  const [text, setText] = useState(dispute.response ?? '')
  const [error, setError] = useState<string | null>(null)
  const won = disputeWonByMe(dispute)

  const run = async (name: 'respond' | 'withdraw', response?: string) => {
    setError(null)
    try {
      await action.mutateAsync({ dispute, action: name, response })
      setOpen(false)
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  const respond = (e: FormEvent) => {
    e.preventDefault()
    if (!text.trim()) return setError(t('disputes.response_required'))
    void run('respond', text.trim())
  }

  const withdraw = () => {
    if (window.confirm(t(`disputes.withdraw_confirm.${dispute.kind}`))) void run('withdraw')
  }

  return (
    <section className="space-y-2 rounded-lg border border-red-100 bg-red-50/40 p-3 text-sm" aria-label={t('disputes.title')}>
      <div className="flex flex-wrap items-center gap-2">
        <p className="font-medium text-slate-800">{t(`disputes.kind.${dispute.kind}`)}</p>
        <StatusBadge status={`dispute_${dispute.status}`} label={t(`disputes.status.${dispute.status}`)} />
      </div>
      <p className="text-xs text-slate-500">{t('disputes.opened_on', { date: formatDate(dispute.opened_at, locale) })}</p>
      <p className="whitespace-pre-line text-slate-700"><strong>{t(dispute.opened_by_me ? 'disputes.my_reason' : 'disputes.their_reason')} :</strong> {dispute.reason}</p>
      {dispute.response && (
        <p className="whitespace-pre-line text-slate-700"><strong>{t(dispute.opened_by_me ? 'disputes.their_response' : 'disputes.my_response')} :</strong> {dispute.response}</p>
      )}
      {dispute.status === 'open' && <p className="text-xs text-slate-500">{t('disputes.open_help')}</p>}
      {won !== null && (
        <Alert kind={won ? 'success' : 'info'}>
          {t(dispute.status === 'withdrawn' ? 'disputes.withdrawn_note' : won ? 'disputes.won' : 'disputes.lost')}
          {dispute.resolution && <span className="mt-1 block whitespace-pre-line">{dispute.resolution}</span>}
        </Alert>
      )}
      <AttachmentList attachments={dispute.attachments ?? []} />
      {dispute.can_attach && <AttachmentUpload path={`/disputes/${dispute.id}/attachments`} count={dispute.attachments?.length ?? 0} help={t('attachments.dispute_help')} />}
      {error && <Alert>{error}</Alert>}
      {dispute.can_respond && !open && (
        <Button variant="secondary" onClick={() => setOpen(true)}>{t(dispute.response ? 'disputes.edit_response' : 'disputes.respond')}</Button>
      )}
      {open && (
        <form onSubmit={respond} className="space-y-2">
          <TextArea label={t('disputes.response_label')} maxLength={2000} rows={3} value={text} onChange={(e) => setText(e.target.value)} />
          <div className="flex gap-2">
            <Button type="submit" disabled={action.isPending}>{t('disputes.send_response')}</Button>
            <Button type="button" variant="secondary" onClick={() => setOpen(false)}>{t('common.cancel')}</Button>
          </div>
        </form>
      )}
      {dispute.can_withdraw && <Button variant="secondary" onClick={withdraw} disabled={action.isPending}>{t('disputes.withdraw')}</Button>}
    </section>
  )
}
