import en from './locales/en.json'
import fr from './locales/fr.json'

function keys(obj: object, prefix = ''): string[] {
  return Object.entries(obj).flatMap(([k, v]) => (typeof v === 'object' ? keys(v, `${prefix}${k}.`) : [`${prefix}${k}`]))
}

it('le français et l’anglais ont exactement les mêmes clés', () => {
  expect(keys(en).sort()).toEqual(keys(fr).sort())
})
