import { mount } from '@vue/test-utils'
import { defineComponent, h, nextTick, ref } from 'vue'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { provideSections } from '../sections'
import GuestNav from './GuestNav.vue'
import GuestSection from './GuestSection.vue'

describe('GuestNav', () => {
  it("suit l'ordre de la page et oublie une partie retiree", async () => {
    const shown = ref(['Argent', 'Contacts'])
    const order = ['Programme', 'Trajets', 'Argent', 'Contacts']
    const Page = defineComponent(() => {
      const sections = provideSections()
      return () => [
        h(GuestNav, { sections: sections.value }),
        ...order
          .filter((label) => shown.value.includes(label))
          .map((label) => h(GuestSection, { key: label, title: `Titre ${label}`, label })),
      ]
    })
    const wrapper = mount(Page, { global: { plugins: [i18n] }, attachTo: document.body })
    await nextTick()
    expect(wrapper.find('nav').exists()).toBe(false)

    // Une partie chargee plus tard prend sa place dans la page, pas la derniere.
    shown.value = order
    await nextTick()
    await nextTick()
    expect(wrapper.findAll('button').map((button) => button.text())).toEqual(order)

    Element.prototype.scrollIntoView = vi.fn()
    await wrapper.findAll('button')[1]!.trigger('click')
    expect(document.activeElement?.textContent).toBe('Titre Trajets')
    expect(window.location.hash).toBe('')

    shown.value = ['Programme', 'Argent', 'Contacts']
    await nextTick()
    await nextTick()
    expect(wrapper.findAll('button')).toHaveLength(3)
    wrapper.unmount()
  })
})
