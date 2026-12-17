import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useParams } from 'react-router'
import { Alert, Badge, Button, Card, Spinner, StatusBadge, TextArea, TextField } from '../../components/ui'
import { formatDate } from '../../lib/format'
import { useMe } from '../auth/useAuth'
import { apiErrorMessage } from '../recruitment/errors'
import { useMember, useRoleChange, useSanction } from './queries'
import { can } from './sections'
import type { AdminMember } from './types'

/** Fiche d'un membre : activité, historique des sanctions, et décisions (selon les permissions). */
export default function MemberPage() {
  const { t, i18n } = useTranslation()
  const id = Number(useParams().id)
  const { data: me } = useMe()
  const { data: member, isLoading, isError } = useMember(id)
  const locale = i18n.resolvedLanguage ?? 'fr'
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !member?.details) return <Alert>{t('errors.not_found')}</Alert>
  const d = member.details
  const isAdmin = member.roles.includes('admin')

  return (
    <div className="space-y-4">
      <Link to="/admin/members" className="text-sm text-brand-700 underline">{t('admin.members.back')}</Link>
      <Card className="space-y-2">
        <div className="flex flex-wrap items-center gap-2">
          <h2 className="text-lg font-semibold">{member.username}</h2>
          <StatusBadge status={`account_${member.status}`} label={t(`admin.account_status.${member.status}`)} />
          {member.roles.map((r) => <Badge key={r}>{t(`admin.roles.${r}`, { defaultValue: r })}</Badge>)}
        </div>
        {member.email && <p className="text-sm text-slate-700">{member.email} {!member.email_verified && `(${t('admin.members.unverified')})`}</p>}
        <p className="text-xs text-slate-500">{t('admin.members.since', { date: formatDate(member.created_at, locale) })} · {member.country_code} · {t('admin.members.plan', { plan: d.plan })}{d.plan_ends_at && ` (${formatDate(d.plan_ends_at, locale)})`}</p>
        {member.username && <Link to={`/u/${member.username}`} className="text-sm text-brand-700 underline">{t('admin.members.public_profile')}</Link>}
        <dl className="grid grid-cols-2 gap-2 pt-2 text-sm sm:grid-cols-5">
          {(['applications', 'campaigns', 'candidacies', 'reports_received_open', 'reports_sent'] as const).map((k) => (
            <div key={k}><dt className="text-xs text-slate-500">{t(`admin.members.stats.${k}`)}</dt><dd className="font-semibold">{d.stats[k]}</dd></div>
          ))}
        </dl>
      </Card>

      {can(me?.permissions, 'users.suspend') && me?.id !== member.id && !isAdmin && <SanctionBox member={member} />}
      {can(me?.permissions, 'roles.manage') && !isAdmin && <RoleBox member={member} />}

      <Card className="space-y-3">
        <h2 className="font-semibold">{t('admin.members.sanctions')}</h2>
        {d.sanctions.length === 0 && <p className="text-sm text-slate-600">{t('admin.members.no_sanction')}</p>}
        <ul className="space-y-3">
          {d.sanctions.map((s) => (
            <li key={s.id} className="border-l-2 border-slate-200 pl-3 text-sm">
              <p className="font-medium">
                {t(s.type === 'ban' ? 'admin.sanction.ban_label' : 'admin.sanction.suspension')} · {formatDate(s.starts_at, locale)}
                {s.ends_at && ` → ${formatDate(s.ends_at, locale)}`}
                {s.issued_by && ` · ${t('admin.by', { username: s.issued_by })}`}
              </p>
              <p className="whitespace-pre-line text-slate-700">{s.reason}</p>
              {s.lifted_at && (
                <p className="text-xs text-slate-500">
                  {t('admin.sanction.lifted', { date: formatDate(s.lifted_at, locale) })}
                  {s.lifted_by && ` · ${t('admin.by', { username: s.lifted_by })}`}
                  {s.lift_reason && ` · ${s.lift_reason === 'expired' ? t('admin.sanction.expired') : s.lift_reason === 'replaced' ? t('admin.sanction.replaced') : s.lift_reason}`}
                </p>
              )}
            </li>
          ))}
        </ul>
      </Card>
    </div>
  )
}

function SanctionBox({ member }: { member: AdminMember }) {
  const { t } = useTranslation()
  const sanction = useSanction(member.id)
  const [reason, setReason] = useState('')
  const [until, setUntil] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [done, setDone] = useState(false)

  const run = async (action: 'suspend' | 'ban' | 'reinstate') => {
    setError(null)
    setDone(false)
    if (!reason.trim()) return setError(t('moderation.reason_required'))
    if (action === 'ban' && !window.confirm(t('admin.sanction.confirm_ban'))) return
    try {
      await sanction.mutateAsync({ action, reason: reason.trim(), until: action === 'suspend' && until ? new Date(`${until}T23:59:00`).toISOString() : null })
      setReason('')
      setUntil('')
      setDone(true)
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  return (
    <Card className="space-y-3">
      <h2 className="font-semibold">{t('admin.sanction.title')}</h2>
      <p className="text-sm text-slate-600">{t('admin.sanction.help')}</p>
      {error && <Alert>{error}</Alert>}
      {done && <Alert kind="success">{t('moderation.done')}</Alert>}
      <TextArea label={t('admin.sanction.reason')} rows={2} maxLength={2000} value={reason} onChange={(e) => setReason(e.target.value)} />
      {member.status === 'active' || member.status === 'suspended' ? (
        <TextField label={t('admin.sanction.until')} help={t('admin.sanction.until_help')} type="date" value={until} onChange={(e) => setUntil(e.target.value)} />
      ) : null}
      <div className="flex flex-wrap gap-2">
        {member.status !== 'banned' && <Button variant="secondary" disabled={sanction.isPending} onClick={() => void run('suspend')}>{t('admin.sanction.suspend')}</Button>}
        {member.status !== 'banned' && <Button variant="danger" disabled={sanction.isPending} onClick={() => void run('ban')}>{t('admin.sanction.ban')}</Button>}
        {member.status !== 'active' && <Button disabled={sanction.isPending} onClick={() => void run('reinstate')}>{t('admin.sanction.reinstate')}</Button>}
      </div>
    </Card>
  )
}

function RoleBox({ member }: { member: AdminMember }) {
  const { t } = useTranslation()
  const change = useRoleChange()
  const [error, setError] = useState<string | null>(null)
  const isModerator = member.roles.includes('moderator')
  const run = async () => {
    setError(null)
    try {
      await change.mutateAsync({ userId: member.id, role: 'moderator', grant: !isModerator })
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }
  return (
    <Card className="space-y-3">
      <h2 className="font-semibold">{t('admin.staff.role_title')}</h2>
      {error && <Alert>{error}</Alert>}
      <Button variant="secondary" disabled={change.isPending} onClick={() => void run()}>
        {isModerator ? t('admin.staff.revoke') : t('admin.staff.grant')}
      </Button>
    </Card>
  )
}
