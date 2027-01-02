import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import GuestTrips from '@/modules/guest/components/GuestTrips.vue'
import { ApiError } from '@/services/http'
import { guestTripApi, type GuestTrip, type Traveller, type Trip } from '../api'
import PassengerList from './PassengerList.vue'
import TripCard from './TripCard.vue'

const global = { plugins: [i18n], stubs: { RouterLink: RouterLinkStub } }
const participants: Traveller[] = [
  { id: 'a', display_name: 'Ana', status: 'confirmed' },
  { id: 'b', display_name: 'Bilal', status: 'declined' },
  { id: 'c', display_name: 'Chloé', status: 'pending' },
]
const trip: Trip = {
  id: 't1',
  label: 'Van',
  driver_id: 'a',
  seats: 2,
  departs_at: null,
  departure_address: 'Gare & parvis',
  arrival_address: null,
  meeting_point: null,
  latitude: null,
  longitude: null,
  visibility: 'participants',
  passenger_ids: ['b'],
}

afterEach(() => vi.restoreAllMocks())

describe('TripCard', () => {
  it("signale un passager qui ne vient plus et encode l'adresse de la carte", () => {
    const wrapper = mount(TripCard, {
      props: { eventId: 'e1', trip, participants, timezone: 'Europe/Paris', canManage: false },
      global,
    })
    expect(wrapper.text()).toContain('Bilal (ne vient pas)')
    expect(wrapper.text()).toContain('1 sur 2')
    expect(wrapper.get('a').attributes('href')).toBe(
      'https://www.openstreetmap.org/search?query=Gare%20%26%20parvis',
    )
  })
})

describe('PassengerList', () => {
  it('ne propose ni le conducteur, ni les inscrits, ni les absents', async () => {
    const add = vi.fn().mockResolvedValue(undefined)
    const wrapper = mount(PassengerList, { props: { trip, participants, add, remove: vi.fn() }, global })
    expect(wrapper.findAll('option').map((option) => option.text())).toEqual(['Choisir une personne', 'Chloé'])
    await wrapper.get('select').setValue('c')
    await wrapper.get('form').trigger('submit')
    expect(add).toHaveBeenCalledWith('c')
  })
})

describe('GuestTrips', () => {
  const guestTrip = (fields: Partial<GuestTrip> = {}): GuestTrip => ({
    id: 't1',
    label: 'Van',
    departs_at: null,
    departure_address: null,
    arrival_address: null,
    meeting_point: null,
    driver: 'Ana',
    seats_left: 1,
    is_departed: false,
    is_driver: false,
    is_passenger: false,
    passengers: null,
    ...fields,
  })
  const render = async (isConfirmed: boolean) => {
    const wrapper = mount(GuestTrips, { props: { timezone: 'Europe/Paris', isConfirmed }, global })
    await flushPromises()
    return wrapper
  }

  it("demande de confirmer sa venue avant de reserver", async () => {
    vi.spyOn(guestTripApi, 'list').mockResolvedValue([guestTrip()])
    const wrapper = await render(false)
    expect(wrapper.text()).toContain('Confirme ta venue')
    expect(wrapper.find('button').exists()).toBe(false)
  })

  it('explique le refus et actualise les places si quelqu\'un a ete plus rapide', async () => {
    vi.spyOn(guestTripApi, 'list')
      .mockResolvedValueOnce([guestTrip()])
      .mockResolvedValue([guestTrip({ seats_left: 0 })])
    vi.spyOn(guestTripApi, 'join').mockRejectedValue(new ApiError(409, 'Plus de place.'))
    const wrapper = await render(true)
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain('Complet')
    expect(wrapper.text()).toContain('Plus de place.')
  })
})
