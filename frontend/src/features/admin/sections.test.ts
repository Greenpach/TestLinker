import { visibleSections } from './sections'

describe('visibleSections', () => {
  it('le modérateur ne voit que ses rubriques', () => {
    const keys = visibleSections(['campaigns.moderate', 'reports.handle', 'users.view', 'disputes.handle']).map((s) => s.key)
    expect(keys).toEqual(['dashboard', 'reports', 'moderation', 'members'])
  })

  it('l’administrateur voit tout', () => {
    const all = ['campaigns.moderate', 'reports.handle', 'users.view', 'users.suspend', 'disputes.handle', 'roles.manage', 'plans.manage', 'audit.view']
    expect(visibleSections(all)).toHaveLength(7)
  })
})
