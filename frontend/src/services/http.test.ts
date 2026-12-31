import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ApiError, http, setUnauthorizedHandler } from './http'

/** Remplace fetch par une suite de reponses predefinies. */
function mockFetch(...responses: Response[]) {
  const mock = vi.fn<typeof fetch>()
  responses.forEach((response) => mock.mockResolvedValueOnce(response))
  vi.stubGlobal('fetch', mock)
  return mock
}

/** Construit une reponse JSON. */
function json(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), { status })
}

describe('http', () => {
  beforeEach(() => {
    document.cookie = 'XSRF-TOKEN=abc%3D; path=/'
  })

  it('prefixe les chemins et decode le JSON', async () => {
    const mock = mockFetch(json({ data: 1 }))

    await expect(http.get('/health')).resolves.toEqual({ data: 1 })
    expect(mock.mock.calls[0]?.[0]).toBe('/api/v1/health')
  })

  it('joint le jeton CSRF aux requetes modifiantes', async () => {
    const mock = mockFetch(new Response(null, { status: 204 }))

    await http.post('/events', { name: 'EVG' })

    expect(mock).toHaveBeenCalledOnce()
    expect(mock.mock.calls[0]?.[1]).toMatchObject({
      method: 'POST',
      body: '{"name":"EVG"}',
      headers: { 'X-XSRF-TOKEN': 'abc=' },
    })
  })

  it('demande un cookie CSRF s\'il est absent', async () => {
    document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/'
    const mock = mockFetch(new Response(null, { status: 204 }), new Response(null, { status: 204 }))

    await http.delete('/events/1')

    expect(mock.mock.calls.map(([url]) => url)).toEqual(['/sanctum/csrf-cookie', '/api/v1/events/1'])
  })

  it('renouvelle le jeton une seule fois apres un 419', async () => {
    const mock = mockFetch(json({}, 419), new Response(null, { status: 204 }), json({}, 419))

    await expect(http.post('/events')).rejects.toMatchObject({ status: 419 })
    expect(mock).toHaveBeenCalledTimes(3)
  })

  it('ne ferme pas la session de l\'organisateur quand un lien prive est refuse', async () => {
    const handler = vi.fn()
    setUnauthorizedHandler(handler)
    mockFetch(json({}, 401), json({}, 401))

    await http.get('/guest/session').catch(() => undefined)
    expect(handler).not.toHaveBeenCalled()
    await http.get('/events').catch(() => undefined)
    expect(handler).toHaveBeenCalledOnce()
  })

  it('transmet les erreurs de validation', async () => {
    mockFetch(json({ message: 'Invalide', errors: { name: ['Requis'] } }, 422))

    await expect(http.post('/events')).rejects.toMatchObject({
      status: 422,
      message: 'Invalide',
      errors: { name: ['Requis'] },
    })
  })

  it('convertit une panne reseau en ApiError', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('failed')))

    const error = await http.get('/health').catch((e: unknown) => e)
    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({ status: 0 })
  })
})
