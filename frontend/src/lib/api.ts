// Client HTTP minimal pour l'API Laravel (Sanctum en mode SPA : cookie de session + jeton CSRF).
// Aucun jeton n'est stocké dans le navigateur : la session vit dans un cookie HttpOnly.

const API_BASE = import.meta.env.VITE_API_URL ?? ''

export class ApiError extends Error {
  status: number
  errors: Record<string, string[]>
  code?: string

  constructor(status: number, message: string, errors: Record<string, string[]> = {}, code?: string) {
    super(message)
    this.status = status
    this.errors = errors
    this.code = code
  }
}

function readCookie(name: string): string | null {
  const match = document.cookie.split('; ').find((row) => row.startsWith(`${name}=`))
  return match ? decodeURIComponent(match.split('=')[1]) : null
}

let csrfReady: Promise<void> | null = null

export function ensureCsrf(force = false): Promise<void> {
  if (force || !csrfReady || !readCookie('XSRF-TOKEN')) {
    csrfReady = fetch(`${API_BASE}/sanctum/csrf-cookie`, { credentials: 'include' }).then(() => undefined)
  }
  return csrfReady
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

export async function api<T = unknown>(method: Method, path: string, body?: unknown): Promise<T> {
  const isForm = body instanceof FormData
  if (method !== 'GET') await ensureCsrf()

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'Accept-Language': document.documentElement.lang || 'fr',
  }
  if (body !== undefined && !isForm) headers['Content-Type'] = 'application/json'
  const xsrf = readCookie('XSRF-TOKEN')
  if (xsrf) headers['X-XSRF-TOKEN'] = xsrf

  let response: Response
  try {
    response = await fetch(`${API_BASE}/api/v1${path}`, {
      method,
      headers,
      credentials: 'include',
      body: body === undefined ? undefined : isForm ? body : JSON.stringify(body),
    })
  } catch {
    throw new ApiError(0, 'network')
  }

  if (response.status === 204) return undefined as T

  const data = await response.json().catch(() => ({}))
  if (!response.ok) {
    if (response.status === 419) csrfReady = null
    throw new ApiError(response.status, data.message ?? 'error', data.errors ?? {}, data.code)
  }
  return data as T
}

/** Télécharge un fichier protégé (pièce jointe) avec la session, puis le propose à l'enregistrement. */
export async function downloadFile(path: string, filename: string): Promise<void> {
  const headers: Record<string, string> = { 'X-Requested-With': 'XMLHttpRequest' }
  let response: Response
  try {
    response = await fetch(`${API_BASE}/api/v1${path}`, { headers, credentials: 'include' })
  } catch {
    throw new ApiError(0, 'network')
  }
  if (!response.ok) throw new ApiError(response.status, 'error')
  const url = URL.createObjectURL(await response.blob())
  const link = document.createElement('a')
  link.href = url
  link.download = filename
  link.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

export const http = {
  get: <T>(path: string) => api<T>('GET', path),
  post: <T>(path: string, body?: unknown) => api<T>('POST', path, body ?? {}),
  put: <T>(path: string, body?: unknown) => api<T>('PUT', path, body ?? {}),
  patch: <T>(path: string, body?: unknown) => api<T>('PATCH', path, body ?? {}),
  delete: <T>(path: string, body?: unknown) => api<T>('DELETE', path, body),
  upload: <T>(path: string, form: FormData) => api<T>('POST', path, form),
}
