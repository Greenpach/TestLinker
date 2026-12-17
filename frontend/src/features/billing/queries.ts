import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { http } from '../../lib/api'
import type { BillingPeriod, MySubscription, Payment, Plan } from '../../lib/types'
import { shouldKeepPolling } from './billing'

export const mySubscriptionKey = ['me', 'subscription'] as const

export function usePlans() {
  return useQuery({
    queryKey: ['plans'],
    queryFn: async () => (await http.get<{ data: Plan[] }>('/plans')).data,
    staleTime: 5 * 60_000,
  })
}

export function useMySubscription(enabled = true) {
  return useQuery({
    queryKey: mySubscriptionKey,
    queryFn: async () => (await http.get<{ data: MySubscription }>('/me/subscription')).data,
    enabled,
  })
}

/** Prépare le paiement ; la PWA ouvre ensuite la page du prestataire. */
export function useCheckout() {
  return useMutation({
    mutationFn: async ({ plan, period }: { plan: string; period: BillingPeriod }) =>
      (await http.post<{ data: { payment: Payment; checkout_url: string } }>('/me/subscription/checkout', { plan, period })).data,
  })
}

/** Retour du prestataire : le serveur redemande le statut ; on réinterroge tant qu'il est en attente. */
export function usePaymentStatus(reference: string | null, startedAt: number) {
  const qc = useQueryClient()
  return useQuery({
    queryKey: ['payment', reference],
    queryFn: async () => {
      const payment = (await http.get<{ data: Payment }>(`/me/payments/${reference}`)).data
      if (payment.status !== 'pending') await qc.invalidateQueries({ queryKey: mySubscriptionKey })
      return payment
    },
    enabled: !!reference,
    retry: false,
    refetchInterval: (query) => (shouldKeepPolling(query.state.data, startedAt) ? 4000 : false),
  })
}
