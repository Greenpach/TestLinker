// Cloudflare Pages Functions : relais de la PWA vers l'API Laravel (mise en ligne sans nom de domaine).
//
// La PWA est servie sur https://<projet>.pages.dev. Les appels /api/*, /sanctum/* et /storage/*
// sont relayés ici vers le serveur de l'API. Le navigateur ne voit qu'une seule adresse : les
// cookies de session Sanctum restent « first-party », sans réglage CORS ni cookie partagé.
//
// Variables à définir dans Cloudflare Pages (Paramètres > Variables et secrets) :
//   API_ORIGIN     adresse du serveur de l'API, ex. https://203-0-113-10.sslip.io
//   ORIGIN_SECRET  secret partagé avec Nginx (en-tête X-Origin-Secret), type « Secret »

/** En-têtes qu'un visiteur ne doit jamais pouvoir transmettre lui-même à l'API. */
const STRIPPED = [
  'host',
  'x-forwarded-for',
  'x-forwarded-host',
  'x-forwarded-proto',
  'x-forwarded-port',
  'x-real-ip',
  'x-client-ip',
  'x-origin-secret',
]

export async function proxyToApi(request, env, fetchImpl = fetch) {
  const origin = (env.API_ORIGIN || '').replace(/\/+$/, '')
  if (!origin || !env.ORIGIN_SECRET) {
    return Response.json({ message: 'API non configurée (API_ORIGIN, ORIGIN_SECRET).' }, { status: 503 })
  }

  const incoming = new URL(request.url)
  const target = new URL(incoming.pathname + incoming.search, origin)

  const headers = new Headers(request.headers)
  for (const name of STRIPPED) headers.delete(name)
  const clientIp = request.headers.get('cf-connecting-ip')
  if (clientIp) headers.set('X-Client-IP', clientIp)
  headers.set('X-Forwarded-Host', incoming.host)
  headers.set('X-Origin-Secret', env.ORIGIN_SECRET)

  const hasBody = !['GET', 'HEAD'].includes(request.method)
  const response = await fetchImpl(target.toString(), {
    method: request.method,
    headers,
    body: hasBody ? request.body : undefined,
    redirect: 'manual',
  })

  // Une redirection vers le serveur d'origine est réécrite vers l'adresse publique.
  const location = response.headers.get('location')
  if (location && location.startsWith(origin)) {
    const rewritten = new Response(response.body, response)
    rewritten.headers.set('location', incoming.origin + location.slice(origin.length))
    return rewritten
  }
  return response
}

export const onRequest = (context) => proxyToApi(context.request, context.env)
