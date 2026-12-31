import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import HealthStatus from './HealthStatus.vue'

describe('HealthStatus', () => {
  it('annonce que le serveur est pret', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('{"data":{"status":"ok","database":"ok"}}')))
    const wrapper = mount(HealthStatus, { global: { plugins: [i18n] } })

    expect(wrapper.get('[role=status]').text()).toContain('Connexion')
    await flushPromises()
    expect(wrapper.get('[role=status]').text()).toBe('Le serveur est prêt.')
    expect(wrapper.find('button').exists()).toBe(false)
  })

  it('permet de reessayer apres un echec', async () => {
    vi.stubGlobal(
      'fetch',
      vi
        .fn()
        .mockResolvedValueOnce(new Response('{}', { status: 503 }))
        .mockResolvedValueOnce(new Response('{"data":{}}')),
    )
    const wrapper = mount(HealthStatus, { global: { plugins: [i18n] } })
    await flushPromises()
    expect(wrapper.get('[role=status]').text()).toBe('Le serveur ne répond pas.')

    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(wrapper.get('[role=status]').text()).toBe('Le serveur est prêt.')
  })
})
