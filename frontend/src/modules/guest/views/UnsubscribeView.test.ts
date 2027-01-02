import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import { i18n } from '@/i18n'
import { ApiError } from '@/services/http'
import { guestApi } from '../api'
import UnsubscribeView from './UnsubscribeView.vue'

/** Ouvre la page avec ce fragment. */
async function open(hash: string) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/desinscription', component: UnsubscribeView }],
  })
  await router.push(`/desinscription${hash}`)
  return mount(UnsubscribeView, { global: { plugins: [i18n, router] } })
}

describe('UnsubscribeView', () => {
  beforeEach(() => vi.restoreAllMocks())

  it('ne desinscrit que sur clic', async () => {
    const call = vi.spyOn(guestApi, 'unsubscribe').mockResolvedValue()
    const wrapper = await open('#jeton')
    expect(call).not.toHaveBeenCalled()

    await wrapper.find('button').trigger('click')
    await flushPromises()
    expect(call).toHaveBeenCalledWith('jeton')
    expect(wrapper.find('[role=status]').text()).toContain("C'est fait")
  })

  it('distingue un lien non valable d une panne', async () => {
    expect((await open('')).find('[role=alert]').text()).toContain("n'est pas valable")

    const call = vi.spyOn(guestApi, 'unsubscribe').mockRejectedValue(new ApiError(500, ''))
    const wrapper = await open('#jeton')
    await wrapper.find('button').trigger('click')
    await flushPromises()
    expect(wrapper.find('button').exists()).toBe(true)

    call.mockRejectedValue(new ApiError(404, ''))
    await wrapper.find('button').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain("n'est pas valable")
  })
})
