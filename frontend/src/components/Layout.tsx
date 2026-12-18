import { useTranslation } from 'react-i18next'
import { Link, NavLink, Outlet, useNavigate } from 'react-router'
import { useLogout, useMe } from '../features/auth/useAuth'
import { billingEnabled } from '../features/billing/flags'
import { useUnreadConversations } from '../features/messages/queries'
import { useNotifications } from '../features/notifications/queries'
import { OfflineBanner, UpdatePrompt } from './PwaStatus'

export default function Layout() {
  const { t, i18n } = useTranslation()
  const { data: me } = useMe()
  const logout = useLogout()
  const navigate = useNavigate()
  const notifications = useNotifications(!!me)
  const unread = notifications.data?.unread_count ?? 0
  const unreadConversations = useUnreadConversations(!!me).data ?? 0
  const linkClass = ({ isActive }: { isActive: boolean }) =>
    `rounded-lg px-3 py-2 text-sm font-medium ${isActive ? 'bg-brand-50 text-brand-800' : 'text-slate-700 hover:bg-slate-100'}`

  return (
    <div className="flex min-h-dvh flex-col">
      <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:left-2 focus:top-2 focus:rounded focus:bg-white focus:px-3 focus:py-2">
        {t("nav.skip")}
      </a>
      <OfflineBanner />
      <header className="border-b border-slate-200 bg-white">
        <nav className="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-2 px-4 py-3" aria-label="Main">
          <Link to="/" className="text-lg font-semibold text-brand-800">{t('app.name')}</Link>
          <div className="flex flex-wrap items-center gap-1">
            <NavLink to="/" end className={linkClass}>{t('nav.home')}</NavLink>
            {billingEnabled && <NavLink to="/premium" className={linkClass}>{t('nav.premium')}</NavLink>}
            {me ? (
              <>
                <NavLink to="/candidacies" className={linkClass}>{t('nav.candidacies')}</NavLink>
                <NavLink to="/dev" className={linkClass}>{t('nav.dev')}</NavLink>
                {me.is_staff && <NavLink to="/admin" className={linkClass}>{t('nav.admin')}</NavLink>}
                <NavLink to="/messages" className={linkClass}>
                  {t('nav.messages')}
                  {unreadConversations > 0 && (
                    <span className="ml-1.5 rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">
                      {unreadConversations > 99 ? '99+' : unreadConversations}
                      <span className="sr-only"> {t('nav.unread_conversations')}</span>
                    </span>
                  )}
                </NavLink>
                <NavLink to="/notifications" className={linkClass}>
                  {t('nav.notifications')}
                  {unread > 0 && (
                    <span className="ml-1.5 rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white">
                      {unread > 99 ? '99+' : unread}
                      <span className="sr-only"> {t('nav.unread')}</span>
                    </span>
                  )}
                </NavLink>
                <NavLink to="/account" className={linkClass}>{t('nav.account')}</NavLink>
                <button
                  className="rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                  onClick={() => logout.mutate(undefined, { onSettled: () => navigate('/') })}
                >
                  {t('nav.logout')}
                </button>
              </>
            ) : (
              <>
                <NavLink to="/login" className={linkClass}>{t('nav.login')}</NavLink>
                <NavLink to="/register" className={linkClass}>{t('nav.register')}</NavLink>
              </>
            )}
            <label className="sr-only" htmlFor="lang">{t('nav.language')}</label>
            <select
              id="lang"
              value={i18n.resolvedLanguage}
              onChange={(e) => void i18n.changeLanguage(e.target.value)}
              className="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm"
            >
              <option value="fr">FR</option>
              <option value="en">EN</option>
            </select>
          </div>
        </nav>
      </header>
      <main id="main" className="mx-auto w-full max-w-5xl flex-1 px-4 py-8">
        <Outlet />
      </main>
      <footer className="border-t border-slate-200 bg-white">
        <nav aria-label={t('legal.footer')} className="mx-auto flex max-w-5xl flex-wrap gap-4 px-4 py-4 text-sm text-slate-600">
          <Link to="/terms" className="hover:underline">{t('legal.terms')}</Link>
          <Link to="/privacy" className="hover:underline">{t('legal.privacy')}</Link>
        </nav>
      </footer>
      <UpdatePrompt />
    </div>
  )
}
