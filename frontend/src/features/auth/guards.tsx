import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Navigate, useLocation } from 'react-router'
import { useMe } from './useAuth'

export function RequireAuth({ children }: { children: ReactNode }) {
  const { data: me, isLoading } = useMe()
  const location = useLocation()
  const { t } = useTranslation()
  if (isLoading) return <p className="p-6 text-sm text-slate-500">{t('common.loading')}</p>
  if (!me) return <Navigate to={`/login?redirect=${encodeURIComponent(location.pathname + location.search)}`} replace />
  return <>{children}</>
}

export function GuestOnly({ children }: { children: ReactNode }) {
  const { data: me, isLoading } = useMe()
  if (isLoading) return null
  if (me) return <Navigate to="/account" replace />
  return <>{children}</>
}
