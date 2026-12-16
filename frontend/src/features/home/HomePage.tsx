import { useTranslation } from 'react-i18next'
import { useSearchParams } from 'react-router'
import { Alert, Card } from '../../components/ui'

export default function HomePage() {
  const { t } = useTranslation()
  const [params] = useSearchParams()
  return (
    <div className="space-y-6">
      {params.get('deleted') === '1' && <Alert kind="success">{t('account.deleted')}</Alert>}
      <section className="rounded-2xl bg-brand-700 px-6 py-10 text-white">
        <h1 className="text-3xl font-semibold">{t('app.name')}</h1>
        <p className="mt-2 max-w-xl text-brand-50">{t('app.tagline')}</p>
      </section>
      <Card>
        <h2 className="text-lg font-semibold">{t('home.title')}</h2>
        <p className="mt-2 text-sm text-slate-600">{t('home.body')}</p>
      </Card>
    </div>
  )
}
