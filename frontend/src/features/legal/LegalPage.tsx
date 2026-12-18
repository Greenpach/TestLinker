import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { Alert, Card, Spinner } from '../../components/ui'
import { http } from '../../lib/api'

interface LegalText {
  page: 'terms' | 'privacy'
  provisional: boolean
  text: string
  contact_email: string | null
}

/** Conditions d'utilisation et politique de confidentialité (§17.4). Le texte vient de l'administration. */
export default function LegalPage({ page }: { page: 'terms' | 'privacy' }) {
  const { t, i18n } = useTranslation()
  const lang = i18n.resolvedLanguage ?? 'fr'
  const { data, isLoading, isError } = useQuery({
    queryKey: ['legal', page, lang],
    queryFn: async () => (await http.get<{ data: LegalText }>(`/legal/${page}`)).data,
  })

  return (
    <div className="mx-auto max-w-3xl space-y-4">
      <h1 className="text-2xl font-semibold">{t(`legal.${page}`)}</h1>
      {isLoading && <Spinner label={t('common.loading')} />}
      {(isError || (!isLoading && !data)) && <Alert>{t('errors.generic')}</Alert>}
      {data && (
        <Card>
          {data.provisional && <div className="mb-4"><Alert kind="info">{t('legal.provisional')}</Alert></div>}
          <div className="whitespace-pre-line text-sm leading-relaxed text-slate-800">{data.text}</div>
          {data.contact_email && (
            <p className="mt-6 text-sm">
              {t('legal.contact')}{' '}
              <a className="text-brand-700 underline" href={`mailto:${data.contact_email}`}>{data.contact_email}</a>
            </p>
          )}
        </Card>
      )}
    </div>
  )
}
