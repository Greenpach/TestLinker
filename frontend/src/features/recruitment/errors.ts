import type { TFunction } from 'i18next'
import { ApiError } from '../../lib/api'

/** Premier message d'erreur renvoyé par l'API, ou un message générique. */
export function apiErrorMessage(e: unknown, t: TFunction): string {
  if (e instanceof ApiError) {
    if (e.code === 'capacity_reached') return t('recruitment.capacity_reached')
    const first = Object.values(e.errors)[0]?.[0]
    if (first) return first
    if (e.status === 0) return t('errors.network')
    if (e.status === 404) return t('errors.not_found')
    if (e.message && e.message !== 'error') return e.message
  }
  return t('errors.generic')
}
