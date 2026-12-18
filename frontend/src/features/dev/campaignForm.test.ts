import { describe, expect, it } from 'vitest'
import { errorField, toFormValues, toPayload } from './campaignForm'

describe('formulaire de campagne', () => {
  it('construit les plateformes activées et vide la récompense désactivée', () => {
    const values = toFormValues(undefined, 3)
    values.title = 'Test'
    values.android.enabled = true
    values.web = { enabled: true, browsers: ['chrome'], operating_systems: [], demo_credentials: ' demo / secret ', testing_email_optional: true }
    values.target_devices = 'Pixel 8\n\n  Android 14  '
    values.reward_amount = '10'
    const { input, order } = toPayload(values, true)
    expect(order).toEqual(['android', 'web'])
    expect(input.application_id).toBe(3)
    expect(input.platforms[1]).toEqual({ platform: 'web', options: { browsers: ['chrome'], operating_systems: [], testing_email_optional: false }, demo_credentials: 'demo / secret' })
    expect(input.target_devices).toEqual(['Pixel 8', 'Android 14'])
    expect(input.reward_amount).toBeNull()
  })

  it("n'envoie pas l'application lors d'une modification", () => {
    expect(toPayload(toFormValues(undefined, 3), false).input).not.toHaveProperty('application_id')
  })

  it('relie les erreurs de plateformes au bon champ', () => {
    const order = ['android', 'ios'] as const
    expect(errorField('platforms.1.options.invite_mode', [...order])).toBe('ios.invite_mode')
    expect(errorField('platforms.0.platform', [...order])).toBe('android.enabled')
    expect(errorField('target_countries.2', [...order])).toBe('target_countries')
    expect(errorField('title', [...order])).toBe('title')
  })
})
