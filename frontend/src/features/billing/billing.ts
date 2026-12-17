import type { Payment, Plan } from '../../lib/types'

/** N'ouvre que des pages web (jamais javascript:, data:…), même si l'adresse vient du serveur. */
export function isSafeCheckoutUrl(url: string): boolean {
  try {
    const { protocol } = new URL(url)
    return protocol === 'https:' || (protocol === 'http:' && import.meta.env.DEV)
  } catch {
    return false
  }
}

/** Économie de l'abonnement annuel par rapport à 12 mois, en pourcentage arrondi (0 si aucune). */
export function yearlySavingPercent(plan: Pick<Plan, 'price_monthly' | 'price_yearly'>): number {
  const twelve = Number(plan.price_monthly) * 12
  const yearly = Number(plan.price_yearly)
  if (!twelve || yearly >= twelve) return 0
  return Math.round(((twelve - yearly) / twelve) * 100)
}

/** Interroger encore le serveur ? Tant que le prestataire n'a pas conclu, et pendant 3 minutes au plus. */
export function shouldKeepPolling(payment: Pick<Payment, 'status'> | undefined, startedAt: number, now = Date.now()): boolean {
  if (payment && payment.status !== 'pending') return false
  return now - startedAt < 3 * 60_000
}
