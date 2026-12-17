import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Alert, AppIcon, Button, Card, Spinner, StatusBadge, TextArea } from '../../components/ui'
import { ApiError, http } from '../../lib/api'
import { formatDate } from '../../lib/format'
import type { Campaign, Paginated } from '../../lib/types'
import CampaignDetails from '../catalog/CampaignDetails'
import DisputesQueue from '../rewards/DisputesQueue'

type Tab = 'pending_moderation' | 'suspended' | 'disputes'
type Decision = 'approve' | 'request-changes' | 'suspend' | 'reinstate'

export default function ModerationPage() {
  const { t } = useTranslation()
  const [tab, setTab] = useState<Tab>('pending_moderation')
  const [done, setDone] = useState<string | null>(null)
  const list = useQuery({
    queryKey: ['moderation', tab],
    queryFn: () => http.get<Paginated<Campaign>>(`/moderation/campaigns?status=${tab}`),
    enabled: tab !== 'disputes',
  })

  return (
    <div className="space-y-6">
      <h1 className="text-2xl font-semibold">{t('moderation.title')}</h1>
      <div role="tablist" className="flex gap-2">
        {(['pending_moderation', 'suspended', 'disputes'] as const).map((key) => (
          <button
            key={key}
            role="tab"
            aria-selected={tab === key}
            onClick={() => { setTab(key); setDone(null) }}
            className={`rounded-lg px-3 py-2 text-sm font-medium ${tab === key ? 'bg-brand-50 text-brand-800' : 'text-slate-700 hover:bg-slate-100'}`}
          >
            {t(`moderation.tabs.${key}`)}
          </button>
        ))}
      </div>
      {tab === 'disputes' ? (
        <DisputesQueue />
      ) : (
        <>
          {done && <Alert kind="success">{t('moderation.done')} — {done}</Alert>}
          {list.isLoading && <Spinner label={t('common.loading')} />}
          {list.isError && <Alert>{t('errors.generic')}</Alert>}
          {list.data?.data.length === 0 && <Card><p className="text-sm text-slate-600">{t('moderation.empty')}</p></Card>}
          <div className="space-y-4">
            {list.data?.data.map((c) => <ModerationItem key={c.id} campaign={c} onDone={() => setDone(c.title)} />)}
          </div>
        </>
      )}
    </div>
  )
}

function ModerationItem({ campaign, onDone }: { campaign: Campaign; onDone: () => void }) {
  const { t, i18n } = useTranslation()
  const qc = useQueryClient()
  const [reason, setReason] = useState('')
  const [open, setOpen] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const decide = useMutation({
    mutationFn: (decision: Decision) => http.post(`/moderation/campaigns/${campaign.id}/${decision}`, { reason: reason.trim() || null }),
    onSuccess: () => {
      onDone()
      void qc.invalidateQueries({ queryKey: ['moderation'] })
      void qc.invalidateQueries({ queryKey: ['catalog'] })
    },
  })

  const run = async (decision: Decision, needsReason: boolean) => {
    setError(null)
    if (needsReason && !reason.trim()) return setError(t('moderation.reason_required'))
    try {
      await decide.mutateAsync(decision)
    } catch (e) {
      setError(e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? t('errors.generic')) : t('errors.generic'))
    }
  }

  const pending = campaign.status === 'pending_moderation'

  return (
    <Card className="space-y-4">
      <div className="flex flex-wrap items-start gap-3">
        <AppIcon url={campaign.application.icon_url} name={campaign.application.name} />
        <div className="min-w-0 flex-1">
          <h2 className="font-semibold">{campaign.title}</h2>
          <p className="text-xs text-slate-500">
            {campaign.application.name} · {t('moderation.submitted_by', { username: campaign.developer.username })}
            {campaign.published_at && ` · ${formatDate(campaign.published_at, i18n.resolvedLanguage ?? 'fr')}`}
          </p>
        </div>
        <StatusBadge status={campaign.status} label={t(`status.${campaign.status}`)} />
      </div>
      <p className="text-sm text-slate-700">{campaign.short_description}</p>
      <button type="button" className="text-sm text-brand-700 underline" aria-expanded={open} onClick={() => setOpen(!open)}>
        {t('campaign.details')}
      </button>
      {open && <CampaignDetails campaign={campaign} />}
      {!pending && <Link to={`/campaigns/${campaign.id}`} className="block text-sm text-brand-700 underline">{t('dev_campaign.public_page')}</Link>}
      {error && <Alert>{error}</Alert>}
      <TextArea label={t('moderation.reason')} rows={2} maxLength={2000} value={reason} onChange={(e) => setReason(e.target.value)} />
      <div className="flex flex-wrap gap-2">
        {pending ? (
          <>
            <Button onClick={() => void run('approve', false)} disabled={decide.isPending}>{t('moderation.approve')}</Button>
            <Button variant="secondary" onClick={() => void run('request-changes', true)} disabled={decide.isPending}>{t('moderation.request_changes')}</Button>
          </>
        ) : (
          <Button onClick={() => void run('reinstate', false)} disabled={decide.isPending}>{t('moderation.reinstate')}</Button>
        )}
      </div>
    </Card>
  )
}

/** Suspension d'une campagne publique, depuis sa page (modérateurs uniquement). */
export function SuspendBox({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const [reason, setReason] = useState('')
  const [error, setError] = useState<string | null>(null)
  const suspend = useMutation({
    mutationFn: async () => (await http.post<{ data: Campaign }>(`/moderation/campaigns/${campaign.id}/suspend`, { reason: reason.trim() })).data,
    onSuccess: (data) => {
      qc.setQueryData(['campaign', String(campaign.id)], data)
      void qc.invalidateQueries({ queryKey: ['catalog'] })
      void qc.invalidateQueries({ queryKey: ['moderation'] })
    },
  })
  const run = async () => {
    setError(null)
    if (!reason.trim()) return setError(t('moderation.reason_required'))
    try {
      await suspend.mutateAsync()
    } catch (e) {
      setError(e instanceof ApiError ? (Object.values(e.errors)[0]?.[0] ?? t('errors.generic')) : t('errors.generic'))
    }
  }
  return (
    <Card className="space-y-3">
      <h2 className="text-sm font-semibold">{t('nav.moderation')}</h2>
      {error && <Alert>{error}</Alert>}
      <TextArea label={t('moderation.reason')} rows={2} maxLength={2000} value={reason} onChange={(e) => setReason(e.target.value)} />
      <Button variant="danger" onClick={() => void run()} disabled={suspend.isPending}>{t('moderation.suspend')}</Button>
    </Card>
  )
}
