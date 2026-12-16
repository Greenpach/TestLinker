import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import i18n from '../../i18n'
import { ApiError, ensureCsrf, http } from '../../lib/api'
import type { Me } from '../../lib/types'

export const meKey = ['me'] as const

export function useMe() {
  return useQuery({
    queryKey: meKey,
    queryFn: async (): Promise<Me | null> => {
      try {
        const { data } = await http.get<{ data: Me }>('/me')
        return data
      } catch (e) {
        if (e instanceof ApiError && e.status === 401) return null
        throw e
      }
    },
    staleTime: 60_000,
    retry: false,
  })
}

export interface RegisterInput {
  username: string
  email: string
  password: string
  password_confirmation: string
  country_code: string
  accept_terms: boolean
  accept_privacy: boolean
}

function useSetMe() {
  const qc = useQueryClient()
  return (me: Me | null) => {
    qc.setQueryData(meKey, me)
    if (me?.locale && me.locale !== i18n.resolvedLanguage) void i18n.changeLanguage(me.locale)
  }
}

export function useRegister() {
  const setMe = useSetMe()
  return useMutation({
    mutationFn: (input: RegisterInput) =>
      http.post<{ data: Me }>('/auth/register', { ...input, locale: i18n.resolvedLanguage ?? 'fr' }),
    onSuccess: async ({ data }) => {
      await ensureCsrf(true) // la session est régénérée après inscription
      setMe(data)
    },
  })
}

export function useLogin() {
  const setMe = useSetMe()
  return useMutation({
    mutationFn: (input: { email: string; password: string; remember: boolean }) =>
      http.post<{ data: Me }>('/auth/login', input),
    onSuccess: async ({ data }) => {
      await ensureCsrf(true)
      setMe(data)
    },
  })
}

export function useLogout() {
  const qc = useQueryClient()
  return useMutation({
    mutationFn: () => http.post('/auth/logout'),
    onSettled: async () => {
      qc.clear()
      qc.setQueryData(meKey, null)
      await ensureCsrf(true)
    },
  })
}
