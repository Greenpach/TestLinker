import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button } from '../../components/ui'
import { ApiError, http } from '../../lib/api'
import type { Me } from '../../lib/types'
import { meKey } from '../auth/useAuth'

export default function AvatarSection({ me }: { me: Me }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const input = useRef<HTMLInputElement>(null)
  const [error, setError] = useState<string | null>(null)
  const onDone = (data: Me) => qc.setQueryData(meKey, data)
  const onError = (e: unknown) =>
    setError(e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? (e.status === 0 ? t('errors.network') : t('errors.generic'))) : t('errors.generic'))

  const upload = useMutation({
    mutationFn: async (file: File) => {
      const form = new FormData()
      form.append('avatar', file)
      return (await http.upload<{ data: Me }>('/me/avatar', form)).data
    },
    onSuccess: onDone,
    onError,
    onSettled: () => { if (input.current) input.current.value = '' },
  })
  const remove = useMutation({
    mutationFn: async () => (await http.delete<{ data: Me }>('/me/avatar'))?.data,
    onSuccess: (data) => (data ? onDone(data) : void qc.invalidateQueries({ queryKey: meKey })),
    onError,
  })

  return (
    <section className="mb-6 space-y-3 border-b border-slate-100 pb-6">
      <h2 className="text-sm font-medium text-slate-700">{t('avatar.title')}</h2>
      {error && <Alert>{error}</Alert>}
      <div className="flex flex-wrap items-center gap-4">
        {me.avatar_url ? (
          <img src={me.avatar_url} alt="" className="h-16 w-16 rounded-full border border-slate-200 object-cover" />
        ) : (
          <span aria-hidden="true" className="flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-xl font-semibold text-brand-800">
            {me.username.slice(0, 1).toUpperCase()}
          </span>
        )}
        <label className="inline-flex cursor-pointer items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50">
          {t('avatar.upload')}
          <input
            ref={input}
            type="file"
            accept="image/png,image/jpeg,image/webp"
            className="sr-only"
            disabled={upload.isPending}
            onChange={(e) => { setError(null); const f = e.target.files?.[0]; if (f) upload.mutate(f) }}
          />
        </label>
        {me.avatar_url && (
          <Button variant="secondary" onClick={() => { setError(null); remove.mutate() }} disabled={remove.isPending}>{t('avatar.remove')}</Button>
        )}
      </div>
      <p className="text-xs text-slate-500">{t('avatar.help')}</p>
    </section>
  )
}
