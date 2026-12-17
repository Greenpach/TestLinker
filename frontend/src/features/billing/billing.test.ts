import { isSafeCheckoutUrl, shouldKeepPolling, yearlySavingPercent } from './billing'

describe('abonnements', () => {
  it('n’ouvre que des pages de paiement web', () => {
    expect(isSafeCheckoutUrl('https://checkout.cinetpay.com/payment/abc')).toBe(true)
    expect(isSafeCheckoutUrl('javascript:alert(1)')).toBe(false)
    expect(isSafeCheckoutUrl('pas une adresse')).toBe(false)
  })

  it('calcule l’économie de l’offre annuelle', () => {
    expect(yearlySavingPercent({ price_monthly: '3000.00', price_yearly: '30000.00' })).toBe(17)
    expect(yearlySavingPercent({ price_monthly: '0.00', price_yearly: '0.00' })).toBe(0)
  })

  it('arrête d’interroger quand le prestataire a conclu ou après 3 minutes', () => {
    expect(shouldKeepPolling({ status: 'pending' }, 0, 60_000)).toBe(true)
    expect(shouldKeepPolling({ status: 'succeeded' }, 0, 1_000)).toBe(false)
    expect(shouldKeepPolling({ status: 'pending' }, 0, 4 * 60_000)).toBe(false)
  })
})
