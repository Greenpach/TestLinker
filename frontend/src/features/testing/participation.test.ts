import { androidCounter, canReview, testerActions } from './participation'

describe('androidCounter', () => {
  const start = '2026-12-01T10:00:00Z'

  it('ne compte que pour Android, après le début déclaré', () => {
    expect(androidCounter(['ios'], start)).toBeNull()
    expect(androidCounter(['android'], null)).toBeNull()
  })

  it('compte les jours depuis le début et s’arrête à 14', () => {
    expect(androidCounter(['android'], start, new Date('2026-12-01T12:00:00Z'))).toMatchObject({ day: 1, remaining: 14, done: false })
    expect(androidCounter(['android', 'web'], start, new Date('2026-12-05T11:00:00Z'))).toMatchObject({ day: 5, remaining: 10, done: false })
    const end = androidCounter(['android'], start, new Date('2026-12-20T11:00:00Z'))
    expect(end).toMatchObject({ day: 14, remaining: 0, done: true })
    expect(end?.endsOn.toISOString()).toBe('2026-12-15T10:00:00.000Z')
  })
})

describe('testerActions', () => {
  it('suit le cycle déclaré par le testeur', () => {
    expect(testerActions('not_started')).toEqual(['start'])
    expect(testerActions('started')).toEqual(['report', 'complete'])
    expect(testerActions('feedback_submitted')).toEqual(['report', 'complete'])
    expect(testerActions('completed')).toEqual(['report'])
    expect(testerActions('validated')).toEqual([])
    expect(testerActions('abandoned')).toEqual([])
    expect(testerActions(undefined)).toEqual([])
  })

  it('seule une fin déclarée peut être validée ou contestée', () => {
    expect(canReview({ status: 'completed' } as never)).toBe(true)
    expect(canReview({ status: 'started' } as never)).toBe(false)
    expect(canReview(null)).toBe(false)
  })
})
