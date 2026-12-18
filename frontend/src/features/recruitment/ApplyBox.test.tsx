import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import i18n from '../../i18n'
import type { Campaign, Me } from '../../lib/types'
import ApplyBox from './ApplyBox'

const me: Me = {
  id: 1, username: 'testeuse', email: 'compte@example.com', email_verified: true, country_code: 'CI', locale: 'fr',
  bio: null, avatar_url: null, show_country: true, roles: [], can_moderate: false, is_staff: false, permissions: [], created_at: '2026-12-01T00:00:00Z',
}

const campaign = {
  id: 7, title: 'Bêta', short_description: '', status: 'published', accepts_applications: true, platforms: ['android'],
  application: { id: 3, name: 'Budget', icon_url: null, category: { id: 1, slug: 'finance', name: 'Finance' } },
  developer: { username: 'demo_dev' }, capacity: 2, stats: { selected: 0, console_added: 0, started: 0 }, reward: null,
  target_countries: [], apply_deadline: null, published_at: null, instructions: null, version_to_test: null, duration_days: 14,
  target_devices: [], waitlist_enabled: true, testing_email_required: true, platform_details: [], is_mine: false, my_candidacy: null,
} as Campaign

describe('ApplyBox', () => {
  let posted: unknown

  beforeEach(async () => {
    await i18n.changeLanguage('fr')
    posted = undefined
    document.cookie = 'XSRF-TOKEN=jeton'
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
      if (url.includes('/me/devices')) return json({ data: [] })
      if (url.endsWith('/me')) return json({ data: me })
      if (url.includes('/candidacies') && init?.method === 'POST') {
        posted = JSON.parse(String(init.body))
        return json({ data: { id: 1, status: 'pending' } }, 201)
      }
      return json({})
    }))
  })

  afterEach(() => vi.unstubAllGlobals())

  function renderBox(c: Campaign) {
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    qc.setQueryData(['me'], me)
    const router = createMemoryRouter([{ path: '/campaigns/:id', element: <ApplyBox campaign={c} /> }], { initialEntries: ['/campaigns/7'] })
    render(<QueryClientProvider client={qc}><RouterProvider router={router} /></QueryClientProvider>)
  }

  it('envoie l\'e-mail de test pré-rempli seulement après le consentement', async () => {
    const user = userEvent.setup()
    renderBox(campaign)

    await user.click(await screen.findByRole('button', { name: 'Candidater pour tester' }))
    expect(screen.getByLabelText('Adresse e-mail de test')).toHaveValue('compte@example.com')
    const submit = screen.getByRole('button', { name: 'Envoyer ma candidature' })
    expect(submit).toBeDisabled()

    await user.click(screen.getByLabelText(/partagée avec demo_dev/))
    await user.click(submit)

    await vi.waitFor(() => expect(posted).toEqual({ testing_email: 'compte@example.com', consent: true, device_id: null }))
  })

  it("campagne Web à e-mail facultatif : candidature sans adresse ni consentement", async () => {
    const user = userEvent.setup()
    renderBox({ ...campaign, platforms: ['web'], testing_email_required: false })

    await user.click(await screen.findByRole('button', { name: 'Candidater pour tester' }))
    expect(screen.getByLabelText(/Adresse e-mail de test \(facultatif\)/)).toHaveValue('')
    expect(screen.queryByLabelText(/partagée avec demo_dev/)).not.toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: 'Envoyer ma candidature' }))

    await vi.waitFor(() => expect(posted).toEqual({ testing_email: null, consent: false, device_id: null }))
  })

  it('affiche le statut de ma candidature au lieu du formulaire', async () => {
    renderBox({ ...campaign, my_candidacy: { id: 1, status: 'waitlisted' } })
    expect(await screen.findByText("Liste d'attente")).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: 'Candidater pour tester' })).not.toBeInTheDocument()
  })
})
