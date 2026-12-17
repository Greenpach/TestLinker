import type { DisputeSummary, RewardRecord } from '../../lib/types'

export type RewardRole = 'tester' | 'developer'
export type RewardAction = 'declare_paid' | 'confirm_received' | 'contest'

/**
 * Ce que chaque partie peut déclarer sur une récompense. « Payé » n'est jamais automatique :
 * le développeur le déclare, le testeur confirme ou conteste. Le serveur revérifie tout.
 */
export function rewardActions(role: RewardRole, reward: RewardRecord | null | undefined): RewardAction[] {
  if (!reward) return []
  if (role === 'developer') return reward.status === 'due' ? ['declare_paid'] : []
  return reward.status === 'paid_declared' ? ['confirm_received', 'contest'] : []
}

/** Le litige concerne-t-il l'utilisateur comme gagnant ? null tant qu'il n'est pas clos. */
export function disputeWonByMe(dispute: DisputeSummary): boolean | null {
  if (dispute.status === 'open' || !dispute.outcome) return null
  if (dispute.outcome === 'withdrawn') return !dispute.opened_by_me
  return dispute.opened_by_me === (dispute.outcome === 'in_favor_of_opener')
}
