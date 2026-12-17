import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Card, Spinner } from '../../components/ui'
import { formatDate } from '../../lib/format'
import { useConversations } from './queries'

/** Mes conversations : avec les candidats de mes campagnes, ou avec les développeurs des campagnes où j'ai candidaté. */
export default function MessagesPage() {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const { data, isLoading, isError } = useConversations()

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <h1 className="text-2xl font-semibold">{t('messages.title')}</h1>
      <p className="text-sm text-slate-600">{t('messages.scope')}</p>
      {isLoading && <Spinner label={t('common.loading')} />}
      {isError && <Alert>{t('errors.generic')}</Alert>}
      {data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('messages.empty')}</p></Card>}
      <ul className="space-y-2">
        {data?.data.map((c) => (
          <li key={c.id}>
            <Link to={`/messages/${c.id}`} className={`block rounded-xl border p-4 hover:border-brand-300 ${c.unread_count > 0 ? 'border-brand-100 bg-brand-50' : 'border-slate-200 bg-white'}`}>
              <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="font-medium text-slate-900">
                  {c.other.username ?? t('recruitment.deleted_member')}
                  <span className="ml-2 text-xs font-normal text-slate-500">{t(`messages.role.${c.my_role}`)}</span>
                </p>
                {c.unread_count > 0 && (
                  <span className="rounded-full bg-red-600 px-2 py-0.5 text-xs font-semibold text-white">
                    {c.unread_count}<span className="sr-only"> {t('nav.unread')}</span>
                  </span>
                )}
              </div>
              <p className="text-xs text-slate-500">{c.campaign.title}</p>
              {c.last_message ? (
                <p className="mt-1 truncate text-sm text-slate-700">
                  {c.last_message.mine && `${t('messages.you')} : `}{c.last_message.excerpt}
                  <span className="ml-2 text-xs text-slate-400">{formatDate(c.last_message.sent_at, locale)}</span>
                </p>
              ) : (
                <p className="mt-1 text-sm text-slate-500">{t('messages.no_message')}</p>
              )}
            </Link>
          </li>
        ))}
      </ul>
    </div>
  )
}
