import { type FormEvent, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useParams } from 'react-router'
import { Alert, Button, Spinner, TextArea } from '../../components/ui'
import { formatDate } from '../../lib/format'
import type { ChatMessage } from '../../lib/types'
import { apiErrorMessage } from '../recruitment/errors'
import { useBlocks, useConversation, useOlderMessages, useSendMessage, useToggleBlock } from './queries'
import ReportButton from './ReportButton'

export const MESSAGE_MAX = 2000

/**
 * Une conversation. Les messages sont affichés comme du texte brut (React échappe tout : pas de HTML interprété).
 * Un blocage, dans un sens ou dans l'autre, empêche d'écrire.
 */
export default function ConversationPage() {
  const { id } = useParams()
  const conversationId = Number(id)
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const page = useConversation(conversationId)
  const send = useSendMessage(conversationId)
  const older = useOlderMessages(conversationId)
  const block = useToggleBlock()
  const blocks = useBlocks()
  const [earlier, setEarlier] = useState<ChatMessage[]>([])
  const [hasMoreEarlier, setHasMoreEarlier] = useState<boolean | null>(null)
  const [body, setBody] = useState('')
  const [error, setError] = useState<string | null>(null)
  const endRef = useRef<HTMLDivElement>(null)
  const lastId = page.data?.messages.at(-1)?.id

  useEffect(() => {
    endRef.current?.scrollIntoView?.({ block: 'end' })
  }, [lastId])

  if (page.isLoading) return <Spinner label={t('common.loading')} />
  if (!page.data) return <Alert>{t('errors.not_found')}</Alert>

  const { data: conversation, messages, meta } = page.data
  const hasMore = hasMoreEarlier ?? meta.has_more
  const all = [...earlier, ...messages]
  const other = conversation.other.username
  const iBlocked = !!other && !!blocks.data?.some((b) => b.username === other)

  const loadOlder = async () => {
    const first = all[0]
    if (!first) return
    const res = await older.mutateAsync(first.id)
    setEarlier((prev) => [...res.messages, ...prev])
    setHasMoreEarlier(res.meta.has_more)
  }

  const submit = async (e: FormEvent) => {
    e.preventDefault()
    if (!body.trim()) return
    setError(null)
    try {
      await send.mutateAsync(body.trim())
      setBody('')
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  const toggleBlock = async (blockIt: boolean) => {
    if (!other) return
    if (blockIt && !window.confirm(t('blocks.confirm', { username: other }))) return
    setError(null)
    try {
      await block.mutateAsync({ username: other, block: blockIt })
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <Link to="/messages" className="text-sm text-brand-700 underline">{t('messages.back')}</Link>
      <header className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h1 className="text-2xl font-semibold">
            {other ? <Link to={`/u/${encodeURIComponent(other)}`} className="hover:underline">{other}</Link> : t('recruitment.deleted_member')}
          </h1>
          <p className="text-sm text-slate-600">
            {conversation.my_role === 'developer' ? (
              <Link to={`/dev/campaigns/${conversation.campaign.id}`} className="underline">{conversation.campaign.title}</Link>
            ) : (
              <Link to={`/campaigns/${conversation.campaign.id}`} className="underline">{conversation.campaign.title}</Link>
            )}
            {' · '}{t(`messages.role.${conversation.my_role}`)}
          </p>
        </div>
        {other && (
          <div className="flex flex-wrap gap-2">
            <Button variant="secondary" onClick={() => void toggleBlock(!iBlocked)} disabled={block.isPending}>
              {t(iBlocked ? 'blocks.unblock' : 'blocks.block')}
            </Button>
            <ReportButton type="user" id={other} />
          </div>
        )}
      </header>

      {conversation.blocked && <Alert kind="info">{t(iBlocked ? 'messages.blocked_by_me' : 'messages.blocked')}</Alert>}
      <Alert kind="info">{t('messages.safety')}</Alert>

      <section aria-label={t('messages.title')} className="space-y-2 rounded-xl border border-slate-200 bg-white p-3">
        {hasMore && (
          <div className="text-center">
            <Button variant="secondary" onClick={() => void loadOlder()} disabled={older.isPending}>{t('messages.older')}</Button>
          </div>
        )}
        {all.length === 0 && <p className="text-sm text-slate-500">{t('messages.no_message')}</p>}
        <ol className="space-y-2">
          {all.map((m) => (
            <li key={m.id} className={`flex ${m.mine ? 'justify-end' : 'justify-start'}`}>
              <div className={`max-w-[85%] rounded-2xl px-3 py-2 text-sm ${m.mine ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-900'}`}>
                <p className="whitespace-pre-line break-words">{m.body}</p>
                <p className={`mt-1 text-[11px] ${m.mine ? 'text-brand-100' : 'text-slate-500'}`}>
                  {formatDate(m.sent_at, locale)}
                  {!m.mine && <> · <ReportButton type="message" id={String(m.id)} small /></>}
                </p>
              </div>
            </li>
          ))}
        </ol>
        <div ref={endRef} />
      </section>

      {!conversation.blocked && (
        <form onSubmit={(e) => void submit(e)} className="space-y-2">
          {error && <Alert>{error}</Alert>}
          <TextArea label={t('messages.your_message')} maxLength={MESSAGE_MAX} rows={3} value={body} onChange={(e) => setBody(e.target.value)} help={t('messages.chars', { count: MESSAGE_MAX - body.length })} />
          <Button type="submit" disabled={send.isPending || !body.trim()}>{t('messages.send')}</Button>
        </form>
      )}
      {conversation.blocked && error && <Alert>{error}</Alert>}
    </div>
  )
}
