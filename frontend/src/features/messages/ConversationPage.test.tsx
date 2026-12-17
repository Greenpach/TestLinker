import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import i18n from '../../i18n'
import type { ChatMessage, Conversation } from '../../lib/types'
import ConversationPage from './ConversationPage'

const conversation = (blocked = false): Conversation => ({
  id: 3, my_role: 'tester', candidate_id: 9, candidate_status: 'pending', campaign: { id: 7, title: 'Bêta Budget' },
  other: { username: 'devone', avatar_url: null }, blocked, last_message: null, unread_count: 0, last_message_at: null,
})

describe('ConversationPage', () => {
  let sent: unknown[] = []
  let messages: ChatMessage[] = []
  let blocked = false

  beforeEach(async () => {
    await i18n.changeLanguage('fr')
    sent = []
    blocked = false
    messages = [{ id: 1, body: '<img src=x onerror=alert(1)>Bonjour', mine: false, sent_at: '2026-12-17T10:00:00Z' }]
    document.cookie = 'XSRF-TOKEN=jeton'
    vi.stubGlobal('fetch', vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      const json = (body: unknown, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } })
      if (url.endsWith('/conversations/3/messages') && init?.method === 'POST') {
        const body = JSON.parse(String(init.body))
        sent.push(body)
        const m = { id: 2, body: body.body, mine: true, sent_at: '2026-12-17T10:01:00Z' }
        messages = [...messages, m]
        return json({ data: m }, 201)
      }
      if (url.endsWith('/conversations/3')) return json({ data: conversation(blocked), messages, meta: { has_more: false } })
      if (url.endsWith('/me/blocks')) return json({ data: [] })
      return json({ data: { count: 0 } })
    }))
  })

  const renderPage = () => {
    const router = createMemoryRouter([{ path: '/messages/:id', element: <ConversationPage /> }], { initialEntries: ['/messages/3'] })
    render(<QueryClientProvider client={new QueryClient({ defaultOptions: { queries: { retry: false } } })}><RouterProvider router={router} /></QueryClientProvider>)
  }

  it('affiche les messages comme du texte brut et envoie un message', async () => {
    renderPage()
    expect(await screen.findByText('<img src=x onerror=alert(1)>Bonjour')).toBeInTheDocument()
    expect(document.querySelector('img')).toBeNull()

    await userEvent.type(screen.getByLabelText('Votre message'), 'Un Pixel 8')
    await userEvent.click(screen.getByRole('button', { name: 'Envoyer' }))
    expect(sent).toEqual([{ body: 'Un Pixel 8' }])
    expect(await screen.findByText('Un Pixel 8')).toBeInTheDocument()
  })

  it('n’affiche pas de formulaire quand l’échange est bloqué', async () => {
    blocked = true
    renderPage()
    expect(await screen.findByText(/ce membre vous a bloqué/)).toBeInTheDocument()
    expect(screen.queryByLabelText('Votre message')).not.toBeInTheDocument()
  })
})
