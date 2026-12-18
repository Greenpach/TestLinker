import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import i18n from '../../i18n'
import type { RewardRecord } from '../../lib/types'
import RewardBox from './RewardBox'

const reward = (status: RewardRecord['status']): RewardRecord => ({
  status, amount: '2000.00', currency: 'XOF', due_at: null, paid_declared_at: status === 'paid_declared' ? '2026-12-10T00:00:00Z' : null,
  payment_note: status === 'paid_declared' ? 'MM-1234' : null, received_at: null, contested_at: null, cancelled_at: null, reason: null, proofs: [],
})

describe('RewardBox', () => {
  beforeEach(async () => {
    await i18n.changeLanguage('fr')
  })

  it('le développeur déclare le paiement avec une référence facultative', async () => {
    const onDeclarePaid = vi.fn(async () => undefined)
    render(<RewardBox role="developer" reward={reward('due')} onDeclarePaid={onDeclarePaid} />)
    expect(screen.getByText(/jamais automatique/)).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: "J'ai payé ce testeur" }))
    await userEvent.type(screen.getByLabelText(/Référence du paiement/), 'MM-1234')
    await userEvent.click(screen.getByRole('button', { name: "J'ai payé ce testeur" }))
    expect(onDeclarePaid).toHaveBeenCalledWith('MM-1234')
  })

  it('le testeur doit donner un motif pour contester, et ne voit rien à faire tant que ce n’est pas déclaré payé', async () => {
    const onContest = vi.fn(async () => undefined)
    const { rerender } = render(<RewardBox role="tester" reward={reward('due')} onContest={onContest} />)
    expect(screen.queryByRole('button', { name: "Je n'ai rien reçu" })).not.toBeInTheDocument()

    rerender(<RewardBox role="tester" reward={reward('paid_declared')} onContest={onContest} />)
    expect(screen.getByText(/MM-1234/)).toBeInTheDocument()
    await userEvent.click(screen.getByRole('button', { name: "Je n'ai rien reçu" }))
    await userEvent.click(screen.getByRole('button', { name: "Je n'ai rien reçu" }))
    expect(onContest).not.toHaveBeenCalled()
    expect(screen.getByText('Indiquez un motif.', { exact: false })).toBeInTheDocument()
    await userEvent.type(screen.getByRole('textbox'), 'Rien reçu')
    await userEvent.click(screen.getByRole('button', { name: "Je n'ai rien reçu" }))
    expect(onContest).toHaveBeenCalledWith('Rien reçu')
  })
})
