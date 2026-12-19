// @vitest-environment node
import { describe, expect, it, vi } from 'vitest'
import { proxyToApi } from './proxy.js'

const env = { API_ORIGIN: 'https://203-0-113-10.sslip.io/', ORIGIN_SECRET: 's3cret' }

function call(request, response = new Response('ok')) {
  const fetchImpl = vi.fn().mockResolvedValue(response)
  return proxyToApi(request, env, fetchImpl).then((res) => ({ res, fetchImpl }))
}

describe('relais Pages Functions vers l’API', () => {
  it('relaie le chemin, la requête, le cookie et ajoute le secret', async () => {
    const request = new Request('https://testlinker.pages.dev/api/v1/campaigns?page=2', {
      headers: { cookie: 'testlinker_session=abc', 'cf-connecting-ip': '41.202.1.2' },
    })
    const { fetchImpl } = await call(request)
    const [url, init] = fetchImpl.mock.calls[0]
    expect(url).toBe('https://203-0-113-10.sslip.io/api/v1/campaigns?page=2')
    expect(init.headers.get('cookie')).toBe('testlinker_session=abc')
    expect(init.headers.get('x-origin-secret')).toBe('s3cret')
    expect(init.headers.get('x-client-ip')).toBe('41.202.1.2')
    expect(init.headers.get('x-forwarded-host')).toBe('testlinker.pages.dev')
    expect(init.redirect).toBe('manual')
    expect(init.body).toBeUndefined()
  })

  it('ignore les en-têtes d’IP et le secret envoyés par le visiteur', async () => {
    const request = new Request('https://testlinker.pages.dev/api/v1/login', {
      method: 'POST',
      body: '{"email":"a@b.c"}',
      headers: { 'x-forwarded-for': '1.1.1.1', 'x-client-ip': '1.1.1.1', 'x-origin-secret': 'faux' },
    })
    const { fetchImpl } = await call(request)
    const init = fetchImpl.mock.calls[0][1]
    expect(init.headers.get('x-forwarded-for')).toBeNull()
    expect(init.headers.get('x-client-ip')).toBeNull()
    expect(init.headers.get('x-origin-secret')).toBe('s3cret')
    expect(init.method).toBe('POST')
    expect(init.body).not.toBeUndefined()
  })

  it('réécrit une redirection vers l’adresse publique', async () => {
    const upstream = new Response(null, { status: 302, headers: { location: 'https://203-0-113-10.sslip.io/login' } })
    const { res } = await call(new Request('https://testlinker.pages.dev/api/v1/x'), upstream)
    expect(res.status).toBe(302)
    expect(res.headers.get('location')).toBe('https://testlinker.pages.dev/login')
  })

  it('répond 503 tant que les variables ne sont pas définies', async () => {
    const res = await proxyToApi(new Request('https://testlinker.pages.dev/api/v1/x'), {}, vi.fn())
    expect(res.status).toBe(503)
  })
})
