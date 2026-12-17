import { useTranslation } from 'react-i18next'
import { NavLink, Outlet } from 'react-router'
import NotFoundPage from '../../components/NotFoundPage'
import { useMe } from '../auth/useAuth'
import { visibleSections } from './sections'

/** Espace d'administration : rubriques selon les permissions. Le serveur refuse de toute façon ce qui n'est pas permis. */
export default function AdminLayout() {
  const { t } = useTranslation()
  const { data: me } = useMe()
  if (!me?.is_staff) return <NotFoundPage />

  const linkClass = ({ isActive }: { isActive: boolean }) =>
    `rounded-lg px-3 py-2 text-sm font-medium ${isActive ? 'bg-brand-50 text-brand-800' : 'text-slate-700 hover:bg-slate-100'}`

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-semibold">{t('admin.title')}</h1>
      <nav aria-label={t('admin.title')} className="flex flex-wrap gap-1 border-b border-slate-200 pb-2">
        {visibleSections(me.permissions).map((s) => (
          <NavLink key={s.key} to={s.to} end={s.to === '/admin'} className={linkClass}>{t(`admin.sections.${s.key}`)}</NavLink>
        ))}
      </nav>
      <Outlet />
    </div>
  )
}
