import { safeRedirect } from './redirect'

describe('safeRedirect', () => {
  it('garde les chemins internes', () => {
    expect(safeRedirect('/account?tab=1')).toBe('/account?tab=1')
  })
  it.each([null, '', 'https://evil.example', '//evil.example', '/\\evil.example', 'javascript:alert(1)'])(
    'refuse %s',
    (value) => {
      expect(safeRedirect(value)).toBe('/')
    },
  )
})
