import { zodResolver } from '@hookform/resolvers/zod'
import { useMemo, useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate } from 'react-router'
import { z } from 'zod'
import { Alert, Button, Card, Checkbox, SelectField, TextField } from '../../components/ui'
import { COUNTRY_CODES, countryOptions } from '../../lib/countries'
import { applyServerErrors } from '../../lib/forms'
import { useRegister } from './useAuth'

export const USERNAME_PATTERN = /^[A-Za-z0-9_-]{3,30}$/

const schema = z
  .object({
    username: z.string().regex(USERNAME_PATTERN),
    email: z.email(),
    password: z.string().min(10),
    password_confirmation: z.string(),
    country_code: z.enum(COUNTRY_CODES),
    accept_terms: z.literal(true),
    accept_privacy: z.literal(true),
  })
  .refine((v) => v.password === v.password_confirmation, { path: ['password_confirmation'] })
type Values = z.input<typeof schema>

export default function RegisterPage() {
  const { t, i18n } = useTranslation()
  const navigate = useNavigate()
  const registerUser = useRegister()
  const [formError, setFormError] = useState<string | null>(null)
  const countries = useMemo(() => countryOptions(i18n.resolvedLanguage ?? 'fr'), [i18n.resolvedLanguage])
  const { register, handleSubmit, setError, formState } = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: { username: '', email: '', password: '', password_confirmation: '', accept_terms: false as never, accept_privacy: false as never },
  })
  const err = (name: keyof Values) => (formState.errors[name] ? formState.errors[name]?.message : undefined)

  const onSubmit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      await registerUser.mutateAsync(values as Required<Values> & { accept_terms: true; accept_privacy: true })
      navigate('/verify-email', { replace: true })
    } catch (e) {
      setFormError(applyServerErrors(e, setError, t))
    }
  })

  return (
    <div className="mx-auto max-w-md">
      <Card>
        <h1 className="mb-6 text-2xl font-semibold">{t('auth.register_title')}</h1>
        <form onSubmit={onSubmit} noValidate className="space-y-4">
          {formError && <Alert>{formError}</Alert>}
          <TextField label={t('auth.username')} help={t('auth.username_help')} autoComplete="username" error={err('username')} {...register('username')} />
          <TextField label={t('auth.email')} help={t('auth.email_help')} type="email" autoComplete="email" error={err('email')} {...register('email')} />
          <TextField label={t('auth.password')} help={t('auth.password_help')} type="password" autoComplete="new-password" error={err('password')} {...register('password')} />
          <TextField label={t('auth.password_confirmation')} type="password" autoComplete="new-password" error={err('password_confirmation')} {...register('password_confirmation')} />
          <SelectField label={t('auth.country')} error={err('country_code')} defaultValue="" {...register('country_code')}>
            <option value="" disabled>{t('auth.choose_country')}</option>
            {countries.map((c) => (
              <option key={c.code} value={c.code}>{c.name}</option>
            ))}
          </SelectField>
          <Checkbox
            label={<>{t('auth.accept_terms')} (<Link className="text-brand-700 underline" to="/terms" target="_blank">{t('legal.read')}</Link>)</>}
            error={err('accept_terms')}
            {...register('accept_terms')}
          />
          <Checkbox
            label={<>{t('auth.accept_privacy')} (<Link className="text-brand-700 underline" to="/privacy" target="_blank">{t('legal.read')}</Link>)</>}
            error={err('accept_privacy')}
            {...register('accept_privacy')}
          />
          <Button type="submit" className="w-full" disabled={formState.isSubmitting}>
            {t('auth.register_submit')}
          </Button>
        </form>
        <p className="mt-6 text-sm">
          {t('auth.have_account')}{' '}
          <Link className="text-brand-700 hover:underline" to="/login">{t('nav.login')}</Link>
        </p>
      </Card>
    </div>
  )
}
