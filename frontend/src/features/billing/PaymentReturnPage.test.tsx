import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import i18n from '../../i18n'
import PaymentReturnPage from './PaymentReturnPage'

function renderAt(url: string) {
  const client = new QueryClient({ defaultOptions: { queries: { retry: false } } })
  return render(
    <QueryClientProvider client={client}>
      <MemoryRouter initialEntries={[url]}><PaymentReturnPage /></MemoryRouter>
    </QueryClientProvider>,
  )
}

const payment = (status: string) => ({
  data: { reference: 'TL01ABC', plan: 'premium', plan_name: 'Premium', period: 'monthly', amount: '3000.00', currency: 'XOF', status, provider: 'fake', failure_reason: null, confirmed_at: null, created_at: '2026-12-17T00:00:00Z' },
})

describe('PaymentReturnPage', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('fr')
  })
  afterEach(() => vi.unstubAllGlobals())

  it('affiche l’abonnement actif seulement quand le serveur confirme le paiement', async () => {
    const fetchMock = vi.fn(async () => new Response(JSON.stringify(payment('succeeded')), { status: 200 }))
    vi.stubGlobal('fetch', fetchMock)
    renderAt('/billing/return?reference=TL01ABC')
    expect(await screen.findByText(/Premium est actif/)).toBeInTheDocument()
    expect(fetchMock).toHaveBeenCalledWith('/api/v1/me/payments/TL01ABC', expect.anything())
  })

  it('reste en attente tant que le prestataire n’a pas conclu', async () => {
    vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(payment('pending')), { status: 200 })))
    renderAt('/billing/return?reference=TL01ABC')
    expect(await screen.findByText(/validez le paiement sur votre téléphone/)).toBeInTheDocument()
    expect(screen.queryByText(/est actif/)).not.toBeInTheDocument()
  })

  it('signale un paiement non abouti', async () => {
    vi.stubGlobal('fetch', vi.fn(async () => new Response(JSON.stringify(payment('failed')), { status: 200 })))
    renderAt('/billing/return?reference=TL01ABC')
    expect(await screen.findByText(/n'a pas confirmé/)).toBeInTheDocument()
  })
})
