import type { CampaignStatus, CandidateStatus, ParticipationStatus } from '../../lib/types'

export type CandidateAction = 'select' | 'reject' | 'deselect' | 'restore'

/** Statuts « sélectionné actif » : ils occupent une place (§6.1). */
export const ACTIVE_STATUSES: CandidateStatus[] = ['selected', 'console_added', 'link_sent']

/** Ces actions exigent un motif, transmis au candidat (décisions Q2 et Q3). */
export const REASON_REQUIRED: CandidateAction[] = ['deselect', 'restore']

const RECRUITING: CampaignStatus[] = ['published', 'recruitment_full']

/**
 * Actions proposées au développeur pour un candidat. Le serveur revérifie tout :
 * cette liste ne sert qu'à n'afficher que des boutons utiles.
 */
/** Après la fin déclarée du test, le développeur valide ou conteste : il ne peut plus annuler la sélection. */
const FINISHED: ParticipationStatus[] = ['completed', 'validated', 'disputed']

export function candidateActions(status: CandidateStatus, campaignStatus: CampaignStatus, full: boolean, participation?: ParticipationStatus): CandidateAction[] {
  const recruiting = RECRUITING.includes(campaignStatus)
  if (status === 'pending' || status === 'waitlisted') {
    return recruiting && !full ? ['select', 'reject'] : ['reject']
  }
  if (ACTIVE_STATUSES.includes(status)) return participation && FINISHED.includes(participation) ? [] : ['deselect']
  if (status === 'rejected' && recruiting) return ['restore']
  return []
}

/** Le candidat peut se retirer tant que la campagne n'est pas terminée et qu'il n'a pas déclaré la fin de son test. */
export function canWithdraw(status: CandidateStatus, campaignStatus: CampaignStatus, participation?: ParticipationStatus): boolean {
  return status !== 'rejected' && status !== 'withdrawn' && campaignStatus !== 'completed' && campaignStatus !== 'archived'
    && !(participation && FINISHED.includes(participation))
}
