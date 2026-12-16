import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useMemo, useState } from 'react'
import { useForm } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Alert, Button, Checkbox, SelectField, TextArea, TextField } from '../../components/ui'
import { http } from '../../lib/api'
import { countryOptions } from '../../lib/countries'
import { applyServerErrors } from '../../lib/forms'
import type { Me } from '../../lib/types'
import { meKey } from '../auth/useAuth'

interface Values {
  username: string
  bio: string
  country_code: string
  show_country: boolean
  locale: 'fr' | 'en'
}

export default function ProfileForm({ me }: { me: Me }) {
  const { t, i18n } = useTranslation()
  const qc = useQueryClient()
  const [message, setMessage] = useState<{ kind: 'success' | 'error'; text: string } | null>(null)
  const countries = useMemo(() => countryOptions(i18n.resolvedLanguage ?? 'fr'), [i18n.resolvedLanguage])
  const { register, handleSubmit, setError, formState } = useForm<Values>({
    defaultValues: {
      username: me.username,
      bio: me.bio ?? '',
      country_code: me.country_code,
      show_country: me.show_country,
      locale: me.locale,
    },
  })
  const save = useMutation({ mutationFn: (v: Values) => http.put<{ data: Me }>('/me/profile', v) })

  const onSubmit = handleSubmit(async (values) => {
    setMessage(null)
    try {
      const { data } = await save.mutateAsync(values)
      qc.setQueryData(meKey, data)
      if (data.locale !== i18n.resolvedLanguage) await i18n.changeLanguage(data.locale)
      setMessage({ kind: 'success', text: t('common.saved') })
    } catch (e) {
      const text = applyServerErrors(e, setError, t)
      if (text) setMessage({ kind: 'error', text })
    }
  })

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-4">
      {message && <Alert kind={message.kind}>{message.text}</Alert>}
      <TextField label={t('auth.username')} help={t('auth.username_help')} error={formState.errors.username?.message} {...register('username')} />
      <TextField label={t('account.email_private')} value={me.email} readOnly disabled />
      <TextArea label={`${t('account.bio')} (${t('common.optional')})`} maxLength={1000} error={formState.errors.bio?.message} {...register('bio')} />
      <SelectField label={t('auth.country')} error={formState.errors.country_code?.message} {...register('country_code')}>
        {countries.map((c) => (
          <option key={c.code} value={c.code}>{c.name}</option>
        ))}
      </SelectField>
      <Checkbox label={t('account.show_country')} {...register('show_country')} />
      <SelectField label={t('account.language')} {...register('locale')}>
        <option value="fr">Français</option>
        <option value="en">English</option>
      </SelectField>
      <Button type="submit" disabled={formState.isSubmitting}>{t('common.save')}</Button>
    </form>
  )
}
