// Test de charge k6 (lot 8) : visiteurs qui parcourent le catalogue, et membres connectés.
// Lancer depuis votre PC ou une autre machine, JAMAIS depuis le serveur testé :
//   k6 run -e BASE_URL=https://api.exemple.com loadtest/catalogue.js
//   k6 run -e BASE_URL=https://api.exemple.com -e PROFILE=pic loadtest/catalogue.js
// Comptes membres (facultatif) : -e MEMBER_EMAIL=... -e MEMBER_PASSWORD=...  (un compte de test, jamais un vrai).
// Voir docs/tests-de-charge.md pour les objectifs et l'interprétation.
import http from 'k6/http'
import { check, group, sleep } from 'k6'

const BASE = (__ENV.BASE_URL || 'http://localhost:8000').replace(/\/$/, '')
const ORIGIN = __ENV.ORIGIN || BASE.replace('://api.', '://app.')

const PROFILES = {
  // Charge habituelle : 50 visiteurs simultanés pendant 5 minutes.
  normal: [
    { duration: '1m', target: 50 },
    { duration: '5m', target: 50 },
    { duration: '30s', target: 0 },
  ],
  // Pic (campagne très partagée) : montée à 200 visiteurs.
  pic: [
    { duration: '1m', target: 50 },
    { duration: '2m', target: 200 },
    { duration: '3m', target: 200 },
    { duration: '1m', target: 0 },
  ],
  // Vérification rapide après une mise à jour.
  fumee: [{ duration: '30s', target: 5 }],
}

export const options = {
  scenarios: {
    visiteurs: { executor: 'ramping-vus', stages: PROFILES[__ENV.PROFILE || 'normal'], exec: 'visiteur' },
    ...(__ENV.MEMBER_EMAIL
      ? { membres: { executor: 'constant-vus', vus: 5, duration: '5m', exec: 'membre', startTime: '30s' } }
      : {}),
  },
  // Objectifs (docs/tests-de-charge.md) : le test échoue s'ils ne sont pas tenus.
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{type:catalogue}': ['p(95)<800'],
    'http_req_duration{type:fiche}': ['p(95)<600'],
    'http_req_duration{type:membre}': ['p(95)<1000'],
  },
}

const headers = { Accept: 'application/json', 'Accept-Language': 'fr' }
const RECHERCHES = ['', 'jeu', 'banque', 'android', 'ios', 'web']

export function visiteur() {
  group('catalogue', () => {
    const q = RECHERCHES[Math.floor(Math.random() * RECHERCHES.length)]
    const page = 1 + Math.floor(Math.random() * 3)
    const res = http.get(`${BASE}/api/v1/campaigns?page=${page}&q=${q}`, { headers, tags: { type: 'catalogue' } })
    check(res, { 'catalogue 200': (r) => r.status === 200 })
    sleep(1 + Math.random() * 2)

    const ids = res.status === 200 ? (res.json('data') || []).map((c) => c.id) : []
    if (ids.length) {
      const id = ids[Math.floor(Math.random() * ids.length)]
      const fiche = http.get(`${BASE}/api/v1/campaigns/${id}`, { headers, tags: { type: 'fiche' } })
      check(fiche, { 'fiche 200': (r) => r.status === 200 })
    }
    http.get(`${BASE}/api/v1/categories`, { headers, tags: { type: 'catalogue' } })
  })
  sleep(2 + Math.random() * 3)
}

// Chaque membre simulé se connecte une seule fois (la connexion est limitée à 5 essais par minute).
let auth = null

export function membre() {
  if (!auth) {
    // Sanctum en mode SPA : cookie CSRF puis connexion, comme la PWA.
    const jar = http.cookieJar()
    http.get(`${BASE}/sanctum/csrf-cookie`, { headers: { ...headers, Origin: ORIGIN, Referer: `${ORIGIN}/` } })
    const xsrf = decodeURIComponent((jar.cookiesForURL(BASE)['XSRF-TOKEN'] || [''])[0])
    const h = { ...headers, Origin: ORIGIN, Referer: `${ORIGIN}/`, 'X-XSRF-TOKEN': xsrf, 'Content-Type': 'application/json' }
    const login = http.post(`${BASE}/api/v1/auth/login`, JSON.stringify({ email: __ENV.MEMBER_EMAIL, password: __ENV.MEMBER_PASSWORD }), { headers: h, tags: { type: 'membre' } })
    if (!check(login, { 'connexion 200': (r) => r.status === 200 })) {
      sleep(15)
      return
    }
    auth = h
  }

  for (const path of ['/api/v1/me', '/api/v1/me/candidacies', '/api/v1/notifications', '/api/v1/me/conversations/unread-count']) {
    const res = http.get(`${BASE}${path}`, { headers: auth, tags: { type: 'membre' } })
    check(res, { [`${path} 200`]: (r) => r.status === 200 })
  }
  sleep(3 + Math.random() * 3)
}
