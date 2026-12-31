import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { i18n } from '@/i18n'
import { memberApi, type Member } from '../api'
import InviteMemberForm from './InviteMemberForm.vue'
import MemberRow from './MemberRow.vue'

const global = { plugins: [i18n] }
const member = (fields: Partial<Member> = {}): Member => ({
  id: 'm1',
  name: 'Zoe',
  email: 'zoe@example.com',
  role: 'co_organizer',
  permissions: [],
  ...fields,
})

describe('MemberRow', () => {
  it("n'offre aucune action sur l'organisateur principal", () => {
    const wrapper = mount(MemberRow, { props: { eventId: 'e1', member: member({ role: 'owner' }) }, global })
    expect(wrapper.text()).toContain('tous les droits')
    expect(wrapper.find('button').exists()).toBe(false)
  })

  it('modifie les droits a partir des droits actuels', async () => {
    const update = vi.spyOn(memberApi, 'update').mockResolvedValue(undefined)
    const wrapper = mount(MemberRow, {
      props: { eventId: 'e1', member: member({ permissions: ['program'] }) },
      global,
    })

    await wrapper.get('button').trigger('click')
    await wrapper.get('input[value=finances]').setValue(true)
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(update).toHaveBeenCalledWith('e1', 'm1', ['program', 'finances'])
    expect(wrapper.emitted('changed')).toHaveLength(1)
  })
})

describe('InviteMemberForm', () => {
  it("invite en consultation seule par defaut, puis vide le formulaire", async () => {
    const invite = vi.spyOn(memberApi, 'invite').mockResolvedValue(undefined)
    const wrapper = mount(InviteMemberForm, { props: { eventId: 'e1' }, global })

    await wrapper.get('input[type=email]').setValue('zoe@example.com')
    await wrapper.get('form').trigger('submit')
    await flushPromises()

    expect(invite).toHaveBeenCalledWith('e1', 'zoe@example.com', [])
    expect(wrapper.text()).toContain('Invitation enregistrée pour zoe@example.com')
    expect((wrapper.get('input[type=email]').element as HTMLInputElement).value).toBe('')
  })
})
