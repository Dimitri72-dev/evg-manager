import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory } from 'vue-router'
import { http } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import { createAppRouter } from './index'

const alice = { id: '1', name: 'Alice', email: 'alice@example.com', is_admin: false }

/** Simule la reponse du serveur a toutes les requetes. */
function respond(status: number, body: unknown = {}) {
  const mock = vi.fn(() => Promise.resolve(new Response(JSON.stringify(body), { status })))
  vi.stubGlobal('fetch', mock)
  return mock
}

describe('routeur', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('envoie un visiteur vers la connexion, puis retient la page demandee', async () => {
    respond(401)
    const router = createAppRouter(createMemoryHistory())
    await router.push('/compte')

    expect(router.currentRoute.value.fullPath).toBe('/connexion?redirect=/compte')
  })

  it('evite la page de connexion a un utilisateur connecte et ne charge la session qu\'une fois', async () => {
    const mock = respond(200, { data: alice })
    const router = createAppRouter(createMemoryHistory())
    await router.push('/connexion')
    await router.push('/compte')

    expect(router.currentRoute.value.name).toBe('account')
    expect(mock).toHaveBeenCalledOnce()
  })

  it('reserve l\'administration aux administrateurs', async () => {
    respond(200, { data: alice })
    const router = createAppRouter(createMemoryHistory())
    await router.push('/administration')
    expect(router.currentRoute.value.name).toBe('events')

    useSessionStore().setUser({ ...alice, is_admin: true })
    await router.push('/administration')
    expect(router.currentRoute.value.name).toBe('admin')
  })

  it('reessaie de charger la session apres une panne', async () => {
    respond(500)
    const session = useSessionStore()
    await session.ensureLoaded()
    respond(200, { data: alice })
    await session.ensureLoaded()

    expect(session.user).toEqual(alice)
  })

  it('revient a la connexion quand la session expire', async () => {
    respond(200, { data: alice })
    const router = createAppRouter(createMemoryHistory())
    await router.push('/compte')
    respond(401)
    await http.get('/auth/me').catch(() => undefined)

    await vi.waitFor(() => expect(router.currentRoute.value.name).toBe('login'))
    expect(useSessionStore().user).toBeNull()
  })
})
