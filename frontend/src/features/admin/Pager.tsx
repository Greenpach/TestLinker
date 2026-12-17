import { useTranslation } from 'react-i18next'
import { Button } from '../../components/ui'

export default function Pager({ page, lastPage, onChange }: { page: number; lastPage: number; onChange: (page: number) => void }) {
  const { t } = useTranslation()
  if (lastPage <= 1) return null
  return (
    <div className="flex items-center gap-3 text-sm">
      <Button variant="secondary" disabled={page <= 1} onClick={() => onChange(page - 1)}>{t('admin.previous')}</Button>
      <span>{t('admin.page', { page, last: lastPage })}</span>
      <Button variant="secondary" disabled={page >= lastPage} onClick={() => onChange(page + 1)}>{t('admin.next')}</Button>
    </div>
  )
}
