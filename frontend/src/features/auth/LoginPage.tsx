import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate, useSearchParams } from 'react-router'
import { z } from 'zod'
import { Alert, Button, Card, Checkbox, TextField } from '../../components/ui'
import { applyServerErrors } from '../../lib/forms'
import { safeRedirect } from './redirect'
import { useLogin } from './useAuth'

const schema = z.object({
  email: z.email(),
  password: z.string().min(1),
  remember: z.boolean(),
})
type Values = z.infer<typeof schema>

export default function LoginPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const login = useLogin()
  const [formError, setFormError] = useState<string | null>(null)
  const { register, handleSubmit, setError, formState } = useForm<Values>({
    resolver: zodResolver(schema),
    defaultValues: { email: '', password: '', remember: true },
  })

  const onSubmit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      await login.mutateAsync(values)
      navigate(safeRedirect(params.get('redirect')), { replace: true })
    } catch (e) {
      setFormError(applyServerErrors(e, setError, t))
    }
  })

  return (
    <div className="mx-auto max-w-md">
      <Card>
        <h1 className="mb-6 text-2xl font-semibold">{t('auth.login_title')}</h1>
        <form onSubmit={onSubmit} noValidate className="space-y-4">
          {formError && <Alert>{formError}</Alert>}
          {params.get('reset') === '1' && <Alert kind="success">{t('auth.reset_done')}</Alert>}
          <TextField label={t('auth.email')} type="email" autoComplete="email" error={formState.errors.email?.message} {...register('email')} />
          <TextField label={t('auth.password')} type="password" autoComplete="current-password" error={formState.errors.password?.message} {...register('password')} />
          <Checkbox label={t('auth.remember')} {...register('remember')} />
          <Button type="submit" className="w-full" disabled={formState.isSubmitting}>
            {t('auth.login_submit')}
          </Button>
        </form>
        <div className="mt-6 flex flex-col gap-2 text-sm">
          <Link className="text-brand-700 hover:underline" to="/forgot-password">{t('auth.forgot')}</Link>
          <p>
            {t('auth.no_account')}{' '}
            <Link className="text-brand-700 hover:underline" to={`/register${params.get('redirect') ? `?redirect=${encodeURIComponent(params.get('redirect')!)}` : ''}`}>
              {t('nav.register')}
            </Link>
          </p>
        </div>
      </Card>
    </div>
  )
}
