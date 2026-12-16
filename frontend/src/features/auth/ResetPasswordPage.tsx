import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { useNavigate, useSearchParams } from 'react-router'
import { z } from 'zod'
import { Alert, Button, Card, TextField } from '../../components/ui'
import { http } from '../../lib/api'
import { applyServerErrors } from '../../lib/forms'

const schema = z
  .object({ password: z.string().min(10), password_confirmation: z.string() })
  .refine((v) => v.password === v.password_confirmation, { path: ['password_confirmation'] })
type Values = z.infer<typeof schema>

export default function ResetPasswordPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const [params] = useSearchParams()
  const [formError, setFormError] = useState<string | null>(null)
  const { register, handleSubmit, setError, formState } = useForm<Values>({ resolver: zodResolver(schema) })

  const onSubmit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      await http.post('/auth/reset-password', { ...values, token: params.get('token'), email: params.get('email') })
      navigate('/login?reset=1', { replace: true })
    } catch (e) {
      setFormError(applyServerErrors(e, setError, t))
    }
  })

  return (
    <div className="mx-auto max-w-md">
      <Card>
        <h1 className="mb-6 text-2xl font-semibold">{t('auth.reset_title')}</h1>
        <form onSubmit={onSubmit} noValidate className="space-y-4">
          {formError && <Alert>{formError}</Alert>}
          <TextField label={t('auth.password')} help={t('auth.password_help')} type="password" autoComplete="new-password" error={formState.errors.password?.message} {...register('password')} />
          <TextField label={t('auth.password_confirmation')} type="password" autoComplete="new-password" error={formState.errors.password_confirmation?.message} {...register('password_confirmation')} />
          <Button type="submit" className="w-full" disabled={formState.isSubmitting}>{t('auth.reset_submit')}</Button>
        </form>
      </Card>
    </div>
  )
}
