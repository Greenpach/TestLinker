import type { Participation, ParticipationStatus, Platform } from '../../lib/types'

/** Durée du compteur indicatif Android (§6.5) : Google peut exiger davantage. */
export const ANDROID_TEST_DAYS = 14

const DAY = 24 * 60 * 60 * 1000

export interface AndroidCounter {
  /** Jour en cours, de 1 à 14 (plafonné). */
  day: number
  remaining: number
  done: boolean
  endsOn: Date
}

/**
 * Compteur indicatif de 14 jours à partir du début déclaré. Renvoie null hors Android
 * ou tant que le testeur n'a pas déclaré avoir commencé.
 */
export function androidCounter(platforms: Platform[], startedAt: string | null | undefined, now: Date = new Date()): AndroidCounter | null {
  if (!platforms.includes('android') || !startedAt) return null
  const start = new Date(startedAt)
  if (Number.isNaN(start.getTime())) return null
  const elapsed = Math.max(0, Math.floor((now.getTime() - start.getTime()) / DAY))
  const done = elapsed >= ANDROID_TEST_DAYS
  return {
    day: Math.min(elapsed + 1, ANDROID_TEST_DAYS),
    remaining: Math.max(0, ANDROID_TEST_DAYS - elapsed),
    done,
    endsOn: new Date(start.getTime() + ANDROID_TEST_DAYS * DAY),
  }
}

export type TesterAction = 'start' | 'report' | 'complete'

/** Ce que le testeur peut faire selon l'état de sa participation. Le serveur revérifie tout. */
export function testerActions(status: ParticipationStatus | undefined): TesterAction[] {
  switch (status) {
    case 'not_started':
      return ['start']
    case 'started':
    case 'feedback_submitted':
      return ['report', 'complete']
    case 'completed':
      return ['report']
    default:
      return []
  }
}

/** Le développeur valide ou conteste seulement une participation dont la fin est déclarée. */
export function canReview(participation: Participation | null | undefined): boolean {
  return participation?.status === 'completed'
}
