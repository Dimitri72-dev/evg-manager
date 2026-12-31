import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { i18n } from '@/i18n'
import type { DateSummary } from '../api'
import DateCard from './DateCard.vue'

const option: DateSummary = {
  id: 'd1',
  starts_on: '2027-06-12',
  ends_on: '2027-06-13',
  my_answer: 'yes',
  names: { yes: ['Alice'], maybe: [], no: ['Marc'] },
  honoree_answer: 'no',
  is_best: false,
}
const render = (props: Partial<{ option: DateSummary; isDateSet: boolean; canManage: boolean }> = {}) =>
  mount(DateCard, {
    props: { eventId: 'e1', option, isDateSet: false, canManage: true, pending: false, ...props },
    global: { plugins: [i18n], stubs: { RouterLink: RouterLinkStub } },
  })

describe('DateCard', () => {
  it('nomme les reponses et signale le futur marie indisponible', () => {
    const text = render().text()
    expect(text).toContain('Du samedi 12 juin 2027 au dimanche 13 juin 2027')
    expect(text).toContain('Disponibles (1)Alice')
    expect(text).toContain("Le futur marié n'est pas disponible.")
    expect(text).not.toContain('Peut-être (')
    expect(text).not.toContain('Meilleure date')
  })

  it('transmet les jours retenus au formulaire et la reponse choisie', async () => {
    const wrapper = render()
    expect(wrapper.getComponent(RouterLinkStub).props('to')).toMatchObject({
      query: { debut: '2027-06-12', fin: '2027-06-13' },
    })
    const buttons = wrapper.findAll('[role="group"] button')
    expect(buttons.map((button) => button.attributes('aria-pressed'))).toEqual(['true', 'false', 'false'])
    await buttons[2]!.trigger('click')
    expect(wrapper.emitted('answer')).toEqual([['no']])
  })

  it('ne propose plus rien quand la date est fixee ou sans permission', () => {
    expect(render({ isDateSet: true, canManage: false }).findAll('button, a')).toHaveLength(0)
  })
})
