import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { participantApi, type Participant } from '../api'
import InviteByEmail from './InviteByEmail.vue'

/** Participant invitable, complete par les champs donnes. */
const participant = (id: string, fields: Partial<Participant> = {}): Participant => ({
  id,
  display_name: id,
  email: `${id}@example.com`,
  phone: null,
  status: 'invited',
  responded_at: null,
  is_honoree: false,
  is_organizer: false,
  can_be_invited: true,
  invitation_status: null,
  invitation_sent_at: null,
  guest_notes: null,
  internal_notes: null,
  ...fields,
})

const render = (participants: Participant[]) =>
  mount(InviteByEmail, { props: { eventId: 'e1', participants }, global: { plugins: [i18n] } })

describe('InviteByEmail', () => {
  beforeEach(() => void vi.useFakeTimers())
  afterEach(() => {
    vi.useRealTimers()
    vi.restoreAllMocks()
  })

  it('coche par defaut ceux qui restent a inviter, et jamais le futur marie', async () => {
    const invite = vi.spyOn(participantApi, 'invite').mockResolvedValue(undefined)
    const wrapper = render([
      participant('nouveau'),
      participant('echec', { invitation_status: 'failed' }),
      participant('envoye', { invitation_status: 'sent', invitation_sent_at: '2026-12-31T10:00:00Z' }),
      participant('repondu', { status: 'confirmed' }),
      participant('marie', { can_be_invited: false, is_honoree: true }),
    ])

    expect(wrapper.text()).not.toContain('marie@example.com')
    expect(wrapper.text()).toContain("Échec de l'envoi")
    expect(wrapper.get('button').text()).toBe('Envoyer 2 invitations')
    await wrapper.get('form').trigger('submit')

    expect(invite).toHaveBeenCalledWith('e1', ['nouveau', 'echec'])
    expect(wrapper.emitted('refresh')).toHaveLength(1)
  })

  it('suit un envoi jusqu\'a son resultat, puis s\'arrete', async () => {
    const wrapper = render([participant('zoe', { invitation_status: 'sending' })])

    vi.advanceTimersByTime(3000)
    expect(wrapper.emitted('refresh')).toHaveLength(1)
    await wrapper.setProps({ participants: [participant('zoe', { invitation_status: 'sent' })] })
    vi.advanceTimersByTime(60_000)
    expect(wrapper.emitted('refresh')).toHaveLength(1)
  })
})
