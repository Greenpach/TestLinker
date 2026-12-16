import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Alert, Button, SelectField, TextField } from '../../components/ui'
import { http } from '../../lib/api'
import { applyServerErrors } from '../../lib/forms'
import type { Device, DeviceKind } from '../../lib/types'

const KINDS: DeviceKind[] = ['android', 'ios', 'desktop', 'tablet']
type Values = Omit<Device, 'id'>
const empty: Values = { kind: 'android', model: '', os_name: '', os_version: '', browser: '' }

function DeviceForm({ initial, onDone }: { initial?: Device; onDone: () => void }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [formError, setFormError] = useState<string | null>(null)
  const { register, handleSubmit, setError, control, formState } = useForm<Values>({ defaultValues: initial ?? empty })
  const kind = useWatch({ control, name: 'kind' })

  const onSubmit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      if (initial) await http.put(`/me/devices/${initial.id}`, values)
      else await http.post('/me/devices', values)
      await qc.invalidateQueries({ queryKey: ['devices'] })
      onDone()
    } catch (e) {
      setFormError(applyServerErrors(e, setError, t))
    }
  })

  return (
    <form onSubmit={onSubmit} noValidate className="grid gap-4 rounded-xl border border-slate-200 p-4 sm:grid-cols-2">
      {formError && <div className="sm:col-span-2"><Alert>{formError}</Alert></div>}
      <SelectField label={t('devices.kind')} {...register('kind')}>
        {KINDS.map((k) => <option key={k} value={k}>{t(`devices.kinds.${k}`)}</option>)}
      </SelectField>
      {kind !== 'desktop' && <TextField label={t('devices.model')} error={formState.errors.model?.message} {...register('model')} />}
      <TextField label={t('devices.os_name')} error={formState.errors.os_name?.message} {...register('os_name')} />
      <TextField label={t('devices.os_version')} error={formState.errors.os_version?.message} {...register('os_version')} />
      {kind === 'desktop' && <TextField label={t('devices.browser')} error={formState.errors.browser?.message} {...register('browser')} />}
      <div className="flex gap-2 sm:col-span-2">
        <Button type="submit" disabled={formState.isSubmitting}>{t('common.save')}</Button>
        <Button type="button" variant="secondary" onClick={onDone}>{t('common.cancel')}</Button>
      </div>
    </form>
  )
}

export default function DevicesSection() {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [editing, setEditing] = useState<Device | 'new' | null>(null)
  const { data: devices = [], isLoading } = useQuery({
    queryKey: ['devices'],
    queryFn: async () => (await http.get<{ data: Device[] }>('/me/devices')).data,
  })
  const remove = useMutation({
    mutationFn: (id: number) => http.delete(`/me/devices/${id}`),
    onSuccess: () => qc.invalidateQueries({ queryKey: ['devices'] }),
  })

  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">{t('devices.intro')}</p>
      {isLoading && <p className="text-sm text-slate-500">{t('common.loading')}</p>}
      {!isLoading && devices.length === 0 && editing === null && <p className="text-sm text-slate-500">{t('devices.empty')}</p>}
      <ul className="divide-y divide-slate-100">
        {devices.map((d) =>
          editing !== 'new' && editing?.id === d.id ? (
            <li key={d.id} className="py-3"><DeviceForm initial={d} onDone={() => setEditing(null)} /></li>
          ) : (
            <li key={d.id} className="flex flex-wrap items-center justify-between gap-2 py-3">
              <div>
                <p className="font-medium">{t(`devices.kinds.${d.kind}`)}{d.model ? ` — ${d.model}` : ''}</p>
                <p className="text-sm text-slate-500">{[d.os_name, d.os_version, d.browser].filter(Boolean).join(' · ')}</p>
              </div>
              <div className="flex gap-2">
                <Button variant="secondary" onClick={() => setEditing(d)}>{t('common.edit')}</Button>
                <Button variant="secondary" onClick={() => window.confirm(t('devices.confirm_delete')) && remove.mutate(d.id)}>{t('common.delete')}</Button>
              </div>
            </li>
          ),
        )}
      </ul>
      {editing === 'new' ? <DeviceForm onDone={() => setEditing(null)} /> : <Button onClick={() => setEditing('new')}>{t('devices.add')}</Button>}
    </div>
  )
}
