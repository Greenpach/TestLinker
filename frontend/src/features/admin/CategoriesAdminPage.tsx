import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, Card, Spinner, TextField } from '../../components/ui'
import { apiErrorMessage } from '../recruitment/errors'
import { useAdminCategories, useDeleteCategory, useSaveCategory } from './queries'
import type { AdminCategory } from './types'

const empty: AdminCategory = { id: 0, slug: '', name_fr: '', name_en: '', sort: 0, applications: 0 }

/** Catégories des applications. Une catégorie utilisée ne peut pas être supprimée. */
export default function CategoriesAdminPage() {
  const { t } = useTranslation()
  const { data, isLoading, isError } = useAdminCategories()
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !data) return <Alert>{t('errors.generic')}</Alert>
  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">{t('admin.categories.help')}</p>
      {data.map((c) => <CategoryForm key={`${c.id}-${c.slug}-${c.name_fr}-${c.sort}`} category={c} />)}
      <h2 className="pt-2 font-semibold">{t('admin.categories.new')}</h2>
      <CategoryForm category={empty} />
    </div>
  )
}

function CategoryForm({ category }: { category: AdminCategory }) {
  const { t } = useTranslation()
  const save = useSaveCategory()
  const remove = useDeleteCategory()
  const [form, setForm] = useState(category)
  const [error, setError] = useState<string | null>(null)
  const [saved, setSaved] = useState(false)
  const creating = category.id === 0

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setSaved(false)
    try {
      await save.mutateAsync(form)
      if (creating) setForm(empty)
      setSaved(true)
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  const destroy = async () => {
    setError(null)
    try {
      await remove.mutateAsync(category.id)
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <Card>
      <form className="space-y-3" onSubmit={(e) => void submit(e)}>
        {error && <Alert>{error}</Alert>}
        {saved && <Alert kind="success">{t('common.saved')}</Alert>}
        <div className="grid gap-3 sm:grid-cols-4">
          <TextField label={t('admin.categories.slug')} help={t('admin.categories.slug_help')} required maxLength={50} pattern="[a-z0-9]+(-[a-z0-9]+)*" value={form.slug} onChange={(e) => setForm({ ...form, slug: e.target.value })} />
          <TextField label={t('admin.categories.name_fr')} required maxLength={80} value={form.name_fr} onChange={(e) => setForm({ ...form, name_fr: e.target.value })} />
          <TextField label={t('admin.categories.name_en')} required maxLength={80} value={form.name_en} onChange={(e) => setForm({ ...form, name_en: e.target.value })} />
          <TextField label={t('admin.categories.sort')} type="number" min={0} max={1000} value={form.sort} onChange={(e) => setForm({ ...form, sort: Math.max(0, Math.trunc(Number(e.target.value) || 0)) })} />
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button type="submit" disabled={save.isPending}>{creating ? t('admin.categories.add') : t('common.save')}</Button>
          {!creating && (
            category.applications > 0
              ? <span className="text-xs text-slate-500">{t('admin.categories.used', { count: category.applications })}</span>
              : <Button type="button" variant="secondary" onClick={() => void destroy()} disabled={remove.isPending}>{t('admin.categories.delete')}</Button>
          )}
        </div>
      </form>
    </Card>
  )
}
