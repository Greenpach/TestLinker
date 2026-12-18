import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import { Alert, Badge, Button, Spinner } from '../../components/ui'
import { http } from '../../lib/api'

interface OpenSession {
  key: string
  current: boolean
  device: { browser: string | null; os: string | null }
  ip_address: string | null
  last_active_at: string
}

/** Sessions ouvertes (§5.1) : appareils connectés au compte, fermeture à distance. */
export default function SessionsSection() {
  const { t, i18n } = useTranslation()
  const qc = useQueryClient()
  const sessions = useQuery({ queryKey: ['me', 'sessions'], queryFn: async () => (await http.get<{ data: OpenSession[] }>('/me/sessions')).data })
  const close = useMutation({
    mutationFn: async (key: string | null) => http.delete<void>(key ? `/me/sessions/${key}` : '/me/sessions'),
    onSuccess: () => void qc.invalidateQueries({ queryKey: ['me', 'sessions'] }),
  })
  const when = (iso: string) => new Intl.DateTimeFormat(i18n.resolvedLanguage ?? 'fr', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso))
  const others = sessions.data?.filter((s) => !s.current) ?? []

  return (
    <section className="mt-8 space-y-3 border-t border-slate-100 pt-6">
      <h2 className="font-semibold">{t('sessions.title')}</h2>
      <p className="text-sm text-slate-600">{t('sessions.help')}</p>
      {sessions.isLoading && <Spinner label={t('common.loading')} />}
      {(sessions.isError || close.isError) && <Alert>{t('errors.generic')}</Alert>}
      <ul className="divide-y divide-slate-100">
        {sessions.data?.map((s) => (
          <li key={s.key} className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
            <span>
              <span className="font-medium">{[s.device.browser, s.device.os].filter(Boolean).join(' · ') || t('sessions.unknown')}</span>
              {s.current && <span className="ml-2"><Badge tone="bg-green-100 text-green-800">{t('sessions.current')}</Badge></span>}
              <span className="block text-xs text-slate-500">{t('sessions.last_active', { date: when(s.last_active_at) })}{s.ip_address ? ` · ${s.ip_address}` : ''}</span>
            </span>
            {!s.current && <Button variant="secondary" onClick={() => close.mutate(s.key)} disabled={close.isPending}>{t('sessions.close')}</Button>}
          </li>
        ))}
      </ul>
      {others.length > 1 && <Button variant="secondary" onClick={() => close.mutate(null)} disabled={close.isPending}>{t('sessions.close_all')}</Button>}
    </section>
  )
}
