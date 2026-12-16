import type { FieldValues, Path, UseFormSetError } from 'react-hook-form'
import { ApiError } from './api'

/** Reporte les erreurs de validation Laravel (422) sur les champs du formulaire. Renvoie un message global sinon. */
export function applyServerErrors<T extends FieldValues>(
  error: unknown,
  setError: UseFormSetError<T>,
  t: (key: string) => string,
): string | null {
  if (error instanceof ApiError) {
    if (error.status === 422 && Object.keys(error.errors).length > 0) {
      for (const [field, messages] of Object.entries(error.errors)) {
        setError(field as Path<T>, { type: 'server', message: messages[0] })
      }
      return null
    }
    if (error.status === 0) return t('errors.network')
    if (error.status === 429) return t('errors.too_many_requests')
    if (error.message && error.message !== 'error') return error.message
  }
  return t('errors.generic')
}
