import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import i18n from '../../i18n'
import type { CampaignSummary } from '../../lib/types'
import CatalogPage from './CatalogPage'

const campaign: CampaignSummary = {
  id: 7,
  title: 'Bêta de Budget Facile',
  short_description: 'Testez la nouvelle version.',
  status: 'published',
  accepts_applications: true,
  platforms: ['android'],
  application: { id: 3, name: 'Budget Facile', icon_url: null, category: { id: 1, slug: 'finance', name: 'Finance' } },
  developer: { username: 'demo_dev' },
  capacity: 12,
  stats: { selected: 4, console_added: 3, started: 2 },
  reward: { amount: '5.00', currency: 'EUR', per_tester: true },
  target_countries: [],
  apply_deadline: null,
  published_at: '2026-12-10T10:00:00Z',
}

function respond(url: string) {
  if (url.includes('/categories')) return { data: [{ id: 1, slug: 'finance', name: 'Finance' }] }
  return { data: [campaign], meta: { current_page: 1, last_page: 1, total: 1, per_page: 12 } }
}

describe('CatalogPage', () => {
  let calls: string[]

  beforeEach(async () => {
    await i18n.changeLanguage('fr')
    calls = []
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL) => {
      const url = String(input)
      calls.push(url)
      return new Response(JSON.stringify(respond(url)), { status: 200, headers: { 'Content-Type': 'application/json' } })
    }))
  })

  afterEach(() => vi.unstubAllGlobals())

  function renderAt(path: string) {
    const router = createMemoryRouter([{ path: '/', element: <CatalogPage /> }], { initialEntries: [path] })
    render(
      <QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}>
        <RouterProvider router={router} />
      </QueryClientProvider>,
    )
    return router
  }

  it('affiche des indicateurs séparés et marque ceux qui sont déclaratifs', async () => {
    renderAt('/')
    const card = (await screen.findByText('Bêta de Budget Facile')).closest('article')!
    expect(within(card).getByText('4 / 12')).toBeInTheDocument()
    expect(within(card).getByText('Ajoutés en console')).toBeInTheDocument()
    expect(within(card).getAllByText('(déclaratif)')).toHaveLength(2)
    expect(within(card).getByText(/5,00\s€ par testeur/)).toBeInTheDocument()
  })

  it("transmet les filtres de l'adresse à l'API et revient à la première page", async () => {
    const router = renderAt('/?platform=android&page=2')
    await screen.findByText('Bêta de Budget Facile')
    expect(calls.some((u) => u.includes('/api/v1/campaigns?platform=android&page=2'))).toBe(true)

    await userEvent.type(screen.getByRole('searchbox'), 'budget')
    await userEvent.click(screen.getByRole('button', { name: 'Rechercher' }))
    expect(router.state.location.search).toBe('?platform=android&q=budget')
  })
})
