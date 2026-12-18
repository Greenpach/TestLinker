import { type FormEvent, useMemo, useState } from 'react'
import { type FieldPath, useForm, useWatch } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useParams, useSearchParams } from 'react-router'
import { Alert, Badge, Button, Card, Checkbox, SelectField, Spinner, TextArea, TextField } from '../../components/ui'
import { ApiError } from '../../lib/api'
import { countryName, countryOptions } from '../../lib/countries'
import { applyServerErrors } from '../../lib/forms'
import type { Application, Campaign, CampaignStatus } from '../../lib/types'
import { useCampaign } from '../catalog/queries'
import { BROWSERS, CURRENCIES, type CampaignFormValues, errorField, SYSTEMS, toFormValues, toPayload } from './campaignForm'
import { useMyApplications, useSaveCampaign } from './queries'

/** Un brouillon reste un brouillon ; une campagne publiée ou complète repasse en modération. */
const EDITABLE: CampaignStatus[] = ['draft', 'published', 'recruitment_full']

export default function CampaignFormPage() {
  const { id } = useParams()
  const [params] = useSearchParams()
  const { t } = useTranslation()
  const apps = useMyApplications()
  const campaign = useCampaign(id)

  if (apps.isLoading || (id && campaign.isLoading)) return <Spinner label={t('common.loading')} />
  if (id && (!campaign.data || !campaign.data.is_mine)) return <Alert>{t('errors.not_found')}</Alert>
  if (campaign.data && !EDITABLE.includes(campaign.data.status)) {
    return (
      <div className="space-y-4">
        <Alert kind="info">{t('dev_campaign.not_editable')}</Alert>
        <Link to={`/dev/campaigns/${campaign.data.id}`} className="text-sm text-brand-700 underline">{t('dev.manage')}</Link>
      </div>
    )
  }
  return (
    <CampaignForm
      key={campaign.data?.id ?? 'new'}
      campaign={campaign.data}
      apps={apps.data ?? []}
      defaultApp={Number(params.get('app')) || apps.data?.[0]?.id}
    />
  )
}

