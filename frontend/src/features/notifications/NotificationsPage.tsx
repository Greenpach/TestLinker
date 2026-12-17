import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Button, Card, Spinner } from '../../components/ui'
import { formatDate } from '../../lib/format'
import type { AppNotification } from '../../lib/types'
import { useMarkRead, useNotifications } from './queries'

export default function NotificationsPage() {
  const { t, i18n } = useTranslation()
  const { data, isLoading, isError } = useNotifications()
  const markRead = useMarkRead()

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">{t('notifications.title')}</h1>
        {!!data?.unread_count && (
          <Button variant="secondary" onClick={() => markRead.mutate('all')} disabled={markRead.isPending}>{t('notifications.mark_all')}</Button>
        )}
      </div>
      {isLoading && <Spinner label={t('common.loading')} />}
      {isError && <Alert>{t('errors.generic')}</Alert>}
      {data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('notifications.empty')}</p></Card>}
      <ul className="space-y-2">
        {data?.data.map((n) => (
          <li key={n.id} className={`rounded-xl border p-4 ${n.read ? 'border-slate-200 bg-white' : 'border-brand-100 bg-brand-50'}`}>
            <p className="text-sm font-medium text-slate-800">
              {t(`notifications.kinds.${n.data.kind}`, { title: n.data.campaign_title ?? '', username: n.data.username ?? '', plan: n.data.plan_name ?? '', date: formatDate(n.data.ends_at, i18n.resolvedLanguage ?? 'fr'), defaultValue: n.data.kind })}
            </p>
            {n.data.reason && <p className="mt-1 whitespace-pre-line text-sm text-slate-600">{n.data.reason}</p>}
            <div className="mt-2 flex items-center gap-3 text-xs text-slate-500">
              <span>{formatDate(n.created_at, i18n.resolvedLanguage ?? 'fr')}</span>
              {(n.data.campaign_id || n.data.conversation_id || isBilling(n.data.kind)) && (
                <Link to={notificationTarget(n.data)} onClick={() => !n.read && markRead.mutate(n.id)} className="text-brand-700 underline">
                  {t('notifications.open')}
                </Link>
              )}
            </div>
          </li>
        ))}
      </ul>
    </div>
  )
}

/** Page ouverte par une notification : espace de test, candidatures ou gestion de la campagne. */
function notificationTarget(data: AppNotification['data']): string {
  if (isBilling(data.kind)) return '/billing'
  if (data.kind === 'message.received' && data.conversation_id) return `/messages/${data.conversation_id}`
  // Récompenses et litiges : l'espace de test pour le testeur, la campagne pour le développeur.
  if ((data.kind.startsWith('reward.') || data.kind.startsWith('dispute.')) && data.candidate_id) {
    return data.for_tester ? `/candidacies/${data.candidate_id}/test` : `/dev/campaigns/${data.campaign_id}`
  }
  if (data.kind.startsWith('testing.') && !data.kind.startsWith('testing.dev_') && data.candidate_id) return `/candidacies/${data.candidate_id}/test`
  if (data.kind.startsWith('candidacy.')) return '/candidacies'
  return `/dev/campaigns/${data.campaign_id}`
}

/** Abonnement et paiements (lot 6). */
function isBilling(kind: string): boolean {
  return kind.startsWith('subscription.') || kind.startsWith('payment.')
}
