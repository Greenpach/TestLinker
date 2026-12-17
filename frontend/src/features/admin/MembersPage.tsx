import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Badge, Button, Card, Checkbox, SelectField, Spinner, StatusBadge, TextField } from '../../components/ui'
import { formatDate } from '../../lib/format'
import Pager from './Pager'
import { useMembers } from './queries'

export default function MembersPage() {
  const { t, i18n } = useTranslation()
  const [draft, setDraft] = useState('')
  const [filters, setFilters] = useState({ q: '', status: '', staff: false, page: 1 })
  const list = useMembers(filters)

  return (
    <div className="space-y-4">
      <form
        className="grid gap-3 sm:grid-cols-[1fr_auto_auto_auto] sm:items-end"
        onSubmit={(e) => { e.preventDefault(); setFilters({ ...filters, q: draft.trim(), page: 1 }) }}
      >
        <TextField label={t('admin.members.search')} help={t('admin.members.search_help')} value={draft} maxLength={100} onChange={(e) => setDraft(e.target.value)} />
        <SelectField label={t('admin.members.status')} value={filters.status} onChange={(e) => setFilters({ ...filters, status: e.target.value, page: 1 })}>
          <option value="">{t('admin.members.all')}</option>
          {(['active', 'suspended', 'banned'] as const).map((s) => <option key={s} value={s}>{t(`admin.account_status.${s}`)}</option>)}
        </SelectField>
        <Checkbox label={t('admin.members.staff_only')} checked={filters.staff} onChange={(e) => setFilters({ ...filters, staff: e.target.checked, page: 1 })} />
        <Button type="submit">{t('admin.members.search_button')}</Button>
      </form>
      {list.isLoading && <Spinner label={t('common.loading')} />}
      {list.isError && <Alert>{t('errors.generic')}</Alert>}
      {list.data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('admin.members.empty')}</p></Card>}
      <ul className="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
        {list.data?.data.map((m) => (
          <li key={m.id} className="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
            <Link to={`/admin/members/${m.id}`} className="font-medium text-brand-700 underline">{m.username ?? `#${m.id}`}</Link>
            {m.email && <span className="text-slate-500">{m.email}</span>}
            <StatusBadge status={`account_${m.status}`} label={t(`admin.account_status.${m.status}`)} />
            {m.roles.map((r) => <Badge key={r}>{t(`admin.roles.${r}`, { defaultValue: r })}</Badge>)}
            <span className="ml-auto text-xs text-slate-500">{t('admin.members.since', { date: formatDate(m.created_at, i18n.resolvedLanguage ?? 'fr') })}</span>
          </li>
        ))}
      </ul>
      {list.data && <Pager page={list.data.meta.current_page} lastPage={list.data.meta.last_page} onChange={(page) => setFilters({ ...filters, page })} />}
    </div>
  )
}
