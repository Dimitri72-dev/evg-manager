import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import type { Accommodation, Sleeper } from '../api'
import AccommodationCard from './AccommodationCard.vue'
import RoomForm from './RoomForm.vue'

const global = { plugins: [i18n], stubs: { RouterLink: RouterLinkStub } }
const participants: Sleeper[] = [
  { id: 'a', display_name: 'Ana', status: 'confirmed' },
  { id: 'b', display_name: 'Bilal', status: 'confirmed' },
  { id: 'c', display_name: 'Chloé', status: 'declined' },
  { id: 'd', display_name: 'Dan', status: 'pending' },
]
const accommodation: Accommodation = {
  id: 'l1',
  name: 'Gîte',
  address: null,
  description: null,
  price_cents: null,
  check_in_at: null,
  check_out_at: null,
  capacity: 1,
  owner_contact: null,
  booking_notes: null,
  access_info: null,
  latitude: null,
  longitude: null,
  visibility: 'participants',
  rooms: [
    { id: 'r1', name: 'Bleue', beds: 2, participant_ids: ['a', 'c'] },
    { id: 'r2', name: 'Verte', beds: 1, participant_ids: [] },
  ],
}

describe('AccommodationCard', () => {
  const render = (canManage: boolean) =>
    mount(AccommodationCard, {
      props: { eventId: 'e1', accommodation, participants, timezone: 'Europe/Paris', canManage },
      global,
    })

  it('signale les confirmes sans lit et les absents qui en occupent un', () => {
    const text = render(false).text()
    expect(text).toContain('Ana, Chloé (ne vient pas)')
    expect(text).toContain("n'ont pas de lit ici : Bilal")
    expect(text).toContain('1 couchage')
    expect(text).not.toContain('Modifier')
  })
})

describe('RoomForm', () => {
  it("n'offre ni les absents ni les personnes deja logees ailleurs", async () => {
    const save = vi.fn().mockResolvedValue(undefined)
    const wrapper = mount(RoomForm, {
      props: { accommodation, room: accommodation.rooms[1], participants, save },
      global,
    })
    expect(wrapper.text()).toContain('dort dans : Bleue')
    expect(wrapper.text()).not.toContain('Chloé')
    const [ana, bilal] = wrapper.findAll<HTMLInputElement>('input[type="checkbox"]')
    expect(ana!.element.disabled).toBe(true)

    await bilal!.setValue(true)
    await wrapper.get('form').trigger('submit')
    expect(save).toHaveBeenCalledWith({ name: 'Verte', beds: '1', participant_ids: ['b'] })
  })
})
