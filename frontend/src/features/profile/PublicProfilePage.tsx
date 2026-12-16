import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { useParams } from 'react-router'
import { Alert, Card } from '../../components/ui'
import { ApiError, http } from '../../lib/api'
import { countryName } from '../../lib/countries'
import type { PublicProfile } from '../../lib/types'

export default function PublicProfilePage() {
  const { username = '' } = useParams()
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const { data, error, isLoading } = useQuery({
    queryKey: ['profile', username],
    queryFn: async () => (await http.get<{ data: PublicProfile }>(`/profiles/${encodeURIComponent(username)}`)).data,
    retry: false,
  })

  if (isLoading) return <p className="text-sm text-slate-500">{t('common.loading')}</p>
  if (error instanceof ApiError && error.status === 404) return <Alert>{t('profile.not_found')}</Alert>
  if (!data) return <Alert>{t('errors.generic')}</Alert>

  return (
    <div className="mx-auto max-w-2xl">
      <Card>
        <div className="flex items-center gap-4">
          <div aria-hidden className="flex h-16 w-16 items-center justify-center rounded-full bg-brand-100 text-2xl font-semibold text-brand-800">
            {data.avatar_url ? <img src={data.avatar_url} alt="" className="h-16 w-16 rounded-full object-cover" /> : data.username.charAt(0).toUpperCase()}
          </div>
          <div>
            <h1 className="text-2xl font-semibold">{data.username}</h1>
            <p className="text-sm text-slate-500">
              {t('profile.member_since', { date: new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(new Date(data.member_since)) })}
              {data.country_code && ` · ${countryName(data.country_code, locale)}`}
            </p>
          </div>
        </div>
        {data.bio && <p className="mt-4 whitespace-pre-line text-slate-700">{data.bio}</p>}
        <dl className="mt-6 grid grid-cols-2 gap-4">
          <div className="rounded-xl bg-slate-50 p-4">
            <dt className="text-xs text-slate-500">{t('profile.campaigns_published')}</dt>
            <dd className="text-2xl font-semibold">{data.stats.campaigns_published}</dd>
          </div>
          <div className="rounded-xl bg-slate-50 p-4">
            <dt className="text-xs text-slate-500">{t('profile.tests_completed')}</dt>
            <dd className="text-2xl font-semibold">{data.stats.tests_completed}</dd>
          </div>
        </dl>
      </Card>
    </div>
  )
}
