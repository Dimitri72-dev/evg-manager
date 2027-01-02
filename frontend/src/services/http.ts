const API_PREFIX = '/api/v1'

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'

/** Erreur renvoyee par l'API, ou panne reseau (status 0). */
export class ApiError extends Error {
  /**
   * @param status code HTTP, ou 0 si le serveur est injoignable
   * @param message message destine aux journaux ou a l'utilisateur
   * @param errors erreurs de validation, par champ
   */
  constructor(
    readonly status: number,
    message: string,
    readonly errors: Record<string, string[]> = {},
  ) {
    super(message)
    this.name = 'ApiError'
  }
}

let onUnauthorized: () => void = () => {}

/** Definit la reaction a une session expiree (reponse 401). */
export function setUnauthorizedHandler(handler: () => void): void {
  onUnauthorized = handler
}

/** Lit le jeton CSRF depose par Laravel dans un cookie. */
function readCsrfToken(): string | null {
  const match = /(?:^|;\s*)XSRF-TOKEN=([^;]*)/.exec(document.cookie)
  return match?.[1] ? decodeURIComponent(match[1]) : null
}

/** Appelle fetch en convertissant une panne reseau en ApiError. */
async function safeFetch(url: string, init: RequestInit): Promise<Response> {
  try {
    return await fetch(url, { credentials: 'same-origin', ...init })
  } catch {
    throw new ApiError(0, 'Serveur injoignable')
  }
}

/** Envoie la requete, avec le jeton CSRF si elle modifie des donnees. */
async function send(method: Method, path: string, body: unknown, renewCsrf = false): Promise<Response> {
  const headers: Record<string, string> = { Accept: 'application/json' }

  if (method !== 'GET') {
    if (renewCsrf || readCsrfToken() === null) {
      await safeFetch('/sanctum/csrf-cookie', { headers })
    }
    headers['X-XSRF-TOKEN'] = readCsrfToken() ?? ''
  }

  const init: RequestInit = { method, headers }
  if (body instanceof FormData) {
    init.body = body
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json'
    init.body = JSON.stringify(body)
  }

  return safeFetch(API_PREFIX + path, init)
}

/** Execute une requete et renvoie le JSON decode, ou rejette une ApiError. */
async function request<T>(method: Method, path: string, body?: unknown): Promise<T> {
  let response = await send(method, path, body)

  // 419 : jeton CSRF expire, une seule nouvelle tentative.
  if (response.status === 419) {
    response = await send(method, path, body, true)
  }

  const payload: unknown = response.status === 204 ? undefined : await response.json().catch(() => undefined)

  // Un lien prive refuse ne concerne pas la session de l'utilisateur connecte.
  if (response.status === 401 && !path.startsWith('/guest/')) {
    onUnauthorized()
  }

  if (!response.ok) {
    const error = (payload ?? {}) as { message?: string; errors?: Record<string, string[]> }
    throw new ApiError(response.status, error.message ?? `Erreur HTTP ${response.status}`, error.errors)
  }

  return payload as T
}

/** Adresse complete d'un fichier a telecharger par un lien ordinaire. */
export const downloadUrl = (path: string): string => API_PREFIX + path

/** Client HTTP unique de l'application ; les chemins sont relatifs a /api/v1. */
export const http = {
  get: <T>(path: string) => request<T>('GET', path),
  post: <T>(path: string, body?: unknown) => request<T>('POST', path, body),
  put: <T>(path: string, body?: unknown) => request<T>('PUT', path, body),
  patch: <T>(path: string, body?: unknown) => request<T>('PATCH', path, body),
  delete: <T>(path: string, body?: unknown) => request<T>('DELETE', path, body),
}
