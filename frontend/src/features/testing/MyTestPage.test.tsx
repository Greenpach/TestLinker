import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import i18n from '../../i18n'
import type { Candidacy } from '../../lib/types'
import MyTestPage from './MyTestPage'

const candidacy: Candidacy = {
  id: 5, status: 'link_sent', queue_position: 1, testing_email: 't@example.com', device: null, reason: null,
  applied_at: '2026-12-01T00:00:00Z', selected_at: '2026-12-02T00:00:00Z', rejected_at: null, withdrawn_at: null,
  console_added_at: '2026-12-03T00:00:00Z', has_test_link: true, link_sent_at: '2026-12-03T00:00:00Z',
  participation: { status: 'not_started', started_at: null, completed_at: null, validated_at: null, disputed_at: null, abandoned_at: null, reason: null, reports_count: 0, clarification: null },
  campaign: { id: 7, title: 'Bêta', status: 'published', platforms: ['android'], application: { name: 'Budget', icon_url: null } },
}

describe('MyTestPage', () => {
  let linkRequests = 0
  let posted: string[] = []

  beforeEach(async () => {
    await i18n.changeLanguage('fr')
    linkRequests = 0
    posted = []
    document.cookie = 'XSRF-TOKEN=jeton'
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
      if (url.endsWith('/test-link')) {
        linkRequests++
        return json({ data: { id: 1, test_url: 'https://play.google.com/apps/testing/x', instructions: 'Rejoignez le groupe', sent_at: '2026-12-03T00:00:00Z', viewed_at: null, superseded_at: null } })
      }
      if (url.includes('/participation/') && init?.method === 'POST') {
        posted.push(url)
        return json({ data: candidacy })
      }
      if (url.endsWith('/me/candidacies/5')) return json({ data: candidacy })
      return json({})
    }))
  })

  afterEach(() => vi.unstubAllGlobals())

  function renderPage() {
    const qc = new QueryClient({ defaultOptions: { queries: { retry: false } } })
    const router = createMemoryRouter([{ path: '/candidacies/:id/test', element: <MyTestPage /> }], { initialEntries: ['/candidacies/5/test'] })
    render(<QueryClientProvider client={qc}><RouterProvider router={router} /></QueryClientProvider>)
  }

  it('avertit avant d’afficher le lien externe, qui s’ouvre sans transmettre la page d’origine', async () => {
    const user = userEvent.setup()
    renderPage()

    expect(await screen.findByText(/site extérieur à TestLinker/)).toBeInTheDocument()
    expect(linkRequests).toBe(0)

    await user.click(screen.getByRole('button', { name: 'Afficher le lien et les instructions' }))
    const link = await screen.findByRole('link', { name: 'https://play.google.com/apps/testing/x' })
    expect(link).toHaveAttribute('rel', 'noopener noreferrer nofollow')
    expect(link).toHaveAttribute('target', '_blank')
    expect(screen.getByText('Rejoignez le groupe')).toBeInTheDocument()
    expect(linkRequests).toBe(1)
  })

  it('déclare le début du test', async () => {
    const user = userEvent.setup()
    renderPage()

    await user.click(await screen.findByRole('button', { name: "J'ai commencé le test" }))
    expect(posted).toEqual([expect.stringContaining('/me/candidacies/5/participation/start')])
  })
})
