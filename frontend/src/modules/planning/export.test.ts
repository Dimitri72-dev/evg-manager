import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { i18n } from '@/i18n'
import type { Step } from './api'
import PlanningExport from './components/PlanningExport.vue'
import { moveStep } from './schedule'

describe('moveStep', () => {
  it("ne change que les horaires, sans figer l'intitule ni l'adresse de l'activite", () => {
    const step: Step = {
      id: 's1',
      activity_id: 'a1',
      booking_status: 'booked',
      title: null,
      label: 'Karting',
      starts_at: '2027-06-12T08:00:00Z',
      ends_at: null,
      travel_minutes: 0,
      address: null,
      place: 'Piste',
      notes: 'Casque',
      latitude: 45.9,
      longitude: 6.1,
      visibility: 'everyone',
      effective_visibility: 'participants',
    }
    expect(moveStep(step, '2027-06-12T11:00', null)).toEqual({
      activity_id: 'a1',
      title: null,
      starts_at: '2027-06-12T11:00',
      ends_at: null,
      travel_minutes: '0',
      address: null,
      notes: 'Casque',
      latitude: 45.9,
      longitude: 6.1,
      visibility: 'everyone',
    })
  })
})

describe('PlanningExport', () => {
  it('annonce les surprises et suit le public choisi', async () => {
    const wrapper = mount(PlanningExport, { props: { eventId: 'e1' }, global: { plugins: [i18n] } })
    expect(wrapper.text()).toContain('à ne pas envoyer au futur marié')
    expect(wrapper.get('a').attributes('href')).toBe('/api/v1/events/e1/planning/export?format=ics&audience=participants')

    await wrapper.get('select').setValue('everyone')
    expect(wrapper.text()).toContain('Sans aucune surprise')
    expect(wrapper.findAll('a')[1]!.attributes('href')).toContain('format=pdf&audience=everyone')
  })
})