function CampaignForm({ campaign, apps, defaultApp }: { campaign?: Campaign; apps: Application[]; defaultApp?: number }) {
  const { t, i18n } = useTranslation()
  const locale = i18n.resolvedLanguage ?? 'fr'
  const navigate = useNavigate()
  const save = useSaveCampaign(campaign?.id)
  const republish = campaign !== undefined && campaign.status !== 'draft'
  const [message, setMessage] = useState<string | null>(null)
  const [country, setCountry] = useState('')
  const countries = useMemo(() => countryOptions(locale), [locale])
  const { register, handleSubmit, setError, clearErrors, control, setValue, formState } = useForm<CampaignFormValues>({
    defaultValues: toFormValues(campaign, defaultApp),
  })
  const errors = formState.errors
  const err = (name: string) => (name.split('.').reduce<unknown>((o, k) => (o as Record<string, unknown> | undefined)?.[k], errors) as { message?: string } | undefined)?.message

  const [appValue, selectedCountries, rewardEnabled, android, ios, web] = useWatch({
    control,
    name: ['application_id', 'target_countries', 'reward_enabled', 'android.enabled', 'ios.enabled', 'web.enabled'],
  })
  const appId = Number(appValue)
  const app = campaign ? apps.find((a) => a.id === campaign.application.id) : apps.find((a) => a.id === appId)
  const supported = app?.platforms ?? []

  // Les erreurs du serveur restent attachées tant qu'on ne les efface pas : sans cela, l'envoi suivant serait bloqué.
  const submit = handleSubmit(async (values) => {
    setMessage(null)
    const { input, order } = toPayload(values, !campaign)
    try {
      const saved = await save.mutateAsync(input)
      navigate(`/dev/campaigns/${saved.id}`, { state: { saved: true } })
    } catch (e) {
      if (e instanceof ApiError && e.status === 422 && Object.keys(e.errors).length > 0) {
        const unmapped: string[] = []
        for (const [key, messages] of Object.entries(e.errors)) {
          const field = errorField(key, order)
          if (field === 'platforms' || field === 'campaign') unmapped.push(messages[0])
          else setError(field as FieldPath<CampaignFormValues>, { type: 'server', message: messages[0] })
        }
        setMessage(unmapped[0] ?? null)
        return
      }
      setMessage(applyServerErrors(e, setError, t))
    }
  })

  const onSubmit = (e: FormEvent) => {
    clearErrors()
    return submit(e)
  }

  const addCountry = () => {
    if (country && !selectedCountries.includes(country)) setValue('target_countries', [...selectedCountries, country])
    setCountry('')
  }

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <Link to={campaign ? `/dev/campaigns/${campaign.id}` : '/dev'} className="text-sm text-brand-700 underline">{t('dev_campaign.back')}</Link>
      <h1 className="text-2xl font-semibold">{campaign ? t('campaign_form.title_edit') : t('campaign_form.title_new')}</h1>
      <form onSubmit={onSubmit} noValidate className="space-y-6">
        {message && <Alert>{message}</Alert>}

        <Card className="space-y-4">
          {campaign ? (
            <p className="text-sm text-slate-700">{t('campaign_form.application')} : <strong>{campaign.application.name}</strong></p>
          ) : (
            <SelectField label={t('campaign_form.application')} error={err('application_id')} {...register('application_id')}>
              {apps.map((a) => <option key={a.id} value={a.id}>{a.name}</option>)}
            </SelectField>
          )}
          <TextField label={t('campaign_form.title')} maxLength={120} error={err('title')} {...register('title')} />
          <TextArea label={t('campaign_form.short_description')} help={t('campaign_form.short_description_help')} maxLength={280} rows={3} error={err('short_description')} {...register('short_description')} />
          <TextArea label={`${t('campaign_form.instructions')} (${t('common.optional')})`} help={t('campaign_form.instructions_help')} maxLength={10000} rows={8} error={err('instructions')} {...register('instructions')} />
          <div className="grid gap-4 sm:grid-cols-2">
            <TextField label={`${t('campaign_form.version')} (${t('common.optional')})`} maxLength={50} error={err('version_to_test')} {...register('version_to_test')} />
            <TextField label={t('campaign_form.capacity')} type="number" min={1} max={500} error={err('capacity')} {...register('capacity')} />
            <TextField label={t('campaign_form.duration')} type="number" min={1} max={365} error={err('duration_days')} {...register('duration_days')} />
            <TextField label={`${t('campaign_form.deadline')} (${t('common.optional')})`} type="date" error={err('apply_deadline')} {...register('apply_deadline')} />
            <TextField label={t('campaign_form.reminder')} type="number" min={1} max={60} error={err('inactivity_reminder_days')} {...register('inactivity_reminder_days')} />
          </div>
          <Checkbox label={t('campaign_form.waitlist')} {...register('waitlist_enabled')} />
        </Card>

        <Card className="space-y-4">
          <h2 className="text-lg font-semibold">{t('campaign_form.countries')}</h2>
          <p className="text-xs text-slate-500">{t('campaign_form.countries_help')}</p>
          <div className="flex flex-wrap gap-2">
            {selectedCountries.map((code) => (
              <button
                key={code}
                type="button"
                onClick={() => setValue('target_countries', selectedCountries.filter((c) => c !== code))}
                className="rounded-full bg-brand-50 px-3 py-1 text-xs text-brand-800 hover:bg-brand-100"
                aria-label={`${t('common.delete')} ${countryName(code, locale)}`}
              >
                {countryName(code, locale)} ×
              </button>
            ))}
          </div>
          <div className="flex gap-2">
            <label htmlFor="add-country" className="sr-only">{t('campaign_form.add_country')}</label>
            <select id="add-country" value={country} onChange={(e) => setCountry(e.target.value)} className="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
              <option value="">{t('campaign_form.add_country')}</option>
              {countries.filter((c) => !selectedCountries.includes(c.code)).map((c) => <option key={c.code} value={c.code}>{c.name}</option>)}
            </select>
            <Button type="button" variant="secondary" onClick={addCountry} disabled={!country}>{t('common.add')}</Button>
          </div>
          {err('target_countries') && <p className="text-xs text-red-600">{err('target_countries')}</p>}
          <TextArea label={`${t('campaign_form.devices')} (${t('common.optional')})`} help={t('campaign_form.devices_help')} rows={3} error={err('target_devices')} {...register('target_devices')} />
        </Card>

        <Card className="space-y-4">
          <h2 className="text-lg font-semibold">{t('campaign_form.platforms')}</h2>

          {supported.includes('android') && (
            <div className="space-y-3 rounded-xl border border-slate-200 p-4">
              <Checkbox label={<Badge>{t('platforms.android')}</Badge>} error={err('android.enabled')} {...register('android.enabled')} />
              {android && (
                <SelectField label={t('campaign_form.track')} error={err('android.track')} {...register('android.track')}>
                  {(['internal', 'closed', 'open'] as const).map((tr) => <option key={tr} value={tr}>{t(`campaign.tracks.${tr}`)}</option>)}
                </SelectField>
              )}
            </div>
          )}

          {supported.includes('ios') && (
            <div className="space-y-3 rounded-xl border border-slate-200 p-4">
              <Checkbox label={<Badge>{t('platforms.ios')}</Badge>} error={err('ios.enabled')} {...register('ios.enabled')} />
              {ios && (
                <div className="grid gap-4 sm:grid-cols-3">
                  <SelectField label={t('campaign_form.invite_mode')} error={err('ios.invite_mode')} {...register('ios.invite_mode')}>
                    <option value="">—</option>
                    <option value="email">{t('campaign.invite_modes.email')}</option>
                    <option value="public_link">{t('campaign.invite_modes.public_link')}</option>
                  </SelectField>
                  <TextField label={`${t('campaign_form.build')} (${t('common.optional')})`} maxLength={50} error={err('ios.build_number')} {...register('ios.build_number')} />
                  <TextField label={`${t('campaign_form.expires_on')} (${t('common.optional')})`} type="date" error={err('ios.expires_on')} {...register('ios.expires_on')} />
                </div>
              )}
            </div>
          )}

          {supported.includes('web') && (
            <div className="space-y-3 rounded-xl border border-slate-200 p-4">
              <Checkbox label={<Badge>{t('platforms.web')}</Badge>} error={err('web.enabled')} {...register('web.enabled')} />
              {web && (
                <>
                  <fieldset>
                    <legend className="text-sm font-medium text-slate-700">{t('campaign_form.browsers')}</legend>
                    <div className="mt-2 flex flex-wrap gap-4">
                      {BROWSERS.map((b) => <Checkbox key={b} label={b} value={b} {...register('web.browsers')} />)}
                    </div>
                  </fieldset>
                  <fieldset>
                    <legend className="text-sm font-medium text-slate-700">{t('campaign_form.operating_systems')}</legend>
                    <div className="mt-2 flex flex-wrap gap-4">
                      {SYSTEMS.map((s) => <Checkbox key={s} label={s} value={s} {...register('web.operating_systems')} />)}
                    </div>
                  </fieldset>
                  {!android && !ios && (
                    <Checkbox
                      label={t('campaign_form.testing_email_optional')}
                      error={err('web.testing_email_optional')}
                      {...register('web.testing_email_optional')}
                    />
                  )}
                  <TextArea
                    label={`${t('campaign_form.demo_credentials')} (${t('common.optional')})`}
                    help={t('campaign_form.demo_credentials_help')}
                    rows={2}
                    maxLength={1000}
                    autoComplete="off"
                    error={err('web.demo_credentials')}
                    {...register('web.demo_credentials')}
                  />
                </>
              )}
            </div>
          )}
        </Card>

        <Card className="space-y-4">
          <h2 className="text-lg font-semibold">{t('campaign_form.reward')}</h2>
          <Checkbox label={t('campaign_form.reward_enabled')} {...register('reward_enabled')} />
          {rewardEnabled && (
            <>
              <div className="grid gap-4 sm:grid-cols-2">
                <TextField label={t('campaign_form.reward_amount')} type="number" min={0} step="0.01" error={err('reward_amount')} {...register('reward_amount')} />
                <SelectField label={t('campaign_form.reward_currency')} error={err('reward_currency')} {...register('reward_currency')}>
                  {CURRENCIES.map((c) => <option key={c} value={c}>{c}</option>)}
                </SelectField>
                <TextField label={t('campaign_form.reward_payment_method')} maxLength={120} error={err('reward_payment_method')} {...register('reward_payment_method')} />
                <TextField label={t('campaign_form.reward_payment_delay')} type="number" min={0} max={180} error={err('reward_payment_delay_days')} {...register('reward_payment_delay_days')} />
              </div>
              <TextArea label={t('campaign_form.reward_conditions')} help={t('campaign_form.reward_conditions_help')} maxLength={2000} rows={3} error={err('reward_conditions')} {...register('reward_conditions')} />
              <Alert kind="info">{t('campaign_form.reward_external')}</Alert>
            </>
          )}
        </Card>

        {republish && <Alert kind="info">{t('campaign_form.remoderation_warning')}</Alert>}
        <Button type="submit" disabled={formState.isSubmitting}>{t(republish ? 'campaign_form.save_and_resubmit' : 'campaign_form.save_draft')}</Button>
      </form>
    </div>
  )
}
