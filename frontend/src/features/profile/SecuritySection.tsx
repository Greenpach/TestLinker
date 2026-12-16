import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router'
import { Alert, Button, TextField } from '../../components/ui'
import { ensureCsrf, http } from '../../lib/api'
import { applyServerErrors } from '../../lib/forms'
import { meKey } from '../auth/useAuth'

interface PasswordValues { current_password: string; password: string; password_confirmation: string }

export default function SecuritySection() {
  const { t } = useTranslation()
  const qc = useQueryClient()
  const navigate = useNavigate()
  const [message, setMessage] = useState<{ kind: 'success' | 'error'; text: string } | null>(null)
  const pwd = useForm<PasswordValues>()
  const del = useForm<{ password: string }>()
  const deleteAccount = useMutation({ mutationFn: (v: { password: string }) => http.delete('/me', v) })

  const onPassword = pwd.handleSubmit(async (values) => {
    setMessage(null)
    try {
      await http.put('/me/password', values)
      pwd.reset()
      setMessage({ kind: 'success', text: t('account.password_changed') })
    } catch (e) {
      const text = applyServerErrors(e, pwd.setError, t)
      if (text) setMessage({ kind: 'error', text })
    }
  })

  const onDelete = del.handleSubmit(async (values) => {
    try {
      await deleteAccount.mutateAsync(values)
      qc.clear()
      qc.setQueryData(meKey, null)
      await ensureCsrf(true)
      navigate('/?deleted=1', { replace: true })
    } catch (e) {
      applyServerErrors(e, del.setError, t)
    }
  })

  return (
    <div className="space-y-10">
      <form onSubmit={onPassword} noValidate className="space-y-4">
        <h2 className="text-lg font-semibold">{t('account.change_password')}</h2>
        {message && <Alert kind={message.kind}>{message.text}</Alert>}
        <TextField label={t('account.current_password')} type="password" autoComplete="current-password" error={pwd.formState.errors.current_password?.message} {...pwd.register('current_password')} />
        <TextField label={t('account.new_password')} help={t('auth.password_help')} type="password" autoComplete="new-password" error={pwd.formState.errors.password?.message} {...pwd.register('password')} />
        <TextField label={t('auth.password_confirmation')} type="password" autoComplete="new-password" error={pwd.formState.errors.password_confirmation?.message} {...pwd.register('password_confirmation')} />
        <Button type="submit" disabled={pwd.formState.isSubmitting}>{t('common.save')}</Button>
      </form>

      <form onSubmit={onDelete} noValidate className="space-y-4 rounded-xl border border-red-200 bg-red-50/50 p-4">
        <h2 className="text-lg font-semibold text-red-800">{t('account.delete_title')}</h2>
        <p className="text-sm text-red-800">{t('account.delete_body')}</p>
        <TextField label={t('account.current_password')} type="password" autoComplete="current-password" error={del.formState.errors.password?.message} {...del.register('password')} />
        <Button type="submit" variant="danger" disabled={del.formState.isSubmitting}>{t('account.delete_confirm')}</Button>
      </form>
    </div>
  )
}
