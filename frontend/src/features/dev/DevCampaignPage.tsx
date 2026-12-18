import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useLocation, useParams } from 'react-router'
import { Alert, AppIcon, Button, Card, Checkbox, Spinner, StatusBadge } from '../../components/ui'
import { ApiError } from '../../lib/api'
import type { Campaign } from '../../lib/types'
import { useMe } from '../auth/useAuth'
import CampaignDetails from '../catalog/CampaignDetails'
import { useCampaign } from '../catalog/queries'
import CandidatesSection from '../recruitment/CandidatesSection'
import { type CampaignAction, useCampaignAction } from './queries'

const linkButton = 'inline-flex items-center rounded-lg px-4 py-2 text-sm font-medium'

export default function DevCampaignPage() {
  const { id } = useParams()
  const { t } = useTranslation()
  const { data: campaign, isLoading } = useCampaign(id)
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (!campaign || !campaign.is_mine || !campaign.owner) return <Alert>{t('errors.not_found')}</Alert>
  return <Manage campaign={campaign} />
}

function Manage({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const location = useLocation()
  const { data: me } = useMe()
  const action = useCampaignAction(campaign.id)
  const [compliance, setCompliance] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const owner = campaign.owner!
  const status = campaign.status

  const run = async (name: CampaignAction, confirm = true) => {
    if (confirm && !window.confirm(t('dev_campaign.confirm'))) return
    setError(null)
    try {
      await action.mutateAsync({ action: name, body: name === 'publish' ? { compliance_accepted: compliance } : undefined })
    } catch (e) {
      if (e instanceof ApiError) {
        const first = Object.values(e.errors)[0]?.[0]
        setError(first ?? (e.status === 0 ? t('errors.network') : t('errors.generic')))
      } else setError(t('errors.generic'))
    }
  }

  const stats = [
    ['applications', owner.stats.applications],
    ['waitlisted', owner.stats.waitlisted],
    ['selected', owner.stats.selected],
    ['console_added', owner.stats.console_added],
    ['link_sent', owner.stats.link_sent],
    ['started', owner.stats.started],
    ['completed', owner.stats.completed],
  ] as const
  // Indicateurs complémentaires (§11.4) ; ceux des récompenses seulement si la campagne en propose.
  const details = owner.details
    ? (Object.entries(owner.details) as [keyof typeof owner.details, number][]).filter(([key]) => campaign.reward || !key.startsWith('rewards_'))
    : []

  return (
    <div className="space-y-6">
      <Link to="/dev" className="text-sm text-brand-700 underline">{t('dev_campaign.back')}</Link>
      <header className="flex flex-wrap items-start gap-4">
        <AppIcon url={campaign.application.icon_url} name={campaign.application.name} size={56} />
        <div className="min-w-0 flex-1">
          <h1 className="text-2xl font-semibold">{campaign.title}</h1>
          <p className="text-sm text-slate-600">{campaign.application.name}</p>
        </div>
        <StatusBadge status={status} label={t(`status.${status}`)} />
      </header>

      {(location.state as { saved?: boolean } | null)?.saved && <Alert kind="success">{t('campaign_form.saved')}</Alert>}
      {error && <Alert>{error}</Alert>}
      {owner.moderation_note && (status === 'draft' || status === 'suspended') && (
        <Alert kind={status === 'suspended' ? 'error' : 'info'}>
          <strong>{t('dev_campaign.moderation_note')} :</strong> <span className="whitespace-pre-line">{owner.moderation_note}</span>
        </Alert>
      )}

      <Card className="space-y-4">
        {status === 'draft' && (
          <>
            <div className="flex flex-wrap gap-2">
              <Link to={`/dev/campaigns/${campaign.id}/edit`} className={`${linkButton} border border-slate-300 bg-white hover:bg-slate-50`}>{t('dev.edit')}</Link>
              <Button variant="secondary" onClick={() => void run('archive')} disabled={action.isPending}>{t('dev_campaign.archive')}</Button>
            </div>
            <div className="space-y-3 border-t border-slate-100 pt-4">
              {me && !me.email_verified && <Alert kind="info">{t('dev.verify_first')}</Alert>}
              <Checkbox label={t('dev_campaign.compliance')} checked={compliance} onChange={(e) => setCompliance(e.target.checked)} />
              <Button onClick={() => void run('publish', false)} disabled={!compliance || action.isPending}>{t('dev_campaign.publish')}</Button>
              <p className="text-xs text-slate-500">{t('dev.quota')}</p>
            </div>
          </>
        )}
        {status === 'pending_moderation' && (
          <>
            <p className="text-sm text-slate-700">{t(campaign.published_at ? 'dev_campaign.pending_edit_info' : 'dev_campaign.pending_info')}</p>
            <Button variant="secondary" onClick={() => void run('withdraw')} disabled={action.isPending}>{t('dev_campaign.withdraw')}</Button>
          </>
        )}
        {status === 'suspended' && (
          <>
            <p className="text-sm text-slate-700">{t('dev_campaign.suspended_info')}</p>
            <Button variant="secondary" onClick={() => void run('archive')} disabled={action.isPending}>{t('dev_campaign.archive')}</Button>
          </>
        )}
        {(status === 'published' || status === 'recruitment_full' || status === 'in_progress' || status === 'completed') && (
          <div className="flex flex-wrap gap-2">
            <Link to={`/campaigns/${campaign.id}`} className={`${linkButton} border border-slate-300 bg-white hover:bg-slate-50`}>{t('dev_campaign.public_page')}</Link>
            {(status === 'published' || status === 'recruitment_full') && (
              <>
                <Link to={`/dev/campaigns/${campaign.id}/edit`} className={`${linkButton} border border-slate-300 bg-white hover:bg-slate-50`}>{t('dev.edit')}</Link>
                <Button variant="secondary" onClick={() => void run('close')} disabled={action.isPending}>{t('dev_campaign.close')}</Button>
              </>
            )}
            {status === 'in_progress' && <Button variant="secondary" onClick={() => void run('complete')} disabled={action.isPending}>{t('dev_campaign.complete')}</Button>}
            {status === 'completed' && <Button variant="secondary" onClick={() => void run('archive')} disabled={action.isPending}>{t('dev_campaign.archive')}</Button>}
          </div>
        )}
      </Card>

      <section>
        <h2 className="text-lg font-semibold">{t('dev_campaign.stats')}</h2>
        <dl className="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
          {stats.map(([key, value]) => (
            <div key={key} className="rounded-xl border border-slate-200 bg-white p-3">
              <dt className="text-xs text-slate-500">{t(`dev_campaign.stats_${key}`)}</dt>
              <dd className="mt-1 text-lg font-semibold">{key === 'selected' ? `${value} / ${campaign.capacity}` : value}</dd>
            </div>
          ))}
        </dl>
        {details.length > 0 && (
          <dl className="mt-2 grid grid-cols-2 gap-2 text-sm sm:grid-cols-5">
            {details.map(([key, value]) => (
              <div key={key} className="rounded-lg bg-slate-50 px-3 py-2">
                <dt className="text-xs text-slate-500">{t(`dev_campaign.details.${key}`)}</dt>
                <dd className="font-semibold">{value}</dd>
              </div>
            ))}
          </dl>
        )}
        <p className="mt-2 text-xs text-slate-500">{t('catalog.declarative_help')}</p>
      </section>

      {/* Une campagne déjà publiée garde ses candidats et ses tests pendant la relecture d'une modification. */}
      {(campaign.published_at || (status !== 'draft' && status !== 'pending_moderation')) && <CandidatesSection campaign={campaign} />}

      {owner.demo_credentials.web && (
        <section>
          <h2 className="text-lg font-semibold">{t('campaign_form.demo_credentials')}</h2>
          <p className="mt-1 text-xs text-slate-500">{t('campaign_form.demo_credentials_help')}</p>
          <pre className="mt-2 whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-sm">{owner.demo_credentials.web}</pre>
        </section>
      )}

      <p className="text-sm text-slate-700">{campaign.short_description}</p>
      <CampaignDetails campaign={campaign} />
    </div>
  )
}
