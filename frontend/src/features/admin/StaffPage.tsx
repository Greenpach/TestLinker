import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Badge, Button, Card, Spinner } from '../../components/ui'
import { apiErrorMessage } from '../recruitment/errors'
import { useRoleChange, useStaff } from './queries'

/** Équipe : qui est modérateur ou administrateur, et ce que chaque rôle permet. */
export default function StaffPage() {
  const { t } = useTranslation()
  const { data, isLoading, isError } = useStaff()
  const change = useRoleChange()
  const [error, setError] = useState<string | null>(null)
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !data) return <Alert>{t('errors.generic')}</Alert>

  const revoke = async (userId: number) => {
    setError(null)
    try {
      await change.mutateAsync({ userId, role: 'moderator', grant: false })
    } catch (e) {
      setError(apiErrorMessage(e, t))
    }
  }

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">{t('admin.staff.help')}</p>
      {error && <Alert>{error}</Alert>}
      <ul className="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
        {data.data.map((m) => (
          <li key={m.id} className="flex flex-wrap items-center gap-3 px-4 py-3 text-sm">
            <Link to={`/admin/members/${m.id}`} className="font-medium text-brand-700 underline">{m.username}</Link>
            {m.roles.map((r) => <Badge key={r}>{t(`admin.roles.${r}`, { defaultValue: r })}</Badge>)}
            {m.roles.includes('moderator') && !m.roles.includes('admin') && (
              <Button variant="secondary" className="ml-auto" disabled={change.isPending} onClick={() => void revoke(m.id)}>{t('admin.staff.revoke')}</Button>
            )}
          </li>
        ))}
      </ul>
      <Card className="space-y-3">
        <h2 className="font-semibold">{t('admin.staff.permissions_title')}</h2>
        {data.roles.map((role) => (
          <div key={role.name} className="text-sm">
            <p className="font-medium">{t(`admin.roles.${role.name}`, { defaultValue: role.name })}</p>
            <ul className="list-inside list-disc text-slate-700">
              {role.permissions.map((p) => <li key={p}>{t(`admin.permissions.${p.replace('.', '_')}`, { defaultValue: p })}</li>)}
            </ul>
          </div>
        ))}
        <p className="text-xs text-slate-500">{t('admin.staff.admin_cli')}</p>
      </Card>
    </div>
  )
}
