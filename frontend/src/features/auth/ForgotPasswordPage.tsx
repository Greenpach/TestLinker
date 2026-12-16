import { zodResolver } from '@hookform/resolvers/zod'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { Alert, Button, Card, TextField } from '../../components/ui'
import { http } from '../../lib/api'
import { applyServerErrors } from '../../lib/forms'

const schema = z.object({ email: z.email() })
type Values = z.infer<typeof schema>

export default function ForgotPasswordPage() {
  const { t } = useTranslation()
  const [sent, setSent] = useState(false)
  const [formError, setFormError] = useState<string | null>(null)
  const { register, handleSubmit, setError, formState } = useForm<Values>({ resolver: zodResolver(schema) })

  const onSubmit = handleSubmit(async (values) => {
    setFormError(null)
    try {
      await http.post('/auth/forgot-password', values)
      setSent(true)
    } catch (e) {
      setFormError(applyServerErrors(e, setError, t))
    }
  })

  return (
    <div className="mx-auto max-w-md">
      <Card>
        <h1 className="mb-2 text-2xl font-semibold">{t('auth.forgot_title')}</h1>
        <p className="mb-6 text-sm text-slate-600">{t('auth.forgot_body')}</p>
        {sent ? (
          <Alert kind="success">{t('auth.forgot_sent')}</Alert>
        ) : (
          <form onSubmit={onSubmit} noValidate className="space-y-4">
            {formError && <Alert>{formError}</Alert>}
            <TextField label={t('auth.email')} type="email" autoComplete="email" error={formState.errors.email?.message} {...register('email')} />
            <Button type="submit" className="w-full" disabled={formState.isSubmitting}>{t('auth.forgot_submit')}</Button>
          </form>
        )}
      </Card>
    </div>
  )
}
