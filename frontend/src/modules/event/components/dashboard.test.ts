import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { i18n } from '@/i18n'
import type { Dashboard } from '../api'
import EventChecklist from './EventChecklist.vue'
import EventCountdown from './EventCountdown.vue'

const global = { plugins: [i18n] }

describe('EventCountdown', () => {
  it.each<[Dashboard['countdown'], string]>([
    [{ state: 'upcoming', days: 0 }, "C'est aujourd'hui !"],
    [{ state: 'upcoming', days: 1 }, "Plus qu'un jour !"],
    [{ state: 'upcoming', days: 42 }, 'Plus que 42 jours'],
    [{ state: 'undated', days: null }, 'Fixez une date pour lancer le compte à rebours !'],
    [{ state: 'past', days: null }, "C'est terminé. Que de souvenirs !"],
  ])('%j affiche "%s"', (countdown, expected) => {
    expect(mount(EventCountdown, { props: { countdown }, global }).text()).toBe(expected)
  })
})

describe('EventChecklist', () => {
  it('annonce l\'etat de chaque etape sans dependre de la couleur', () => {
    const checklist: Dashboard['checklist'] = [
      { key: 'date', done: true },
      { key: 'location', done: false },
    ]
    const wrapper = mount(EventChecklist, { props: { checklist }, global })

    expect(wrapper.text()).toContain('1 sur 2')
    expect(wrapper.findAll('li').map((item) => item.text())).toEqual([
      expect.stringMatching(/Fait :\s*Fixer la date/),
      expect.stringMatching(/À faire :\s*Choisir le lieu/),
    ])
  })
})
