import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'

export default function NotFoundPage() {
  const { t } = useTranslation()
  return (
    <div className="mx-auto max-w-md text-center">
      <h1 className="text-2xl font-semibold">{t('errors.not_found')}</h1>
      <Link to="/" className="mt-4 inline-block text-brand-700 hover:underline">{t('common.back_home')}</Link>
    </div>
  )
}
