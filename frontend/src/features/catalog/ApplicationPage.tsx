import { useTranslation } from 'react-i18next'
import { Link, useParams } from 'react-router'
import { Alert, AppIcon, Badge, Spinner } from '../../components/ui'
import CampaignCard from './CampaignCard'
import { usePublicApplication } from './queries'

export default function ApplicationPage() {
  const { id } = useParams()
  const { t } = useTranslation()
  const { data, isLoading, isError } = usePublicApplication(id)

  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !data) return <Alert>{t('errors.not_found')}</Alert>
  const app = data.data

  return (
    <div className="space-y-6">
      <header className="flex items-start gap-4">
        <AppIcon url={app.icon_url} name={app.name} size={72} />
        <div className="min-w-0">
          <h1 className="text-2xl font-semibold">{app.name}</h1>
          {app.developer && (
            <p className="text-sm text-slate-600">
              <Link to={`/u/${app.developer.username}`} className="underline">{t('catalog.by', { username: app.developer.username })}</Link>
            </p>
          )}
          <div className="mt-2 flex flex-wrap gap-1.5">
            {app.platforms.map((p) => <Badge key={p}>{t(`platforms.${p}`)}</Badge>)}
            {app.category && <Badge>{app.category.name}</Badge>}
          </div>
        </div>
      </header>
      <section>
        <h2 className="text-lg font-semibold">{t('campaign.about_app')}</h2>
        <p className="mt-2 whitespace-pre-line text-sm text-slate-700">{app.description}</p>
        {app.public_url && (
          <a href={app.public_url} target="_blank" rel="noopener noreferrer nofollow" className="mt-2 inline-block break-all text-sm text-brand-700 underline">
            {app.public_url}
          </a>
        )}
      </section>
      <section>
        <h2 className="text-lg font-semibold">{t('catalog.title')}</h2>
        {data.campaigns.length === 0 ? (
          <p className="mt-2 text-sm text-slate-600">{t('catalog.empty')}</p>
        ) : (
          <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {data.campaigns.map((c) => <CampaignCard key={c.id} campaign={c} />)}
          </div>
        )}
      </section>
    </div>
  )
}
