import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Button, Spinner } from '../../components/ui'
import { formatDate } from '../../lib/format'
import { useBlocks, useToggleBlock } from '../messages/queries'

/** Membres que j'ai bloqués : plus aucun message ne passe entre nous. Ils ne sont pas prévenus. */
export default function BlocksSection() {
  const { t, i18n } = useTranslation()
  const blocks = useBlocks()
  const toggle = useToggleBlock()

  return (
    <section className="space-y-3">
      <p className="text-sm text-slate-600">{t('blocks.help')}</p>
      {blocks.isLoading && <Spinner label={t('common.loading')} />}
      {blocks.isError && <Alert>{t('errors.generic')}</Alert>}
      {blocks.data?.length === 0 && <p className="text-sm text-slate-500">{t('blocks.empty')}</p>}
      <ul className="divide-y divide-slate-100">
        {blocks.data?.map((b) => b.username && (
          <li key={b.username} className="flex items-center justify-between gap-2 py-2 text-sm">
            <span>
              <Link to={`/u/${encodeURIComponent(b.username)}`} className="font-medium underline">{b.username}</Link>
              {b.blocked_at && <span className="ml-2 text-xs text-slate-500">{formatDate(b.blocked_at, i18n.resolvedLanguage ?? 'fr')}</span>}
            </span>
            <Button variant="secondary" onClick={() => toggle.mutate({ username: b.username!, block: false })} disabled={toggle.isPending}>{t('blocks.unblock')}</Button>
          </li>
        ))}
      </ul>
    </section>
  )
}
