import { type FormEvent, useRef, useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useParams } from 'react-router'
import { Alert, AppIcon, Button, Card, Checkbox, SelectField, Spinner, TextArea, TextField } from '../../components/ui'
import { applyServerErrors } from '../../lib/forms'
import type { Application, Platform } from '../../lib/types'
import { useCategories } from '../catalog/queries'
import { type ApplicationInput, useDeleteApplication, useMyApplications, useSaveApplication, useUploadIcon } from './queries'

const PLATFORMS: Platform[] = ['android', 'ios', 'web']

export default function ApplicationFormPage() {
  const { id } = useParams()
  const { t } = useTranslation()
  const apps = useMyApplications()
  if (id && apps.isLoading) return <Spinner label={t('common.loading')} />
  const app = id ? apps.data?.find((a) => a.id === Number(id)) : undefined
  if (id && !app) return <Alert>{t('errors.not_found')}</Alert>
  return <ApplicationForm key={app?.id ?? 'new'} app={app} />
}

function ApplicationForm({ app }: { app?: Application }) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const categories = useCategories()
  const save = useSaveApplication(app?.id)
  const [message, setMessage] = useState<{ kind: 'success' | 'error'; text: string } | null>(null)
  const { register, handleSubmit, setError, clearErrors, formState } = useForm<ApplicationInput>({
    defaultValues: {
      name: app?.name ?? '',
      description: app?.description ?? '',
      category_id: app?.category?.id ?? '',
      public_url: app?.public_url ?? '',
      platforms: app?.platforms ?? [],
    },
  })

  const submit = handleSubmit(async (values) => {
    setMessage(null)
    try {
      const saved = await save.mutateAsync({ ...values, category_id: Number(values.category_id), platforms: values.platforms || [] })
      if (!app) navigate(`/dev/apps/${saved.id}`, { replace: true, state: { created: true } })
      else setMessage({ kind: 'success', text: t('common.saved') })
    } catch (e) {
      const text = applyServerErrors(e, setError, t)
      if (text) setMessage({ kind: 'error', text })
    }
  })

  const onSubmit = (e: FormEvent) => {
    clearErrors()
    return submit(e)
  }

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <Link to="/dev" className="text-sm text-brand-700 underline">{t('dev_campaign.back')}</Link>
      <h1 className="text-2xl font-semibold">{app ? t('app_form.title_edit') : t('app_form.title_new')}</h1>
      <Card>
        <form onSubmit={onSubmit} noValidate className="space-y-4">
          {message && <Alert kind={message.kind}>{message.text}</Alert>}
          <TextField label={t('app_form.name')} maxLength={80} error={formState.errors.name?.message} {...register('name')} />
          <TextArea label={t('app_form.description')} maxLength={5000} rows={6} error={formState.errors.description?.message} {...register('description')} />
          <SelectField label={t('app_form.category')} error={formState.errors.category_id?.message} {...register('category_id')}>
            <option value="">{t('app_form.choose_category')}</option>
            {categories.data?.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </SelectField>
          <TextField label={`${t('app_form.public_url')} (${t('common.optional')})`} type="url" inputMode="url" error={formState.errors.public_url?.message} {...register('public_url')} />
          <fieldset>
            <legend className="text-sm font-medium text-slate-700">{t('app_form.platforms')}</legend>
            <div className="mt-2 flex flex-wrap gap-4">
              {PLATFORMS.map((p) => <Checkbox key={p} label={t(`platforms.${p}`)} value={p} {...register('platforms')} />)}
            </div>
            {formState.errors.platforms && <p className="mt-1 text-xs text-red-600">{formState.errors.platforms.message}</p>}
          </fieldset>
          <Button type="submit" disabled={formState.isSubmitting}>{t('common.save')}</Button>
        </form>
      </Card>
      {app ? <IconSection app={app} /> : <p className="text-sm text-slate-500">{t('app_form.icon_after_create')}</p>}
      {app && <DeleteSection app={app} />}
    </div>
  )
}

function IconSection({ app }: { app: Application }) {
  const { t } = useTranslation()
  const upload = useUploadIcon(app.id)
  const input = useRef<HTMLInputElement>(null)
  const [error, setError] = useState<string | null>(null)

  const onChange = async (file: File | undefined) => {
    if (!file) return
    setError(null)
    try {
      await upload.mutateAsync(file)
    } catch (e) {
      const errors: Record<string, string> = {}
      const text = applyServerErrors(e, (field, err) => { errors[field] = err.message ?? '' }, t)
      setError(text ?? Object.values(errors)[0] ?? t('errors.generic'))
    } finally {
      if (input.current) input.current.value = ''
    }
  }

  return (
    <Card className="space-y-3">
      <h2 className="text-lg font-semibold">{t('app_form.icon')}</h2>
      {error && <Alert>{error}</Alert>}
      <div className="flex items-center gap-4">
        <AppIcon url={app.icon_url} name={app.name} size={64} />
        <div>
          <label className="inline-flex cursor-pointer items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">
            {t('app_form.upload_icon')}
            <input ref={input} type="file" accept="image/png,image/jpeg,image/webp" className="sr-only" disabled={upload.isPending} onChange={(e) => void onChange(e.target.files?.[0])} />
          </label>
          <p className="mt-1 text-xs text-slate-500">{t('app_form.icon_help')}</p>
        </div>
      </div>
    </Card>
  )
}

function DeleteSection({ app }: { app: Application }) {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const remove = useDeleteApplication(app.id)
  const [error, setError] = useState<string | null>(null)
  const onDelete = async () => {
    if (!window.confirm(t('app_form.confirm_delete'))) return
    try {
      await remove.mutateAsync()
      navigate('/dev', { replace: true })
    } catch (e) {
      const errors: string[] = []
      const text = applyServerErrors(e, (_f, err) => { errors.push(err.message ?? '') }, t)
      setError(text ?? errors[0] ?? t('errors.generic'))
    }
  }
  return (
    <div className="space-y-2">
      {error && <Alert>{error}</Alert>}
      <Button variant="danger" onClick={() => void onDelete()} disabled={remove.isPending}>{t('app_form.delete')}</Button>
    </div>
  )
}
