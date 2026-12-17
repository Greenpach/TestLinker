import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Alert, Button, Card, Checkbox, Spinner, TextField } from '../../components/ui'
import { apiErrorMessage } from '../recruitment/errors'
import { useAdminPlans, useUpdatePlan } from './queries'
import type { AdminPlan } from './types'

/** Offres : nom, quota et prix modifiables sans toucher au code. Les nouveaux prix valent pour les prochains paiements. */
export default function PlansAdminPage() {
  const { t } = useTranslation()
  const { data, isLoading, isError } = useAdminPlans()
  if (isLoading) return <Spinner label={t('common.loading')} />
  if (isError || !data) return <Alert>{t('errors.generic')}</Alert>
  return (
    <div className="space-y-4">
      <p className="text-sm text-slate-600">{t('admin.plans.help')}</p>
      {data.map((plan) => <PlanForm key={`${plan.id}-${plan.price_monthly}-${plan.max_active_campaigns}`} plan={plan} />)}
    </div>
  )
}

function PlanForm({ plan }: { plan: AdminPlan }) {
  const { t } = useTranslation()
  const update = useUpdatePlan()
  const [form, setForm] = useState(plan)
  const [error, setError] = useState<string | null>(null)
  const [saved, setSaved] = useState(false)
  const num = (v: string) => (v === '' ? 0 : Math.max(0, Math.trunc(Number(v))))

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setSaved(false)
    try {
      await update.mutateAsync(form)
      setSaved(true)
    } catch (err) {
      setError(apiErrorMessage(err, t))
    }
  }

  return (
    <Card>
      <form className="space-y-3" onSubmit={(e) => void submit(e)}>
        <h2 className="font-semibold">{plan.code}</h2>
        {error && <Alert>{error}</Alert>}
        {saved && <Alert kind="success">{t('common.saved')}</Alert>}
        <div className="grid gap-3 sm:grid-cols-2">
          <TextField label={t('admin.plans.name_fr')} required maxLength={60} value={form.name_fr} onChange={(e) => setForm({ ...form, name_fr: e.target.value })} />
          <TextField label={t('admin.plans.name_en')} required maxLength={60} value={form.name_en} onChange={(e) => setForm({ ...form, name_en: e.target.value })} />
          <TextField label={t('admin.plans.max_active_campaigns')} type="number" min={1} max={1000} required value={form.max_active_campaigns} onChange={(e) => setForm({ ...form, max_active_campaigns: num(e.target.value) })} />
          {!plan.is_free && (
            <>
              <TextField label={t('admin.plans.price_monthly', { currency: plan.currency })} help={t('admin.plans.price_help')} type="number" min={100} step={5} required value={form.price_monthly} onChange={(e) => setForm({ ...form, price_monthly: num(e.target.value) })} />
              <TextField label={t('admin.plans.price_yearly', { currency: plan.currency })} type="number" min={100} step={5} required value={form.price_yearly} onChange={(e) => setForm({ ...form, price_yearly: num(e.target.value) })} />
            </>
          )}
        </div>
        {!plan.is_free && <Checkbox label={t('admin.plans.is_active')} checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} />}
        <Button type="submit" disabled={update.isPending}>{t('common.save')}</Button>
      </form>
    </Card>
  )
}
