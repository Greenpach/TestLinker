import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, Card, Spinner, TextField } from '../../components/ui'
import Pager from './Pager'
import { useAuditLogs } from './queries'

/** Journal d'audit : toutes les décisions de l'administration, en lecture seule. */
export default function AuditPage() {
  const { t, i18n } = useTranslation()
  const [draft, setDraft] = useState({ action: '', actor: '' })
  const [filters, setFilters] = useState({ action: '', actor: '', page: 1 })
  const list = useAuditLogs(filters)
  const dateTime = new Intl.DateTimeFormat(i18n.resolvedLanguage ?? 'fr', { dateStyle: 'short', timeStyle: 'short' })

  return (
    <div className="space-y-4">
      <form className="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" onSubmit={(e) => { e.preventDefault(); setFilters({ action: draft.action.trim().toLowerCase(), actor: draft.actor.trim(), page: 1 }) }}>
        <TextField label={t('admin.audit.action')} help={t('admin.audit.action_help')} value={draft.action} maxLength={60} onChange={(e) => setDraft({ ...draft, action: e.target.value })} />
        <TextField label={t('admin.audit.actor')} value={draft.actor} maxLength={30} onChange={(e) => setDraft({ ...draft, actor: e.target.value })} />
        <Button type="submit">{t('admin.members.search_button')}</Button>
      </form>
      {list.isLoading && <Spinner label={t('common.loading')} />}
      {list.isError && <Alert>{t('errors.generic')}</Alert>}
      {list.data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('admin.audit.empty')}</p></Card>}
      {list.data && list.data.data.length > 0 && (
        <div className="overflow-x-auto rounded-xl border border-slate-200 bg-white">
          <table className="w-full text-left text-sm">
            <thead className="bg-slate-50 text-xs text-slate-600">
              <tr>
                <th scope="col" className="px-3 py-2">{t('admin.audit.date')}</th>
                <th scope="col" className="px-3 py-2">{t('admin.audit.actor')}</th>
                <th scope="col" className="px-3 py-2">{t('admin.audit.action')}</th>
                <th scope="col" className="px-3 py-2">{t('admin.audit.target')}</th>
                <th scope="col" className="px-3 py-2">{t('admin.audit.details')}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {list.data.data.map((log) => (
                <tr key={log.id} className="align-top">
                  <td className="whitespace-nowrap px-3 py-2">{dateTime.format(new Date(log.created_at))}</td>
                  <td className="px-3 py-2">{log.actor ?? t('admin.audit.system')}</td>
                  <td className="px-3 py-2">{t(`admin.audit.actions.${log.action.replace('.', '_')}`, { defaultValue: log.action })}</td>
                  <td className="whitespace-nowrap px-3 py-2">{log.target ? `${log.target.type} #${log.target.id}` : '—'}</td>
                  <td className="px-3 py-2"><code className="break-all text-xs text-slate-600">{log.payload ? JSON.stringify(log.payload) : ''}</code></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      {list.data && <Pager page={list.data.meta.current_page} lastPage={list.data.meta.last_page} onChange={(page) => setFilters({ ...filters, page })} />}
    </div>
  )
}
