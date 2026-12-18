import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { createMemoryRouter, RouterProvider } from 'react-router'
import i18n from '../../i18n'
import RegisterPage from './RegisterPage'

function renderPage() {
  const router = createMemoryRouter([{ path: '/', element: <RegisterPage /> }])
  render(
    <QueryClientProvider client={new QueryClient()}>
      <RouterProvider router={router} />
    </QueryClientProvider>,
  )
}

describe('RegisterPage', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('fr')
  })

  it('affiche les champs exigés par le cahier des charges', () => {
    renderPage()
    for (const label of ['Pseudonyme', 'Adresse e-mail', 'Mot de passe', 'Confirmer le mot de passe', 'Pays']) {
      expect(screen.getByLabelText(label)).toBeInTheDocument()
    }
    expect(screen.getByLabelText(/J'accepte les conditions d'utilisation/)).toBeInTheDocument()
    expect(screen.getByLabelText(/J'accepte la politique de confidentialité/)).toBeInTheDocument()
    // Les textes sont lisibles avant d'accepter (§17.4).
    expect(screen.getAllByRole('link', { name: 'lire' }).map((a) => a.getAttribute('href'))).toEqual(['/terms', '/privacy'])
  })

  it("n'envoie rien au serveur si le formulaire est invalide", async () => {
    const fetchSpy = vi.spyOn(globalThis, 'fetch')
    renderPage()
    await userEvent.click(screen.getByRole('button', { name: 'Créer mon compte' }))
    expect(await screen.findAllByText('Ce champ est obligatoire.')).not.toHaveLength(0)
    expect(fetchSpy).not.toHaveBeenCalled()
  })

  it('est traduit en anglais', async () => {
    await i18n.changeLanguage('en')
    renderPage()
    expect(screen.getByLabelText('Username')).toBeInTheDocument()
  })
})
