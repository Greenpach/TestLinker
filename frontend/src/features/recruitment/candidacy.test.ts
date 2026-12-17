import { canWithdraw, candidateActions } from './candidacy'

describe('candidateActions', () => {
  it('propose sélection et refus tant qu\'il reste des places', () => {
    expect(candidateActions('pending', 'published', false)).toEqual(['select', 'reject'])
    expect(candidateActions('waitlisted', 'recruitment_full', false)).toEqual(['select', 'reject'])
  })

  it('ne propose plus la sélection quand la campagne est pleine', () => {
    expect(candidateActions('waitlisted', 'recruitment_full', true)).toEqual(['reject'])
  })

  it('propose l\'annulation pour un sélectionné actif et le retour sur un refus', () => {
    expect(candidateActions('selected', 'published', true)).toEqual(['deselect'])
    expect(candidateActions('rejected', 'published', false)).toEqual(['restore'])
    expect(candidateActions('rejected', 'in_progress', false)).toEqual([])
    expect(candidateActions('withdrawn', 'published', false)).toEqual([])
  })
})

describe('canWithdraw', () => {
  it('autorise le retrait sauf après un refus, un retrait ou la fin de la campagne', () => {
    expect(canWithdraw('selected', 'published')).toBe(true)
    expect(canWithdraw('waitlisted', 'in_progress')).toBe(true)
    expect(canWithdraw('rejected', 'published')).toBe(false)
    expect(canWithdraw('withdrawn', 'published')).toBe(false)
    expect(canWithdraw('pending', 'completed')).toBe(false)
  })
})

describe('après la fin déclarée du test', () => {
  it('ni annulation de sélection ni retrait', () => {
    expect(candidateActions('link_sent', 'published', false, 'started')).toEqual(['deselect'])
    expect(candidateActions('link_sent', 'published', false, 'completed')).toEqual([])
    expect(canWithdraw('link_sent', 'published', 'started')).toBe(true)
    expect(canWithdraw('link_sent', 'published', 'validated')).toBe(false)
  })
})
