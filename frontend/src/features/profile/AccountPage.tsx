import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, Card } from '../../components/ui'
import { useMe } from '../auth/useAuth'
import AvatarSection from './AvatarSection'
import BlocksSection from './BlocksSection'
import DevicesSection from './DevicesSection'
import ProfileForm from './ProfileForm'
import SecuritySection from './SecuritySection'
import SessionsSection from './SessionsSection'

type Tab = 'profile' | 'devices' | 'security' | 'blocks'

export default function AccountPage() {
  const { t } = useTranslation()
  const { data: me } = useMe()
  const [tab, setTab] = useState<Tab>('profile')
  if (!me) return null

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div className="flex flex-wrap items-baseline justify-between gap-2">
        <h1 className="text-2xl font-semibold">{t('account.title')}</h1>
        <Link to={`/u/${me.username}`} className="text-sm text-brand-700 hover:underline">{t('account.public_profile')}</Link>
      </div>
      {!me.email_verified && (
        <Alert kind="info">
          {t('auth.verify_body', { email: me.email })} <Link className="underline" to="/verify-email">{t('auth.verify_resend')}</Link>
        </Alert>
      )}
      <div role="tablist" aria-label={t('account.title')} className="flex gap-2 border-b border-slate-200">
        {(['profile', 'devices', 'security', 'blocks'] as Tab[]).map((key) => (
          <button
            key={key}
            role="tab"
            id={`tab-${key}`}
            aria-selected={tab === key}
            aria-controls={`panel-${key}`}
            onClick={() => setTab(key)}
            className={`-mb-px border-b-2 px-3 py-2 text-sm font-medium ${tab === key ? 'border-brand-700 text-brand-700' : 'border-transparent text-slate-600 hover:text-slate-900'}`}
          >
            {t(`account.tabs.${key}`)}
          </button>
        ))}
      </div>
      <Card>
        <div role="tabpanel" id={`panel-${tab}`} aria-labelledby={`tab-${tab}`}>
          {tab === 'profile' && (
            <>
              <AvatarSection me={me} />
              <ProfileForm me={me} />
            </>
          )}
          {tab === 'devices' && <DevicesSection />}
          {tab === 'security' && (
            <>
              <SecuritySection />
              <SessionsSection />
            </>
          )}
          {tab === 'blocks' && <BlocksSection />}
        </div>
      </Card>
    </div>
  )
}
