/** Formatage dépendant de la langue (dates, montants). */
export function formatDate(value: string | null | undefined, locale: string): string {
  if (!value) return ''
  const date = /^\d{4}-\d{2}-\d{2}$/.test(value) ? new Date(`${value}T00:00:00`) : new Date(value)
  return new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(date)
}

export function formatMoney(amount: string | number, currency: string, locale: string): string {
  const value = typeof amount === 'string' ? Number(amount) : amount
  return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(value)
}
