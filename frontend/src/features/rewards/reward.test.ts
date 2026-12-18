import type { DisputeSummary, RewardRecord } from '../../lib/types'
import { disputeWonByMe, rewardActions } from './reward'

const reward = (status: RewardRecord['status']): RewardRecord => ({
  status, amount: '2000.00', currency: 'XOF', due_at: null, paid_declared_at: null, payment_note: null,
  received_at: null, contested_at: null, cancelled_at: null, reason: null, proofs: [],
})

const dispute = (over: Partial<DisputeSummary>): DisputeSummary => ({
  id: 1, kind: 'reward', status: 'resolved', outcome: 'in_favor_of_opener', reason: 'x', response: null, resolution: null,
  opened_at: '', responded_at: null, resolved_at: null, opened_by_me: true, can_respond: false, can_withdraw: false, attachments: [], can_attach: false, ...over,
})

describe('rewardActions', () => {
  it('le développeur déclare le paiement seulement quand la récompense est due', () => {
    expect(rewardActions('developer', reward('due'))).toEqual(['declare_paid'])
    expect(rewardActions('developer', reward('announced'))).toEqual([])
    expect(rewardActions('developer', reward('paid_declared'))).toEqual([])
  })

  it('le testeur confirme ou conteste seulement un paiement déclaré', () => {
    expect(rewardActions('tester', reward('paid_declared'))).toEqual(['confirm_received', 'contest'])
    expect(rewardActions('tester', reward('due'))).toEqual([])
    expect(rewardActions('tester', reward('received'))).toEqual([])
    expect(rewardActions('tester', null)).toEqual([])
  })
})

describe('disputeWonByMe', () => {
  it('suit la décision et le retrait', () => {
    expect(disputeWonByMe(dispute({ status: 'open', outcome: null }))).toBeNull()
    expect(disputeWonByMe(dispute({ outcome: 'in_favor_of_opener', opened_by_me: true }))).toBe(true)
    expect(disputeWonByMe(dispute({ outcome: 'in_favor_of_opener', opened_by_me: false }))).toBe(false)
    expect(disputeWonByMe(dispute({ outcome: 'in_favor_of_respondent', opened_by_me: false }))).toBe(true)
    expect(disputeWonByMe(dispute({ status: 'withdrawn', outcome: 'withdrawn', opened_by_me: true }))).toBe(false)
    expect(disputeWonByMe(dispute({ status: 'withdrawn', outcome: 'withdrawn', opened_by_me: false }))).toBe(true)
  })
})
