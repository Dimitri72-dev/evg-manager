import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { ApiError } from '@/services/http'
import { joinApi, publicJoinApi } from '../joinApi'
import JoinView from '../views/JoinView.vue'
import JoinRequests from './JoinRequests.vue'

const secret = vi.hoisted(() => ({ value: 'jeton' }))
vi.mock('@/composables/useSecretFragment', () => ({ useSecretFragment: () => secret.value }))

const global = { plugins: [i18n], stubs: { RouterLink: RouterLinkStub } }

afterEach(() => {
  vi.restoreAllMocks()
  secret.value = 'jeton'
})

describe('JoinView', () => {
  it("n'interroge pas l'API sans jeton", async () => {
    secret.value = ''
    const preview = vi.spyOn(publicJoinApi, 'preview')
    const wrapper = mount(JoinView, { global })
    await flushPromises()
    expect(wrapper.text()).toContain('Lien non valable')
    expect(preview).not.toHaveBeenCalled()
  })

  it('previent si le lien est revoque pendant la saisie', async () => {
    vi.spyOn(publicJoinApi, 'preview').mockResolvedValue('EVG de Bob')
    vi.spyOn(publicJoinApi, 'request').mockRejectedValue(new ApiError(401, ''))
    const wrapper = mount(JoinView, { global })
    await flushPromises()
    expect(wrapper.text()).toContain('Rejoindre EVG de Bob')
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Lien non valable')
    expect(wrapper.text()).not.toContain('Demande envoyée')
  })
})

describe('JoinRequests', () => {
  it('signale un participant deja connu et retire la demande acceptee', async () => {
    vi.spyOn(joinApi, 'requests').mockResolvedValue([
      { id: 'r1', display_name: 'Zoé', email: 'z@example.com', created_at: '2027-05-01T10:00:00Z', existing_name: 'Zozo' },
    ])
    const approve = vi.spyOn(joinApi, 'approve').mockResolvedValue(undefined)
    const wrapper = mount(JoinRequests, { props: { eventId: 'e1' }, global })
    await flushPromises()
    expect(wrapper.text()).toContain('Même adresse que Zozo')
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(approve).toHaveBeenCalledWith('e1', 'r1')
    expect(wrapper.text()).toContain('Zozo va recevoir son lien privé')
    expect(wrapper.find('li').exists()).toBe(false)
    expect(wrapper.emitted('approved')).toHaveLength(1)
  })
})
